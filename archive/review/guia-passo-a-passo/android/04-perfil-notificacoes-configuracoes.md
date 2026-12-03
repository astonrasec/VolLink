🧩 Proposta de implementação (pair programming) — ainda não existe no repositório

# Android — Guia 04: Perfil, Notificações e Configurações

> Fontes únicas: `Docs/src/funcionalidades-android.md` (ecrãs 7–9), `Docs/estudo/android/06-menus-sharedpreferences.md`
> (SharedPreferences, Ficha 6 — menu de configuração), `Docs/estudo/android/10-api-rest-volley.md` (GET/PUT Volley),
> `Docs/estudo/android/11-aplicacao-ao-vollink.md` §3–5.

## 1. Requisito e referência

- Ecrã 7 — Perfil: `PerfilFragment` (nome, competências, histórico, total de horas), `GET/PUT /api/profile`.
- Ecrã 8 — Notificações: `NotificacoesFragment`, `GET /api/notifications`, `PUT /api/notifications/{id}` ao abrir/marcar como lida.
- Ecrã 9 — Configurações: `ConfiguracoesActivity`, campo `server_url` em SharedPreferences via `AppPrefs`
  (`06-menus-sharedpreferences.md` §3.3 — padrão `AppPrefs` já usado desde o Guia 02).
- Estes três ecrãs, com o Feed e Minhas Candidaturas, fecham o requisito de ≥ 4 funcionalidades com CRUD via
  Volley (`11-aplicacao-ao-vollink.md` §2, linha 2): Perfil cobre R + U.

## 2. `modelo/Utilizador.java`

```java
package com.vollink.app.modelo;

public class Utilizador {
    private final int id;
    private String nome;
    private String competencias;   // texto livre, separado por vírgulas
    private String historico;      // texto/resumo devolvido pela API
    private double totalHoras;

    public Utilizador(int id, String nome, String competencias, String historico, double totalHoras) {
        this.id = id;
        this.nome = nome;
        this.competencias = competencias;
        this.historico = historico;
        this.totalHoras = totalHoras;
    }

    public int getId() { return id; }
    public String getNome() { return nome; }
    public void setNome(String nome) { this.nome = nome; }
    public String getCompetencias() { return competencias; }
    public void setCompetencias(String competencias) { this.competencias = competencias; }
    public String getHistorico() { return historico; }
    public double getTotalHoras() { return totalHoras; }
}
```

## 3. `modelo/Notificacao.java`

```java
package com.vollink.app.modelo;

public class Notificacao {
    private final int id;
    private final String titulo;
    private final String mensagem;
    private boolean lida;
    private final String data;

    public Notificacao(int id, String titulo, String mensagem, boolean lida, String data) {
        this.id = id;
        this.titulo = titulo;
        this.mensagem = mensagem;
        this.lida = lida;
        this.data = data;
    }

    public int getId() { return id; }
    public String getTitulo() { return titulo; }
    public String getMensagem() { return mensagem; }
    public boolean isLida() { return lida; }
    public void setLida(boolean lida) { this.lida = lida; }
    public String getData() { return data; }
}
```

## 4. `res/layout/fragment_perfil.xml` (esqueleto)

`ScrollView` → `LinearLayout` vertical com: `TextView tvHistorico`, `TextView tvTotalHoras`, `EditText editNome`,
`EditText editCompetencias`, `Button btnGuardarPerfil`, `ProgressBar progressPerfil`.

## 5. `PerfilFragment.java` (GET + PUT completos)

