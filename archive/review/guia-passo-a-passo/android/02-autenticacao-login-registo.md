🧩 Proposta de implementação (pair programming) — ainda não existe no repositório

# Android — Guia 02: Autenticação (Login e Registo)

> Fontes únicas: `Docs/src/funcionalidades-android.md` (ecrãs 1–2, autenticação), `Docs/estudo/android/03-activities-intents.md`
> (Intents, Ficha 3 "Books"), `Docs/estudo/android/10-api-rest-volley.md` (Volley, `JsonObjectRequest`, `getHeaders()`),
> `Docs/estudo/android/06-menus-sharedpreferences.md` (SharedPreferences — nunca a password),
> `Docs/estudo/android/11-aplicacao-ao-vollink.md` §3 e §5 (ecrãs 1–2, regra 401 → limpar token).

## 1. Requisito e referência

- Ecrã 1 — Login: `LoginActivity` (launcher), `POST /api/auth/login` (`11-aplicacao-ao-vollink.md` §3, linha 1).
- Ecrã 2 — Registo: `RegistoActivity`, `POST /api/auth/register`, **só para voluntário** (`funcionalidades-android.md`
  §Âmbito — a app nunca regista outro role).
- Validação mínima de email e password (mínimo 4 caracteres, conforme `03-activities-intents.md` §6.1 ponto 2,
  adaptado ao domínio da app: validação de formato de email + password não vazia).
- Guardar `token` e `user_name` em `SharedPreferences` via `AppPrefs` — **nunca a password**
  (`06-menus-sharedpreferences.md` §3: "NUNCA guardar passwords... em SharedPreferences").
- `401` da API limpa o token e volta ao login (`11-aplicacao-ao-vollink.md` §5).

## 2. `utils/AppPrefs.java`

```java
package com.vollink.app.utils;

import android.content.Context;
import android.content.SharedPreferences;

/**
 * Único ponto de acesso às SharedPreferences da app.
 * Guarda: server_url, token, user_name. NUNCA a password (06-menus-sharedpreferences.md §3).
 */
public class AppPrefs {

    private static final String FICHEIRO = "vollink_prefs";
    private static final String KEY_SERVER = "server_url";
    private static final String KEY_TOKEN = "token";
    private static final String KEY_USER_NAME = "user_name";

    private static final String SERVIDOR_OMISSAO =
            "http://10.0.2.2/vollink/backend/web/api"; // 10.0.2.2 = localhost do PC no emulador

    private AppPrefs() { } // classe utilitária, não instanciável

    private static SharedPreferences prefs(Context context) {
        return context.getApplicationContext()
                .getSharedPreferences(FICHEIRO, Context.MODE_PRIVATE);
    }

    public static String getServidor(Context context) {
        return prefs(context).getString(KEY_SERVER, SERVIDOR_OMISSAO);
    }

    public static void setServidor(Context context, String url) {
        prefs(context).edit().putString(KEY_SERVER, url).apply();
    }

    public static String getToken(Context context) {
        return prefs(context).getString(KEY_TOKEN, null);
    }

    public static void setToken(Context context, String token) {
        prefs(context).edit().putString(KEY_TOKEN, token).apply();
    }

    public static String getUserName(Context context) {
        return prefs(context).getString(KEY_USER_NAME, "");
    }

    public static void setUserName(Context context, String nome) {
        prefs(context).edit().putString(KEY_USER_NAME, nome).apply();
    }

    public static boolean isAutenticado(Context context) {
        return getToken(context) != null;
    }

    /** Chamado quando a API devolve 401 (11-aplicacao-ao-vollink.md §5). */
    public static void limparToken(Context context) {
        prefs(context).edit().remove(KEY_TOKEN).remove(KEY_USER_NAME).apply();
    }
}
```

## 3. `utils/VolleySingleton.java`

```java
package com.vollink.app.utils;

import android.content.Context;
import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.toolbox.Volley;

public class VolleySingleton {
    private static VolleySingleton instance;
    private final RequestQueue requestQueue;

    private VolleySingleton(Context context) {
        // ApplicationContext evita fugas de memória (10-api-rest-volley.md §4)
        requestQueue = Volley.newRequestQueue(context.getApplicationContext());
    }

    public static synchronized VolleySingleton getInstance(Context context) {
        if (instance == null) {
            instance = new VolleySingleton(context);
        }
        return instance;
    }

    public <T> void add(Request<T> request) {
        requestQueue.add(request);
    }
}
```

