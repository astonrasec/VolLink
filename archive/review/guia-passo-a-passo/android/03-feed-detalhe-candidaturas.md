🧩 Proposta de implementação (pair programming) — ainda não existe no repositório

# Android — Guia 03: Feed, Detalhe do evento e Candidaturas

> Fontes únicas: `Docs/src/funcionalidades-android.md` (ecrãs 3–6), `Docs/estudo/android/05-mvc-listas-recyclerview.md`
> (RecyclerView + Adapter + ViewHolder), `Docs/estudo/android/03-activities-intents.md` (Intents/master-detail),
> `Docs/estudo/android/06-menus-sharedpreferences.md` §5 Ficha 6 (SearchView, FAB, AlertDialog),
> `Docs/estudo/android/10-api-rest-volley.md` (JsonArrayRequest/JsonObjectRequest),
> `Docs/estudo/android/11-aplicacao-ao-vollink.md` §3–5.

## 1. Requisito e referência

- Ecrã 3 — Feed: `ListaEventosFragment` (RecyclerView + `SearchView`/filtros), `GET /api/events`.
- Ecrã 4 — Detalhe: `DetalhesEventoActivity` (master/detail a partir do clique na lista), `GET /api/events/{id}`.
- Ecrã 5 — Candidatura: `CandidaturaActivity` (escolher turno + confirmar), `POST /api/applications`.
- Ecrã 6 — Minhas candidaturas: `MinhasCandidaturasFragment`, `GET /api/applications`,
  cancelar com `AlertDialog` + `DELETE /api/applications/{id}`.
- Master/detail: requisito obrigatório do enunciado (`00-enunciado-e-avaliacao.md` §3.2, requisito 8), aqui
  implementado como Feed → Detalhe (`11-aplicacao-ao-vollink.md` §2, linha 8).

## 2. `modelo/Evento.java` e `modelo/Turno.java`

```java
package com.vollink.app.modelo;

public class Evento {
    private final int id;
    private String titulo;
    private String categoria;
    private String local;
    private String inicio;
    private String fim;
    private String descricao;
    private String organizador;

    public Evento(int id, String titulo, String categoria, String local,
                   String inicio, String fim, String descricao, String organizador) {
        this.id = id;
        this.titulo = titulo;
        this.categoria = categoria;
        this.local = local;
        this.inicio = inicio;
        this.fim = fim;
        this.descricao = descricao;
        this.organizador = organizador;
    }

    public int getId() { return id; }
    public String getTitulo() { return titulo; }
    public String getCategoria() { return categoria; }
    public String getLocal() { return local; }
    public String getInicio() { return inicio; }
    public String getFim() { return fim; }
    public String getDescricao() { return descricao; }
    public String getOrganizador() { return organizador; }
}
```

```java
package com.vollink.app.modelo;

public class Turno {
    private final int id;
    private final int eventoId;
    private String inicio;
    private String fim;
    private int vagas;
    private int vagasOcupadas;

    public Turno(int id, int eventoId, String inicio, String fim, int vagas, int vagasOcupadas) {
        this.id = id;
        this.eventoId = eventoId;
        this.inicio = inicio;
        this.fim = fim;
        this.vagas = vagas;
        this.vagasOcupadas = vagasOcupadas;
    }

    public int getId() { return id; }
    public int getEventoId() { return eventoId; }
    public String getInicio() { return inicio; }
    public String getFim() { return fim; }
    public int getVagas() { return vagas; }
    public int getVagasOcupadas() { return vagasOcupadas; }
    public boolean temVagasLivres() { return vagasOcupadas < vagas; }

    @Override
    public String toString() {
        // usado no Spinner/lista de escolha de turno na CandidaturaActivity
        return inicio + " - " + fim + " (" + (vagas - vagasOcupadas) + " vagas livres)";
    }
}
```

## 3. `utils/JsonParser.java` (excerto — eventos)