```java
package com.vollink.app;

import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.fragment.app.Fragment;

import com.android.volley.Request;
import com.android.volley.toolbox.JsonObjectRequest;
import com.vollink.app.databinding.FragmentPerfilBinding;
import com.vollink.app.modelo.Utilizador;
import com.vollink.app.utils.AppPrefs;
import com.vollink.app.utils.VolleySingleton;

import org.json.JSONException;
import org.json.JSONObject;

import java.util.HashMap;
import java.util.Map;

public class PerfilFragment extends Fragment {

    private FragmentPerfilBinding binding;

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container,
                              @Nullable Bundle savedInstanceState) {
        binding = FragmentPerfilBinding.inflate(inflater, container, false);
        binding.btnGuardarPerfil.setOnClickListener(v -> guardarPerfil());
        carregarPerfil();
        return binding.getRoot();
    }

    private void carregarPerfil() {
        mostrarCarregamento(true);
        String url = AppPrefs.getServidor(requireContext()) + "/profile";

        JsonObjectRequest request = new JsonObjectRequest(Request.Method.GET, url, null,
                this::onPerfilCarregado,
                error -> {
                    mostrarCarregamento(false);
                    if (error.networkResponse != null && error.networkResponse.statusCode == 401) {
                        ((MenuMainActivity) requireActivity()).sair();
                    } else {
                        Toast.makeText(requireContext(), R.string.erro_servidor, Toast.LENGTH_LONG).show();
                    }
                }) {
            @Override
            public Map<String, String> getHeaders() {
                Map<String, String> headers = new HashMap<>();
                headers.put("Authorization", "Bearer " + AppPrefs.getToken(requireContext()));
                return headers;
            }
        };
        VolleySingleton.getInstance(requireContext()).add(request);
    }

    private void onPerfilCarregado(JSONObject response) {
        mostrarCarregamento(false);
        try {
            Utilizador utilizador = new Utilizador(
                    response.getInt("id"),
                    response.optString("name", ""),
                    response.optString("skills", ""),
                    response.optString("history_summary", ""),
                    response.optDouble("total_hours", 0));
            preencherFormulario(utilizador);
        } catch (JSONException e) {
            Toast.makeText(requireContext(), R.string.erro_resposta_inesperada, Toast.LENGTH_LONG).show();
        }
    }

    private void preencherFormulario(Utilizador utilizador) {
        binding.editNome.setText(utilizador.getNome());
        binding.editCompetencias.setText(utilizador.getCompetencias());
        binding.tvHistorico.setText(utilizador.getHistorico());
        binding.tvTotalHoras.setText(getString(R.string.total_horas_formato, utilizador.getTotalHoras()));
    }

    private void guardarPerfil() {
        String nome = binding.editNome.getText().toString().trim();
        String competencias = binding.editCompetencias.getText().toString().trim();

        if (nome.isEmpty()) {
            binding.editNome.setError(getString(R.string.erro_nome_obrigatorio));
            return;
        }

        JSONObject body = new JSONObject();
        try {
            body.put("name", nome);
            body.put("skills", competencias);
        } catch (JSONException e) {
            return;
        }

        mostrarCarregamento(true);
        String url = AppPrefs.getServidor(requireContext()) + "/profile";

        JsonObjectRequest request = new JsonObjectRequest(Request.Method.PUT, url, body,
                response -> {
                    mostrarCarregamento(false);
                    AppPrefs.setUserName(requireContext(), nome);
                    Toast.makeText(requireContext(), R.string.perfil_atualizado, Toast.LENGTH_SHORT).show();
                },
                error -> {
                    mostrarCarregamento(false);
                    if (error.networkResponse != null && error.networkResponse.statusCode == 422) {
                        Toast.makeText(requireContext(), R.string.erro_dados_invalidos, Toast.LENGTH_LONG).show();
                    } else {
                        Toast.makeText(requireContext(), R.string.erro_servidor, Toast.LENGTH_LONG).show();
                    }
                }) {
            @Override
            public Map<String, String> getHeaders() {
                Map<String, String> headers = new HashMap<>();
                headers.put("Authorization", "Bearer " + AppPrefs.getToken(requireContext()));
                headers.put("Content-Type", "application/json");
                return headers;
            }
        };
        VolleySingleton.getInstance(requireContext()).add(request);
    }

    private void mostrarCarregamento(boolean aCarregar) {
        binding.progressPerfil.setVisibility(aCarregar ? View.VISIBLE : View.GONE);
        binding.btnGuardarPerfil.setEnabled(!aCarregar);
    }
}
```