## 4. `res/layout/activity_login.xml`

```xml
<androidx.constraintlayout.widget.ConstraintLayout
    xmlns:android="http://schemas.android.com/apk/res/android"
    xmlns:app="http://schemas.android.com/apk/res-auto"
    android:layout_width="match_parent"
    android:layout_height="match_parent"
    android:padding="24dp">

    <ImageView
        android:id="@+id/imgLogo"
        android:layout_width="120dp"
        android:layout_height="120dp"
        android:contentDescription="@string/logo_vollink"
        android:src="@drawable/logo_vollink"
        app:layout_constraintTop_toTopOf="parent"
        app:layout_constraintStart_toStartOf="parent"
        app:layout_constraintEnd_toEndOf="parent"
        android:layout_marginTop="48dp" />

    <EditText
        android:id="@+id/editEmail"
        android:layout_width="0dp"
        android:layout_height="wrap_content"
        android:hint="@string/hint_email"
        android:inputType="textEmailAddress"
        app:layout_constraintTop_toBottomOf="@id/imgLogo"
        app:layout_constraintStart_toStartOf="parent"
        app:layout_constraintEnd_toEndOf="parent"
        android:layout_marginTop="32dp" />

    <EditText
        android:id="@+id/editPassword"
        android:layout_width="0dp"
        android:layout_height="wrap_content"
        android:hint="@string/hint_password"
        android:inputType="textPassword"
        app:layout_constraintTop_toBottomOf="@id/editEmail"
        app:layout_constraintStart_toStartOf="parent"
        app:layout_constraintEnd_toEndOf="parent"
        android:layout_marginTop="16dp" />

    <Button
        android:id="@+id/btnLogin"
        android:layout_width="0dp"
        android:layout_height="wrap_content"
        android:text="@string/btn_login"
        app:layout_constraintTop_toBottomOf="@id/editPassword"
        app:layout_constraintStart_toStartOf="parent"
        app:layout_constraintEnd_toEndOf="parent"
        android:layout_marginTop="24dp" />

    <TextView
        android:id="@+id/txtIrParaRegisto"
        android:layout_width="wrap_content"
        android:layout_height="wrap_content"
        android:text="@string/link_registo"
        android:padding="8dp"
        app:layout_constraintTop_toBottomOf="@id/btnLogin"
        app:layout_constraintStart_toStartOf="parent"
        app:layout_constraintEnd_toEndOf="parent" />

    <ProgressBar
        android:id="@+id/progressLogin"
        android:layout_width="wrap_content"
        android:layout_height="wrap_content"
        android:visibility="gone"
        app:layout_constraintTop_toTopOf="@id/btnLogin"
        app:layout_constraintBottom_toBottomOf="@id/btnLogin"
        app:layout_constraintStart_toStartOf="parent"
        app:layout_constraintEnd_toEndOf="parent" />

</androidx.constraintlayout.widget.ConstraintLayout>
```

## 5. `LoginActivity.java` (código completo)