```java
package com.vollink.app.utils;

import com.vollink.app.modelo.Evento;
import com.vollink.app.modelo.Turno;
import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;
import java.util.ArrayList;

public class JsonParser {

    public static ArrayList<Evento> parseEventos(JSONArray json) throws JSONException {
        ArrayList<Evento> eventos = new ArrayList<>();
        for (int i = 0; i < json.length(); i++) {
            eventos.add(parseEvento(json.getJSONObject(i)));
        }
        return eventos;
    }

    public static Evento parseEvento(JSONObject o) throws JSONException {
        return new Evento(
                o.getInt("id"),
                o.optString("title", ""),
                o.optString("category", ""),
                o.optString("location", ""),
                o.optString("start_date", ""),
                o.optString("end_date", ""),
                o.optString("description", ""),
                o.optString("organizer_name", ""));
    }

    public static ArrayList<Turno> parseTurnos(JSONArray json, int eventoId) throws JSONException {
        ArrayList<Turno> turnos = new ArrayList<>();
        for (int i = 0; i < json.length(); i++) {
            JSONObject o = json.getJSONObject(i);
            turnos.add(new Turno(
                    o.getInt("id"), eventoId,
                    o.optString("start_time", ""), o.optString("end_time", ""),
                    o.optInt("capacity", 0), o.optInt("occupied", 0)));
        }
        return turnos;
    }
}
```

## 4. `adaptadores/ListaEventosAdaptador.java` (Adapter + ViewHolder completo)

`res/layout/item_evento.xml` (esqueleto): um `ConstraintLayout` com `TextView tvTitulo`, `TextView tvCategoria`,
`TextView tvLocalData`.

```java
package com.vollink.app.adaptadores;

import android.view.LayoutInflater;
import android.view.ViewGroup;
import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;
import com.vollink.app.databinding.ItemEventoBinding;
import com.vollink.app.modelo.Evento;

import java.util.ArrayList;

public class ListaEventosAdaptador extends RecyclerView.Adapter<ListaEventosAdaptador.EventoViewHolder> {

    public interface OnEventoClickListener {
        void onEventoClick(Evento evento);
    }

    private ArrayList<Evento> eventos;
    private final OnEventoClickListener listener;

    public ListaEventosAdaptador(ArrayList<Evento> eventos, OnEventoClickListener listener) {
        this.eventos = eventos;
        this.listener = listener;
    }

    /** Substitui a lista inteira na UI (os dados já vieram tratados/filtrados do Singleton). */
    public void setEventos(ArrayList<Evento> novosEventos) {
        this.eventos = novosEventos;
        notifyDataSetChanged(); // lista inteira trocada (filtro/refresh): aqui é aceitável
    }

    @NonNull
    @Override
    public EventoViewHolder onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        ItemEventoBinding binding = ItemEventoBinding.inflate(
                LayoutInflater.from(parent.getContext()), parent, false);
        return new EventoViewHolder(binding);
    }

    @Override
    public void onBindViewHolder(@NonNull EventoViewHolder holder, int position) {
        holder.bind(eventos.get(position));
    }

    @Override
    public int getItemCount() {
        return eventos.size();
    }

    class EventoViewHolder extends RecyclerView.ViewHolder {
        private final ItemEventoBinding binding;

        EventoViewHolder(ItemEventoBinding binding) {
            super(binding.getRoot());
            this.binding = binding;
        }

        void bind(Evento evento) {
            binding.tvTitulo.setText(evento.getTitulo());
            binding.tvCategoria.setText(evento.getCategoria());
            binding.tvLocalData.setText(evento.getLocal() + " · " + evento.getInicio());
            binding.getRoot().setOnClickListener(v -> listener.onEventoClick(evento));
        }
    }
}
```

> Padrão replicado 1:1 de `05-mvc-listas-recyclerview.md` §4 (`ListaRecyclerAdaptador` do projeto *Books*),
> trocando `Livro` por `Evento`.

## 5. `modelo/SingletonGestorEventos.java`