## 6. `adaptadores/ListaNotificacoesAdaptador.java`

```java
package com.vollink.app.adaptadores;

import android.view.LayoutInflater;
import android.view.ViewGroup;
import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;
import com.vollink.app.databinding.ItemNotificacaoBinding;
import com.vollink.app.modelo.Notificacao;

import java.util.ArrayList;

public class ListaNotificacoesAdaptador
        extends RecyclerView.Adapter<ListaNotificacoesAdaptador.NotificacaoViewHolder> {

    public interface OnNotificacaoClickListener {
        void onNotificacaoClick(Notificacao notificacao);
    }

    private ArrayList<Notificacao> notificacoes;
    private final OnNotificacaoClickListener listener;

    public ListaNotificacoesAdaptador(ArrayList<Notificacao> notificacoes, OnNotificacaoClickListener listener) {
        this.notificacoes = notificacoes;
        this.listener = listener;
    }

    public void setNotificacoes(ArrayList<Notificacao> novas) {
        this.notificacoes = novas;
        notifyDataSetChanged();
    }

    @NonNull
    @Override
    public NotificacaoViewHolder onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        ItemNotificacaoBinding binding = ItemNotificacaoBinding.inflate(
                LayoutInflater.from(parent.getContext()), parent, false);
        return new NotificacaoViewHolder(binding);
    }

    @Override
    public void onBindViewHolder(@NonNull NotificacaoViewHolder holder, int position) {
        holder.bind(notificacoes.get(position));
    }

    @Override
    public int getItemCount() { return notificacoes.size(); }

    class NotificacaoViewHolder extends RecyclerView.ViewHolder {
        private final ItemNotificacaoBinding binding;

        NotificacaoViewHolder(ItemNotificacaoBinding binding) {
            super(binding.getRoot());
            this.binding = binding;
        }

        void bind(Notificacao n) {
            binding.tvTitulo.setText(n.getTitulo());
            binding.tvMensagem.setText(n.getMensagem());
            // notificação não lida fica a negrito (sinal visual simples, sem lib extra)
            binding.tvTitulo.setTypeface(null, n.isLida()
                    ? android.graphics.Typeface.NORMAL
                    : android.graphics.Typeface.BOLD);
            binding.getRoot().setOnClickListener(v -> listener.onNotificacaoClick(n));
        }
    }
}
```

## 7. `NotificacoesFragment.java` (GET + PUT ao abrir)