```java
package com.vollink.app;

import android.content.Intent;
import android.os.Bundle;
import android.text.TextUtils;
import android.util.Patterns;
import android.view.View;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;

import com.android.volley.DefaultRetryPolicy;
import com.android.volley.NoConnectionError;
import com.android.volley.Request;
import com.android.volley.TimeoutError;
import com.android.volley.VolleyError;
import com.android.volley.toolbox.JsonObjectRequest;
import com.vollink.app.databinding.ActivityLoginBinding;
import com.vollink.app.utils.AppPrefs;
import com.vollink.app.utils.VolleySingleton;

import org.json.JSONException;
import org.json.JSONObject;

import java.util.HashMap;
import java.util.Map;

public class LoginActivity extends AppCompatActivity {

    private ActivityLoginBinding binding;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        binding = ActivityLoginBinding.inflate(getLayoutInflater());
        setContentView(binding.getRoot());

        // Já autenticado (token guardado de sessão anterior) -> salta direto para o menu
        if (AppPrefs.isAutenticado(this)) {
            irParaMenu();
            return;
        }

        binding.btnLogin.setOnClickListener(v -> onClickLogin());
        binding.txtIrParaRegisto.setOnClickListener(v ->
                startActivity(new Intent(this, RegistoActivity.class)));
    }

    private void onClickLogin() {
        String email = binding.editEmail.getText().toString().trim();
        String password = binding.editPassword.getText().toString();

        if (!isEmailValido(email)) {
            binding.editEmail.setError(getString(R.string.erro_email_invalido));
            return;
        }
        if (!isPasswordValida(password)) {
            binding.editPassword.setError(getString(R.string.erro_password_curta));
            return;
        }

        mostrarCarregamento(true);
        fazerLogin(email, password);
    }

    private boolean isEmailValido(String email) {
        return !TextUtils.isEmpty(email) && Patterns.EMAIL_ADDRESS.matcher(email).matches();
    }

    private boolean isPasswordValida(String password) {
        // mínimo 4 caracteres, como na Ficha 3 (03-activities-intents.md §6.1 ponto 2)
        return !TextUtils.isEmpty(password) && password.length() >= 4;
    }

    private void fazerLogin(String email, String password) {
        String url = AppPrefs.getServidor(this) + "/auth/login";

        JSONObject body = new JSONObject();
        try {
            body.put("email", email);
            body.put("password", password);
        } catch (JSONException e) {
            // corpo malformado só pode acontecer por erro de programação; não há recuperação em runtime
            mostrarCarregamento(false);
            return;
        }

        JsonObjectRequest request = new JsonObjectRequest(Request.Method.POST, url, body,
                this::onLoginSucesso,
                this::onLoginErro) {
            @Override
            public Map<String, String> getHeaders() {
                Map<String, String> headers = new HashMap<>();
                headers.put("Content-Type", "application/json");
                headers.put("Accept", "application/json");
                return headers;
            }
        };
        request.setRetryPolicy(new DefaultRetryPolicy(10_000, 1, 1.0f));
        VolleySingleton.getInstance(this).add(request);
    }

    private void onLoginSucesso(JSONObject response) {
        mostrarCarregamento(false);
        try {
            String token = response.getString("token");
            String nome = response.optJSONObject("user") != null
                    ? response.getJSONObject("user").optString("name", "")
                    : response.optString("name", "");

            AppPrefs.setToken(this, token);
            AppPrefs.setUserName(this, nome);
            irParaMenu();
        } catch (JSONException e) {
            Toast.makeText(this, R.string.erro_resposta_inesperada, Toast.LENGTH_LONG).show();
        }
    }

    private void onLoginErro(VolleyError error) {
        mostrarCarregamento(false);
        if (error instanceof NoConnectionError || error instanceof TimeoutError) {
            Toast.makeText(this, R.string.erro_sem_ligacao, Toast.LENGTH_LONG).show();
        } else if (error.networkResponse != null) {
            int codigo = error.networkResponse.statusCode;
            if (codigo == 401 || codigo == 422) {
                Toast.makeText(this, R.string.erro_credenciais_invalidas, Toast.LENGTH_LONG).show();
            } else {
                Toast.makeText(this, R.string.erro_servidor, Toast.LENGTH_LONG).show();
            }
        } else {
            Toast.makeText(this, R.string.erro_desconhecido, Toast.LENGTH_LONG).show();
        }
    }

    private void mostrarCarregamento(boolean aCarregar) {
        binding.progressLogin.setVisibility(aCarregar ? View.VISIBLE : View.GONE);
        binding.btnLogin.setEnabled(!aCarregar);
    }

    private void irParaMenu() {
        startActivity(new Intent(this, MenuMainActivity.class));
        finish(); // remove o Login da back stack: back não deve voltar ao login autenticado
    }
}
```