```java
package com.vollink.app.modelo;

import android.content.Context;
import com.android.volley.DefaultRetryPolicy;
import com.android.volley.NoConnectionError;
import com.android.volley.Request;
import com.android.volley.TimeoutError;
import com.android.volley.toolbox.JsonArrayRequest;
import com.vollink.app.listeners.EventosListener;
import com.vollink.app.utils.AppPrefs;
import com.vollink.app.utils.JsonParser;
import com.vollink.app.utils.VolleySingleton;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.Map;

/**
 * Único ponto de acesso aos dados de Evento: chama Volley, atualiza a cache SQLite
 * registo a registo e devolve os dados à UI por listener (regra de ouro, 11 §5).
 */
public class SingletonGestorEventos {

    private static SingletonGestorEventos instance;
    private static ModeloBDHelper modeloDB;

    private ArrayList<Evento> eventosEmMemoria = new ArrayList<>();

    private SingletonGestorEventos() { }

    public static synchronized SingletonGestorEventos getInstance() {
        if (instance == null) instance = new SingletonGestorEventos();
        return instance;
    }

    public static void iniciarBD(Context context) {
        if (modeloDB == null) modeloDB = new ModeloBDHelper(context);
    }

    public void carregarEventos(Context context, EventosListener listener) {
        String url = AppPrefs.getServidor(context) + "/events";

        JsonArrayRequest request = new JsonArrayRequest(Request.Method.GET, url, null,
                response -> {
                    try {
                        ArrayList<Evento> eventos = JsonParser.parseEventos(response);
                        eventosEmMemoria = eventos;
                        atualizarCache(eventos);
                        listener.onEventosCarregados(eventos);
                    } catch (Exception e) {
                        listener.onErro("Erro ao interpretar os eventos recebidos.");
                    }
                },
                error -> {
                    if (error instanceof NoConnectionError || error instanceof TimeoutError) {
                        // sem rede: cair para a cache local (11-aplicacao-ao-vollink.md §5)
                        ArrayList<Evento> cache = modeloDB.getAllEventos();
                        if (!cache.isEmpty()) {
                            eventosEmMemoria = cache;
                            listener.onEventosCarregados(cache);
                        } else {
                            listener.onErro("Sem ligação e sem dados em cache.");
                        }
                    } else if (error.networkResponse != null && error.networkResponse.statusCode == 401) {
                        listener.onSessaoExpirada();
                    } else {
                        listener.onErro("Não foi possível obter os eventos.");
                    }
                }) {
            @Override
            public Map<String, String> getHeaders() {
                Map<String, String> headers = new HashMap<>();
                headers.put("Authorization", "Bearer " + AppPrefs.getToken(context));
                headers.put("Accept", "application/json");
                return headers;
            }
        };
        request.setRetryPolicy(new DefaultRetryPolicy(10_000, 1, 1.0f));
        VolleySingleton.getInstance(context).add(request);
    }

    /** Atualiza a cache registo a registo — nunca "apagar tudo e reinserir" (09 §4, 11 §5). */
    private void atualizarCache(ArrayList<Evento> eventosServidor) {
        for (Evento evento : eventosServidor) {
            if (modeloDB.existeEvento(evento.getId())) {
                modeloDB.atualizarEvento(evento);
            } else {
                modeloDB.inserirEvento(evento);
            }
        }
    }

    public ArrayList<Evento> filtrarPorTexto(String texto) {
        ArrayList<Evento> filtrados = new ArrayList<>();
        String alvo = texto.toLowerCase();
        for (Evento e : eventosEmMemoria) {
            if (e.getTitulo().toLowerCase().contains(alvo)
                    || e.getCategoria().toLowerCase().contains(alvo)
                    || e.getLocal().toLowerCase().contains(alvo)) {
                filtrados.add(e);
            }
        }
        return filtrados;
    }

    public Evento getEventoPorId(int id) {
        for (Evento e : eventosEmMemoria) {
            if (e.getId() == id) return e;
        }
        return modeloDB.getEventoPorId(id); // fallback à cache (ex.: deep link direto ao Detalhe)
    }
}
```

## 6. `ListaEventosFragment.java` (RecyclerView + SearchView)

`res/layout/fragment_lista_eventos.xml`: `LinearLayout` vertical com um `RecyclerView rvEventos`.
`res/menu/menu_pesquisa.xml`: igual ao padrão de `06-menus-sharedpreferences.md` §5 ponto 4.