```java
package com.vollink.app;

import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.fragment.app.Fragment;
import androidx.recyclerview.widget.LinearLayoutManager;

import com.android.volley.Request;
import com.android.volley.toolbox.JsonArrayRequest;
import com.android.volley.toolbox.JsonObjectRequest;
import com.vollink.app.adaptadores.ListaNotificacoesAdaptador;
import com.vollink.app.databinding.FragmentNotificacoesBinding;
import com.vollink.app.modelo.Notificacao;
import com.vollink.app.utils.AppPrefs;
import com.vollink.app.utils.VolleySingleton;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.Map;

public class NotificacoesFragment extends Fragment {

    private FragmentNotificacoesBinding binding;
    private ListaNotificacoesAdaptador adaptador;

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container,
                              @Nullable Bundle savedInstanceState) {
        binding = FragmentNotificacoesBinding.inflate(inflater, container, false);

        adaptador = new ListaNotificacoesAdaptador(new ArrayList<>(), this::onNotificacaoClicada);
        binding.rvNotificacoes.setLayoutManager(new LinearLayoutManager(requireContext()));
        binding.rvNotificacoes.setAdapter(adaptador);

        carregarNotificacoes();
        return binding.getRoot();
    }

    private void carregarNotificacoes() {
        String url = AppPrefs.getServidor(requireContext()) + "/notifications";
        JsonArrayRequest request = new JsonArrayRequest(Request.Method.GET, url, null,
                this::onNotificacoesCarregadas,
                error -> Toast.makeText(requireContext(), R.string.erro_servidor, Toast.LENGTH_LONG).show()) {
            @Override
            public Map<String, String> getHeaders() {
                Map<String, String> headers = new HashMap<>();
                headers.put("Authorization", "Bearer " + AppPrefs.getToken(requireContext()));
                return headers;
            }
        };
        VolleySingleton.getInstance(requireContext()).add(request);
    }

    private void onNotificacoesCarregadas(JSONArray response) {
        ArrayList<Notificacao> notificacoes = new ArrayList<>();
        for (int i = 0; i < response.length(); i++) {
            try {
                JSONObject o = response.getJSONObject(i);
                notificacoes.add(new Notificacao(
                        o.getInt("id"), o.optString("title", ""), o.optString("message", ""),
                        o.optBoolean("read", false), o.optString("created_at", "")));
            } catch (Exception ignored) {
                // item malformado: ignora-se este, não interrompe o carregamento dos restantes
            }
        }
        adaptador.setNotificacoes(notificacoes);
    }

    /** Ao abrir/clicar a notificação, marca como lida (PUT /api/notifications/{id}). */
    private void onNotificacaoClicada(Notificacao notificacao) {
        if (notificacao.isLida()) return; // já lida: não repetir o pedido

        String url = AppPrefs.getServidor(requireContext()) + "/notifications/" + notificacao.getId();
        JSONObject body = new JSONObject();
        try {
            body.put("read", true);
        } catch (Exception e) {
            return;
        }

        JsonObjectRequest request = new JsonObjectRequest(Request.Method.PUT, url, body,
                response -> {
                    notificacao.setLida(true);
                    adaptador.notifyDataSetChanged();
                },
                error -> Toast.makeText(requireContext(), R.string.erro_servidor, Toast.LENGTH_SHORT).show()) {
            @Override
            public Map<String, String> getHeaders() {
                Map<String, String> headers = new HashMap<>();
                headers.put("Authorization", "Bearer " + AppPrefs.getToken(requireContext()));
                headers.put("Content-Type", "application/json");
                return headers;
            }
        };
        VolleySingleton.getInstance(requireContext()).add(request);
    }
}
```

## 8. `ConfiguracoesActivity.java` — menu de configuração do servidor

Requisito explícito do enunciado: "Menu de configuração para inserir os dados do servidor onde está a API"
(`00-enunciado-e-avaliacao.md` §3.2, requisito 11); implementação com `SharedPreferences` via `AppPrefs`, como
descrito em `06-menus-sharedpreferences.md` §3.3.

`res/layout/activity_configuracoes.xml` (esqueleto): `ConstraintLayout` com `EditText editServerUrl`
(`inputType="textUri"`) e `Button btnGuardarServidor`.

```java
package com.vollink.app;

import android.os.Bundle;
import android.text.TextUtils;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;

import com.vollink.app.databinding.ActivityConfiguracoesBinding;
import com.vollink.app.utils.AppPrefs;

public class ConfiguracoesActivity extends AppCompatActivity {

    private ActivityConfiguracoesBinding binding;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        binding = ActivityConfiguracoesBinding.inflate(getLayoutInflater());
        setContentView(binding.getRoot());

        if (getSupportActionBar() != null) {
            getSupportActionBar().setDisplayHomeAsUpEnabled(true);
        }

        binding.editServerUrl.setText(AppPrefs.getServidor(this));
        binding.btnGuardarServidor.setOnClickListener(v -> guardarServidor());
    }

    private void guardarServidor() {
        String url = binding.editServerUrl.getText().toString().trim();

        if (TextUtils.isEmpty(url) || !(url.startsWith("http://") || url.startsWith("https://"))) {
            binding.editServerUrl.setError(getString(R.string.erro_url_invalido));
            return;
        }
        // remover barra final, para concatenar sempre "/recurso" sem duplicar "//"
        if (url.endsWith("/")) {
            url = url.substring(0, url.length() - 1);
        }

        AppPrefs.setServidor(this, url);
        Toast.makeText(this, R.string.servidor_guardado, Toast.LENGTH_SHORT).show();
        finish();
    }
}
```