**Mensagens de erro em português** (`res/values/strings.xml`, excerto):
```xml
<string name="erro_email_invalido">Introduza um email válido.</string>
<string name="erro_password_curta">A palavra-passe deve ter pelo menos 4 caracteres.</string>
<string name="erro_sem_ligacao">Sem ligação ao servidor. Verifique a rede ou o endereço em Configurações.</string>
<string name="erro_credenciais_invalidas">Email ou palavra-passe incorretos.</string>
<string name="erro_servidor">Ocorreu um erro no servidor. Tente novamente mais tarde.</string>
<string name="erro_resposta_inesperada">Resposta inesperada do servidor.</string>
<string name="erro_desconhecido">Ocorreu um erro desconhecido.</string>
```

## 6. `res/layout/activity_registo.xml` (esqueleto)

Mesmos princípios do Login: `ConstraintLayout` com `EditText` para nome, email, password, confirmação de
password, e um `Button` "Registar". Omitido por repetição do padrão acima; apenas os ids mudam:
`editNome`, `editEmail`, `editPassword`, `editConfirmarPassword`, `btnRegistar`, `progressRegisto`.

## 7. `RegistoActivity.java` (código completo)

```java
package com.vollink.app;

import android.content.Intent;
import android.os.Bundle;
import android.text.TextUtils;
import android.util.Patterns;
import android.view.View;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;

import com.android.volley.DefaultRetryPolicy;
import com.android.volley.NoConnectionError;
import com.android.volley.Request;
import com.android.volley.TimeoutError;
import com.android.volley.VolleyError;
import com.android.volley.toolbox.JsonObjectRequest;
import com.vollink.app.databinding.ActivityRegistoBinding;
import com.vollink.app.utils.AppPrefs;
import com.vollink.app.utils.VolleySingleton;

import org.json.JSONException;
import org.json.JSONObject;

import java.util.HashMap;
import java.util.Map;

/**
 * Registo de um novo VOLUNTÁRIO. A app nunca permite escolher outro role
 * (funcionalidades-android.md §Âmbito) — o role é implícito no endpoint /auth/register,
 * que o servidor trata sempre como "voluntario".
 */
public class RegistoActivity extends AppCompatActivity {

    private ActivityRegistoBinding binding;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        binding = ActivityRegistoBinding.inflate(getLayoutInflater());
        setContentView(binding.getRoot());

        binding.btnRegistar.setOnClickListener(v -> onClickRegistar());
    }

    private void onClickRegistar() {
        String nome = binding.editNome.getText().toString().trim();
        String email = binding.editEmail.getText().toString().trim();
        String password = binding.editPassword.getText().toString();
        String confirmar = binding.editConfirmarPassword.getText().toString();

        if (TextUtils.isEmpty(nome)) {
            binding.editNome.setError(getString(R.string.erro_nome_obrigatorio));
            return;
        }
        if (TextUtils.isEmpty(email) || !Patterns.EMAIL_ADDRESS.matcher(email).matches()) {
            binding.editEmail.setError(getString(R.string.erro_email_invalido));
            return;
        }
        if (TextUtils.isEmpty(password) || password.length() < 4) {
            binding.editPassword.setError(getString(R.string.erro_password_curta));
            return;
        }
        if (!password.equals(confirmar)) {
            binding.editConfirmarPassword.setError(getString(R.string.erro_passwords_diferentes));
            return;
        }

        mostrarCarregamento(true);
        registar(nome, email, password);
    }

    private void registar(String nome, String email, String password) {
        String url = AppPrefs.getServidor(this) + "/auth/register";

        JSONObject body = new JSONObject();
        try {
            body.put("name", nome);
            body.put("email", email);
            body.put("password", password);
        } catch (JSONException e) {
            mostrarCarregamento(false);
            return;
        }

        JsonObjectRequest request = new JsonObjectRequest(Request.Method.POST, url, body,
                this::onRegistoSucesso,
                this::onRegistoErro) {
            @Override
            public Map<String, String> getHeaders() {
                Map<String, String> headers = new HashMap<>();
                headers.put("Content-Type", "application/json");
                headers.put("Accept", "application/json");
                return headers;
            }
        };
        request.setRetryPolicy(new DefaultRetryPolicy(10_000, 1, 1.0f));
        VolleySingleton.getInstance(this).add(request);
    }

    private void onRegistoSucesso(JSONObject response) {
        mostrarCarregamento(false);
        Toast.makeText(this, R.string.registo_sucesso, Toast.LENGTH_LONG).show();
        // Registo com sucesso -> volta ao Login para o utilizador autenticar-se
        startActivity(new Intent(this, LoginActivity.class));
        finish();
    }

    private void onRegistoErro(VolleyError error) {
        mostrarCarregamento(false);
        if (error instanceof NoConnectionError || error instanceof TimeoutError) {
            Toast.makeText(this, R.string.erro_sem_ligacao, Toast.LENGTH_LONG).show();
        } else if (error.networkResponse != null && error.networkResponse.statusCode == 422) {
            Toast.makeText(this, R.string.erro_email_ja_registado, Toast.LENGTH_LONG).show();
        } else {
            Toast.makeText(this, R.string.erro_servidor, Toast.LENGTH_LONG).show();
        }
    }

    private void mostrarCarregamento(boolean aCarregar) {
        binding.progressRegisto.setVisibility(aCarregar ? View.VISIBLE : View.GONE);
        binding.btnRegistar.setEnabled(!aCarregar);
    }
}
```