```java
package com.vollink.app;

import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.Menu;
import android.view.MenuInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.SearchView;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.fragment.app.Fragment;
import androidx.recyclerview.widget.LinearLayoutManager;

import com.vollink.app.adaptadores.ListaEventosAdaptador;
import com.vollink.app.databinding.FragmentListaEventosBinding;
import com.vollink.app.listeners.EventosListener;
import com.vollink.app.modelo.Evento;
import com.vollink.app.modelo.SingletonGestorEventos;

import java.util.ArrayList;

public class ListaEventosFragment extends Fragment {

    private FragmentListaEventosBinding binding;
    private ListaEventosAdaptador adaptador;

    public ListaEventosFragment() {
        setHasOptionsMenu(true); // necessário para o fragmento mostrar o menu de pesquisa
    }

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container,
                              @Nullable Bundle savedInstanceState) {
        binding = FragmentListaEventosBinding.inflate(inflater, container, false);

        adaptador = new ListaEventosAdaptador(new ArrayList<>(), this::onEventoSelecionado);
        binding.rvEventos.setLayoutManager(new LinearLayoutManager(requireContext()));
        binding.rvEventos.setAdapter(adaptador); // ⚠ sem LayoutManager a lista não aparece

        carregarEventos();
        return binding.getRoot();
    }

    private void carregarEventos() {
        SingletonGestorEventos.getInstance().carregarEventos(requireContext(), new EventosListener() {
            @Override
            public void onEventosCarregados(ArrayList<Evento> eventos) {
                adaptador.setEventos(eventos);
            }

            @Override
            public void onErro(String mensagem) {
                Toast.makeText(requireContext(), mensagem, Toast.LENGTH_LONG).show();
            }

            @Override
            public void onSessaoExpirada() {
                ((MenuMainActivity) requireActivity()).sair();
            }
        });
    }

    private void onEventoSelecionado(Evento evento) {
        android.content.Intent intent = new android.content.Intent(requireContext(), DetalhesEventoActivity.class);
        intent.putExtra(DetalhesEventoActivity.EXTRA_EVENTO_ID, evento.getId());
        startActivity(intent);
    }

    @Override
    public void onCreateOptionsMenu(@NonNull Menu menu, @NonNull MenuInflater inflater) {
        inflater.inflate(R.menu.menu_pesquisa, menu);
        SearchView searchView = (SearchView) menu.findItem(R.id.itemPesquisa).getActionView();
        searchView.setOnQueryTextListener(new SearchView.OnQueryTextListener() {
            @Override
            public boolean onQueryTextSubmit(String query) { return false; }

            @Override
            public boolean onQueryTextChange(String newText) {
                adaptador.setEventos(SingletonGestorEventos.getInstance().filtrarPorTexto(newText));
                return true;
            }
        });
        super.onCreateOptionsMenu(menu, inflater);
    }
}
```

## 7. `DetalhesEventoActivity.java` (master/detail)

```java
package com.vollink.app;

import android.content.Intent;
import android.os.Bundle;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;

import com.vollink.app.databinding.ActivityDetalhesEventoBinding;
import com.vollink.app.modelo.Evento;
import com.vollink.app.modelo.SingletonGestorEventos;

public class DetalhesEventoActivity extends AppCompatActivity {

    public static final String EXTRA_EVENTO_ID = "com.vollink.app.EVENTO_ID";

    private ActivityDetalhesEventoBinding binding;
    private int eventoId;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        binding = ActivityDetalhesEventoBinding.inflate(getLayoutInflater());
        setContentView(binding.getRoot());

        if (getSupportActionBar() != null) {
            getSupportActionBar().setDisplayHomeAsUpEnabled(true);
        }

        eventoId = getIntent().getIntExtra(EXTRA_EVENTO_ID, -1);
        if (eventoId == -1) {
            Toast.makeText(this, R.string.erro_evento_invalido, Toast.LENGTH_LONG).show();
            finish();
            return;
        }

        Evento evento = SingletonGestorEventos.getInstance().getEventoPorId(eventoId);
        if (evento != null) {
            preencherEvento(evento);
        }

        binding.btnCandidatar.setOnClickListener(v -> {
            Intent intent = new Intent(this, CandidaturaActivity.class);
            intent.putExtra(CandidaturaActivity.EXTRA_EVENTO_ID, eventoId);
            startActivity(intent);
        });
    }

    private void preencherEvento(Evento evento) {
        setTitle(getString(R.string.titulo_detalhe, evento.getTitulo()));
        binding.tvTitulo.setText(evento.getTitulo());
        binding.tvDescricao.setText(evento.getDescricao());
        binding.tvLocal.setText(evento.getLocal());
        binding.tvOrganizador.setText(
                getString(R.string.organizador_formato, evento.getOrganizador()));
        // os turnos/vagas seriam carregados por GET /api/events/{id} num SingletonGestorEventos.carregarDetalhe(...)
        // análogo ao carregarEventos(), devolvendo também a lista de Turno via JsonParser.parseTurnos(...)
    }
}
```

> **Master/detail:** o `Intent` com `putExtra(EXTRA_EVENTO_ID, ...)` + leitura em `onCreate` reproduz o padrão
> de `03-activities-intents.md` §4.4 (chave como constante `public static final String`) e o exemplo de
> `DetalhesContacto` de `05-mvc-listas-recyclerview.md` §2.4.

## 8. `CandidaturaActivity.java` — candidatura a um turno (`POST`)