Strings:
```xml
<string name="erro_url_invalido">Indique um endereço válido (http:// ou https://).</string>
<string name="servidor_guardado">Endereço do servidor atualizado.</string>
<string name="erro_dados_invalidos">Dados inválidos. Verifique os campos.</string>
<string name="perfil_atualizado">Perfil atualizado com sucesso.</string>
<string name="total_horas_formato">Total de horas: %.1f h</string>
</xml>
```

## 9. Armadilhas típicas

- [ ] Esquecer `INTERNET`/`usesCleartextTraffic` ao mudar para um servidor HTTP de testes (mesmo erro do Guia 01, repetido aqui porque a `ConfiguracoesActivity` é o ecrã onde o utilizador muda o endereço).
- [ ] Não registar `ConfiguracoesActivity` no `AndroidManifest.xml`.
- [ ] Guardar o `server_url` sem validar o prefixo `http(s)://` → todos os pedidos seguintes falham sem mensagem clara.
- [ ] Marcar a notificação como lida **antes** de confirmar sucesso do `PUT` (deve ser no callback de sucesso, como no código acima).
- [ ] Usar `==` para comparar `String` (ex.: `url == ""`) em vez de `.isEmpty()`/`.equals()`.
- [ ] `setTheme` depois de `setContentView` em `ConfiguracoesActivity` quando se tentar aplicar tema `WithActionBar`.

## 10. FAQ

**P: Porque é que `ConfiguracoesActivity` não usa `PreferenceFragmentCompat` (androidx.preference)?**
R: Para manter a app "deliberadamente simples", sem dependências Jetpack extra; um `EditText` + `Button` sobre
`AppPrefs` cobre inteiramente o requisito "menu de configuração" (`06-menus-sharedpreferences.md` §3) sem
adicionar outra biblioteca.

**P: Como é que o Perfil cumpre Read + Update completos?**
R: `carregarPerfil()` faz `GET /api/profile`; `guardarPerfil()` faz `PUT /api/profile` com o corpo alterado —
exatamente os dois verbos previstos em `11-aplicacao-ao-vollink.md` §2 linha 3 para o recurso Perfil.

**P: Porque é que a notificação só é marcada como lida no callback de sucesso e não logo ao clicar?**
R: Para refletir o estado real do servidor; se o `PUT` falhar (sem rede, por exemplo), a notificação deve
continuar visualmente "não lida" até se confirmar a atualização — evita inconsistência entre UI e API.

**P: O total de horas e o histórico vêm sempre do servidor, nunca de cálculo local?**
R: Sim — são devolvidos por `GET /api/profile` já calculados pelo backend (`history_summary`, `total_hours`);
a app só apresenta, não recalcula, para não duplicar regra de negócio que pertence ao servidor.

---

## Ficheiros gerados neste guia (proposta)
- `app/src/main/java/com/vollink/app/modelo/Utilizador.java`, `Notificacao.java`
- `app/src/main/java/com/vollink/app/adaptadores/ListaNotificacoesAdaptador.java`
- `app/src/main/java/com/vollink/app/PerfilFragment.java`, `NotificacoesFragment.java`, `ConfiguracoesActivity.java`
- `app/src/main/res/layout/fragment_perfil.xml`, `item_notificacao.xml`, `fragment_notificacoes.xml`,
  `activity_configuracoes.xml`