Strings adicionais:
```xml
<string name="erro_nome_obrigatorio">Indique o seu nome.</string>
<string name="erro_passwords_diferentes">As palavras-passe não coincidem.</string>
<string name="erro_email_ja_registado">Já existe uma conta com este email.</string>
<string name="registo_sucesso">Conta criada com sucesso. Autentique-se.</string>
```

## 8. Interceção global do 401 (regra de ouro)

Qualquer chamada Volley feita pelos Singletons (Guias 03 e 04) deve verificar o código 401 na resposta de erro
e, nesse caso, invocar `AppPrefs.limparToken(context)` e devolver o utilizador ao `LoginActivity` — ver exemplo
de tratamento de erro em `10-api-rest-volley.md` §6. Isto é feito de forma centralizada nos listeners dos
Singletons, não dentro de cada Activity, para não duplicar código.

## 9. Armadilhas típicas

- [ ] Esquecer `INTERNET` no manifest (a app compila e instala, mas toda a rede falha silenciosamente).
- [ ] Esquecer `usesCleartextTraffic` quando o servidor de testes é HTTP.
- [ ] Não registar `RegistoActivity` no manifest → crash ao clicar no link.
- [ ] Comparar `password.equals(confirmar)` ao contrário (`==`) — nunca usar `==` para Strings.
- [ ] Chamar `setContentView` antes de `setTheme` (não se aplica aqui, mas é erro recorrente no TPI).

## 10. FAQ

**P: Porque guardam só o token e não o email/password depois do login?**
R: `06-menus-sharedpreferences.md` §3 proíbe explicitamente guardar password; o `user_name` é guardado apenas
para mostrar no cabeçalho do drawer, nunca para reautenticação.

**P: Como é que o registo garante que o utilizador criado é sempre "voluntário"?**
R: O endpoint `/api/auth/register` é dedicado a voluntários (não aceita parâmetro de role); a app nunca envia
nem mostra qualquer campo de escolha de papel — é uma decisão de âmbito, não só de UI
(`funcionalidades-android.md` §Âmbito).

**P: Porque `finish()` depois de `startActivity` no sucesso do login?**
R: Para que o botão "voltar" (back) do Android não regresse ao ecrã de Login já autenticado — more clean que
depender só do `singleTop` da `MenuMainActivity`.

**P: O que acontece se o utilizador mudar o `server_url` depois de já ter um token guardado para outro servidor?**
R: O token deixa de ser válido no novo servidor; a primeira chamada autenticada recebe 401 e a app volta ao
Login automaticamente (fluxo descrito na secção 8).

---

## Ficheiros gerados neste guia (proposta)
- `app/src/main/java/com/vollink/app/utils/AppPrefs.java`
- `app/src/main/java/com/vollink/app/utils/VolleySingleton.java`
- `app/src/main/java/com/vollink/app/LoginActivity.java`
- `app/src/main/java/com/vollink/app/RegistoActivity.java`
- `app/src/main/res/layout/activity_login.xml`
- `app/src/main/res/layout/activity_registo.xml`