```java
package com.vollink.app;

import android.os.Bundle;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;

import com.android.volley.Request;
import com.android.volley.toolbox.JsonObjectRequest;
import com.vollink.app.databinding.ActivityCandidaturaBinding;
import com.vollink.app.utils.AppPrefs;
import com.vollink.app.utils.VolleySingleton;

import org.json.JSONException;
import org.json.JSONObject;

import java.util.HashMap;
import java.util.Map;

public class CandidaturaActivity extends AppCompatActivity {

    public static final String EXTRA_EVENTO_ID = "com.vollink.app.EVENTO_ID";

    private ActivityCandidaturaBinding binding;
    private int eventoId;
    private int turnoIdSelecionado = -1;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        binding = ActivityCandidaturaBinding.inflate(getLayoutInflater());
        setContentView(binding.getRoot());

        eventoId = getIntent().getIntExtra(EXTRA_EVENTO_ID, -1);
        // binding.spinnerTurnos preenchido a partir dos turnos já carregados no Detalhe (passados
        // também por Intent ou recarregados aqui com o mesmo padrão do Guia, omitido por repetição)

        binding.spinnerTurnos.setOnItemSelectedListener(new android.widget.AdapterView.OnItemSelectedListener() {
            @Override
            public void onItemSelected(android.widget.AdapterView<?> parent, android.view.View view, int position, long id) {
                turnoIdSelecionado = (int) id;
            }
            @Override
            public void onNothingSelected(android.widget.AdapterView<?> parent) { }
        });

        binding.btnConfirmarCandidatura.setOnClickListener(v -> confirmarCandidatura());
    }

    private void confirmarCandidatura() {
        if (turnoIdSelecionado == -1) {
            Toast.makeText(this, R.string.erro_escolher_turno, Toast.LENGTH_SHORT).show();
            return;
        }

        String url = AppPrefs.getServidor(this) + "/applications";
        JSONObject body = new JSONObject();
        try {
            body.put("shift_id", turnoIdSelecionado);
        } catch (JSONException e) {
            return;
        }

        JsonObjectRequest request = new JsonObjectRequest(Request.Method.POST, url, body,
                response -> {
                    Toast.makeText(this, R.string.candidatura_submetida, Toast.LENGTH_LONG).show();
                    finish();
                },
                error -> {
                    if (error.networkResponse != null && error.networkResponse.statusCode == 422) {
                        Toast.makeText(this, R.string.erro_candidatura_invalida, Toast.LENGTH_LONG).show();
                    } else {
                        Toast.makeText(this, R.string.erro_servidor, Toast.LENGTH_LONG).show();
                    }
                }) {
            @Override
            public Map<String, String> getHeaders() {
                Map<String, String> headers = new HashMap<>();
                headers.put("Authorization", "Bearer " + AppPrefs.getToken(CandidaturaActivity.this));
                headers.put("Content-Type", "application/json");
                return headers;
            }
        };
        VolleySingleton.getInstance(this).add(request);
    }
}
```

## 9. `MinhasCandidaturasFragment.java` — listar e cancelar (`GET` + `DELETE`)

```java
package com.vollink.app;

import android.app.AlertDialog;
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
import com.android.volley.toolbox.StringRequest;
import com.vollink.app.adaptadores.ListaCandidaturasAdaptador;
import com.vollink.app.databinding.FragmentMinhasCandidaturasBinding;
import com.vollink.app.modelo.Candidatura;
import com.vollink.app.utils.AppPrefs;
import com.vollink.app.utils.VolleySingleton;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.Map;

public class MinhasCandidaturasFragment extends Fragment {

    private FragmentMinhasCandidaturasBinding binding;
    private ListaCandidaturasAdaptador adaptador;

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container,
                              @Nullable Bundle savedInstanceState) {
        binding = FragmentMinhasCandidaturasBinding.inflate(inflater, container, false);

        adaptador = new ListaCandidaturasAdaptador(new ArrayList<>(), this::confirmarCancelamento);
        binding.rvCandidaturas.setLayoutManager(new LinearLayoutManager(requireContext()));
        binding.rvCandidaturas.setAdapter(adaptador);

        carregarCandidaturas();
        return binding.getRoot();
    }

    private void carregarCandidaturas() {
        String url = AppPrefs.getServidor(requireContext()) + "/applications";
        JsonArrayRequest request = new JsonArrayRequest(Request.Method.GET, url, null,
                response -> {
                    // parse omitido por repetição (igual ao padrão de JsonParser.parseEventos)
                    ArrayList<Candidatura> candidaturas = new ArrayList<>();
                    adaptador.setCandidaturas(candidaturas);
                },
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

    /** Mostra o AlertDialog de confirmação antes de cancelar (padrão 06 §5 ponto 10.3). */
    private void confirmarCancelamento(Candidatura candidatura) {
        new AlertDialog.Builder(requireContext())
                .setTitle(R.string.titulo_cancelar_candidatura)
                .setMessage(R.string.mensagem_cancelar_candidatura)
                .setPositiveButton(R.string.sim, (dialog, which) -> cancelar(candidatura))
                .setNegativeButton(R.string.nao, null)
                .show();
    }

    private void cancelar(Candidatura candidatura) {
        String url = AppPrefs.getServidor(requireContext()) + "/applications/" + candidatura.getId();

        // DELETE com resposta 204 (sem corpo) -> StringRequest, não JsonObjectRequest (10 §5.3)
        StringRequest request = new StringRequest(Request.Method.DELETE, url,
                response -> {
                    Toast.makeText(requireContext(), R.string.candidatura_cancelada, Toast.LENGTH_SHORT).show();
                    carregarCandidaturas();
                },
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
}
```

## 10. Armadilhas típicas

- [ ] `RecyclerView` sem `setLayoutManager(...)` → lista "desaparece" sem erro no logcat.
- [ ] Usar `JsonObjectRequest` para um `DELETE` que devolve 204 sem corpo → falha o parse; usar `StringRequest`.
- [ ] Esquecer `putExtra`/`getIntExtra` com chaves diferentes entre quem envia e quem recebe o Intent.
- [ ] Comparar `evento.getCategoria() == filtro` em vez de `.equals()`/`.contains()` no filtro de pesquisa.
- [ ] Não implementar `onErro`/`onSessaoExpirada` nos listeners → app "trava" silenciosamente num 401.
- [ ] Esquecer `setTheme` antes de `setContentView` nas Activities com tema próprio (`DetalhesEventoActivity` com ActionBar).

## 11. FAQ

**P: Porque é que o Adapter chama `notifyDataSetChanged()` e não `notifyItemInserted`?**
R: Porque a lista é **substituída inteira** a cada refresh/filtro (vinda do servidor ou de um filtro local);
`notifyItemInserted`/`notifyItemRemoved` fazem sentido quando se altera **um** item (ex.: depois de cancelar
uma candidatura individual, poderíamos chamar `notifyItemRemoved(posicao)` em vez de recarregar tudo — é uma
melhoria possível, mas o guia prioriza simplicidade e correção sobre animação).

**P: Onde fica a lógica de "sem rede, mostrar cache"?**
R: Dentro do Singleton (`SingletonGestorEventos.carregarEventos`), nunca na Activity/Fragment — a UI só percebe
"deu eventos" ou "deu erro", nunca sabe se vieram da API ou da cache SQLite.

**P: Como é que o cancelamento de candidatura cumpre o CRUD completo exigido no enunciado?**
R: Candidatura cobre C (`POST /applications`), R (`GET /applications`), e D (`DELETE /applications/{id}`); o
U fica coberto com um `PUT /applications/{id}` para mudar de turno antes do evento começar — gap identificado em
`11-aplicacao-ao-vollink.md` §4, a implementar seguindo exatamente o mesmo padrão do `POST` desta secção.

**P: Porque `DetalhesEventoActivity` é uma Activity e não um Fragment?**
R: Para cumprir o padrão master/detail com `Intent` + `startActivity` (requisito explícito do enunciado,
`00-enunciado-e-avaliacao.md` §3.2 requisito 8) e para ter a sua própria Action Bar com botão "up" de volta ao Feed.

---

## Ficheiros gerados neste guia (proposta)
- `app/src/main/java/com/vollink/app/modelo/Evento.java`, `Turno.java`, `SingletonGestorEventos.java`
- `app/src/main/java/com/vollink/app/utils/JsonParser.java`
- `app/src/main/java/com/vollink/app/adaptadores/ListaEventosAdaptador.java`, `ListaCandidaturasAdaptador.java`
- `app/src/main/java/com/vollink/app/ListaEventosFragment.java`, `DetalhesEventoActivity.java`,
  `CandidaturaActivity.java`, `MinhasCandidaturasFragment.java`
- `app/src/main/res/layout/item_evento.xml`, `fragment_lista_eventos.xml`, `activity_detalhes_evento.xml`,
  `activity_candidatura.xml`, `fragment_minhas_candidaturas.xml`
- `app/src/main/res/menu/menu_pesquisa.xml`
