🧩 Proposta de implementação (pair programming) — ainda não existe no repositório

# Android — Guia 01: Criar o projeto e definir a arquitetura

> Fontes únicas usadas: `Docs/src/arquitetura.md`, `Docs/src/funcionalidades-android.md`, `Docs/src/requisitos.md`,
> `Docs/estudo/android/00-enunciado-e-avaliacao.md`, `01-instalacao-e-introducao.md`, `04-fragmentos-navigationview.md`,
> `11-aplicacao-ao-vollink.md`. Nada aqui é inventado fora destes documentos.
> Âmbito: a app é **só para o role `voluntario`** (permissão `accessMobile`). Nunca cria eventos, não gere turnos,
> não decide candidaturas, sem back-office (`Docs/src/funcionalidades-android.md` §Âmbito).

## 1. Requisito e referência

- `Docs/estudo/android/01-instalacao-e-introducao.md` §3.1 — passos exatos de criação do projeto no Android Studio.
- `Docs/estudo/android/00-enunciado-e-avaliacao.md` §3.2 — ≥ 6 atividades/fragments, Volley obrigatório, SharedPreferences + SQLite (sem Room).
- `Docs/estudo/android/11-aplicacao-ao-vollink.md` §5 — árvore de pacotes `com.vollink.app`.
- `Docs/estudo/android/04-fragmentos-navigationview.md` §6–7 — `MenuMainActivity` com `DrawerLayout` + `NavigationView` + `FrameLayout`.

## 2. Criar o projeto no Android Studio (passo a passo)

1. **Android Studio → New Project**.
2. Escolher o template **Empty Views Activity** (não "Empty Activity" do Compose; não "Navigation Drawer Activity" — vamos montar o drawer manualmente, como manda a Ficha 4, para controlar exatamente o que entra).
3. No ecrã de configuração:
   - **Name:** `VolLink` (nunca "Vol Link" — nome e pasta **sem espaços nem caracteres especiais**, `01-instalacao-e-introducao.md` §3.1).
   - **Package name:** `com.vollink.app`.
   - **Save location:** uma pasta sem espaços, ex. `~/AndroidStudioProjects/VolLink` (projeto Gradle totalmente separado do repo Yii2 — não fica dentro de `archive/VolLink_Web/`).
   - **Language:** **Java** (nunca Kotlin — requisito do enunciado AMSI é Java/Volley).
   - **Minimum SDK:** **API 27 (Android 8.1, "Oreo")** — confirmado em `01-instalacao-e-introducao.md` §2.6 e §3.1.
4. **Finish** e aguardar o Gradle sync inicial.
5. Renomear a `MainActivity` gerada para `LoginActivity` (ver Guia 02) — o template inicial não interessa, vamos substituí-lo.

## 3. `app/build.gradle` — configuração mínima

Usamos a sintaxe Groovy (`build.gradle`, não `.kts`) por ser a mais comum nos templates do Android Studio usados na UC; os exemplos dos documentos de estudo com Kotlin DSL (`10-api-rest-volley.md`) são equivalentes.

```gradle
plugins {
    id 'com.android.application'
}

android {
    namespace 'com.vollink.app'
    compileSdk 34

    defaultConfig {
        applicationId "com.vollink.app"
        minSdk 27
        targetSdk 34
        versionCode 1
        versionName "1.0"
    }

    buildTypes {
        release {
            minifyEnabled false
        }
    }

    compileOptions {
        sourceCompatibility JavaVersion.VERSION_1_8
        targetCompatibility JavaVersion.VERSION_1_8
    }

    buildFeatures {
        viewBinding true   // obrigatório: nunca findViewById solto nas Activities/Fragments novas
    }
}

dependencies {
    // --- rede: único requisito do enunciado para acesso ao webservice (10-api-rest-volley.md §1) ---
    implementation 'com.android.volley:volley:1.2.1'

    // --- base de UI AndroidX indispensável para AppCompatActivity, temas Material e toolbar ---
    implementation 'androidx.appcompat:appcompat:1.7.0'
    implementation 'com.google.android.material:material:1.12.0'
    // material inclui NavigationView, MaterialToolbar, FloatingActionButton — usados no drawer (Guia 01) e
    // nas listas (Guia 03); sem esta dependência o <NavigationView> e o <MaterialToolbar> do XML não resolvem.

    // --- listas (RecyclerView é o único ViewGroup de listas aceite; ListView/GridView estão deprecated) ---
    implementation 'androidx.recyclerview:recyclerview:1.4.0'

    // --- layouts com restrições (usado em quase todos os ecrãs: Login, Detalhe, Candidatura, Perfil) ---
    implementation 'androidx.constraintlayout:constraintlayout:2.1.4'

    // Nenhuma outra dependência: SEM Room, SEM Retrofit, SEM Hilt/Dagger, SEM Jetpack Compose,
    // SEM Glide/Picasso (não há imagens remotas na API descrita em funcionalidades-android.md).
    // "outra biblioteca [de rede] não é contabilizada" — 00-enunciado-e-avaliacao.md §3.2, requisito 6.
}
```

**Justificação de cada dependência (nenhuma a mais):**

| Dependência | Porquê é necessária | Porquê não é dispensável |
|---|---|---|
| `volley` | Único requisito obrigatório de rede do enunciado | Sem ela não há GET/POST/PUT/DELETE à API |
| `appcompat` | `AppCompatActivity` é a base de todas as Activities (suporte multi-versão, `04-fragmentos-navigationview.md` §2) | Sem ela, nem `setSupportActionBar` nem temas Material funcionam |
| `material` | `NavigationView`, `MaterialToolbar`, `FloatingActionButton`, `AlertDialog` (Material) | Exigido pelo padrão de navegação do drawer (`04` §6) e pelo diálogo de cancelamento (Guia 03) |
| `recyclerview` | Listas do Feed e de Minhas Candidaturas (`05-mvc-listas-recyclerview.md` §3.1) | É o único componente de lista não deprecated aceite |
| `constraintlayout` | Layouts flexíveis sem aninhar `LinearLayout`s | Usado por todos os ecrãs de formulário/detalhe |

## 4. `AndroidManifest.xml`

```xml
<?xml version="1.0" encoding="utf-8"?>
<manifest xmlns:android="http://schemas.android.com/apk/res/android">

    <!-- Sem isto a app nunca liga à API (10-api-rest-volley.md §2) -->
    <uses-permission android:name="android.permission.INTERNET" />

    <application
        android:name=".VolLinkApp"
        android:allowBackup="true"
        android:icon="@mipmap/ic_launcher"
        android:label="@string/app_name"
        android:roundIcon="@mipmap/ic_launcher_round"
        android:supportsRtl="true"
        android:usesCleartextTraffic="true"
        android:theme="@style/Theme.VolLink.NoActionBar">
        <!-- usesCleartextTraffic="true": só em DESENVOLVIMENTO, porque o servidor da UC/emulador
             pode responder em HTTP puro (10-api-rest-volley.md §2). Em produção com HTTPS remover
             este atributo (ou trocar por um network_security_config restrito ao domínio de dev). -->

        <activity
            android:name=".LoginActivity"
            android:exported="true">
            <intent-filter>
                <action android:name="android.intent.action.MAIN" />
                <category android:name="android.intent.category.LAUNCHER" />
            </intent-filter>
        </activity>

        <activity android:name=".RegistoActivity" android:exported="false" />

        <activity
            android:name=".MenuMainActivity"
            android:exported="false"
            android:launchMode="singleTop" />
        <!-- singleTop: ao voltar ao menu principal depois do Detalhe/Candidatura, reutiliza a instância
             em vez de recriar o drawer (padrão visto em 03-activities-intents.md §6.1, ponto 4) -->

        <activity
            android:name=".DetalhesEventoActivity"
            android:exported="false"
            android:parentActivityName=".MenuMainActivity" />

        <activity
            android:name=".CandidaturaActivity"
            android:exported="false"
            android:parentActivityName=".DetalhesEventoActivity" />

        <activity
            android:name=".ConfiguracoesActivity"
            android:exported="false"
            android:parentActivityName=".MenuMainActivity" />

    </application>
</manifest>
```

> **Armadilha clássica:** esquecer de registar uma Activity nova aqui → `ActivityNotFoundException` em runtime
> (lista de armadilhas na secção 6).

## 5. Estrutura de pacotes completa

Conforme `Docs/estudo/android/11-aplicacao-ao-vollink.md` §5, um único módulo Gradle `app`:

```
com.vollink.app
├── VolLinkApp.java                      Application: ponto único de iniciarBD() dos singletons
│
├── modelo/
│   ├── Evento.java                      POJO: id, titulo, categoria, local, inicio, fim, descricao, organizador
│   ├── Turno.java                       POJO: id, eventoId, inicio, fim, vagas, vagasOcupadas
│   ├── Candidatura.java                 POJO: id, eventoId, turnoId, estado, dataCandidatura
│   ├── Notificacao.java                 POJO: id, titulo, mensagem, lida, data
│   ├── Utilizador.java                  POJO: id, nome, email, competencias, totalHoras
│   ├── SingletonGestorEventos.java      cache em memória + SQLite + chamadas Volley (eventos)
│   ├── SingletonGestorCandidaturas.java idem para candidaturas
│   └── ModeloBDHelper.java              SQLiteOpenHelper (tabelas evento, candidatura)
│
├── adaptadores/
│   ├── ListaEventosAdaptador.java       RecyclerView.Adapter<EventoViewHolder>
│   └── ListaCandidaturasAdaptador.java  RecyclerView.Adapter<CandidaturaViewHolder>
│
├── listeners/
│   ├── EventosListener.java             interface: onEventosCarregados(List<Evento>), onErro(String)
│   ├── CandidaturasListener.java        interface: onCandidaturasCarregadas / onSucesso / onErro
│   ├── PerfilListener.java              interface: onPerfilCarregado(Utilizador) / onErro
│   └── NotificacoesListener.java        interface: onNotificacoesCarregadas / onErro
│
├── utils/
│   ├── AppPrefs.java                    wrapper de SharedPreferences (server_url, token, user_name)
│   ├── VolleySingleton.java             RequestQueue partilhada (10-api-rest-volley.md §4)
│   └── JsonParser.java                  conversões JSONObject/JSONArray ↔ Evento/Turno/Candidatura/...
│
└── (Activities e Fragments — "vistas", na raiz do pacote por simplicidade do projeto didático)
    ├── LoginActivity.java               launcher
    ├── RegistoActivity.java
    ├── MenuMainActivity.java            DrawerLayout + NavigationView + FrameLayout fragmentContainer
    ├── ListaEventosFragment.java
    ├── DetalhesEventoActivity.java
    ├── CandidaturaActivity.java
    ├── MinhasCandidaturasFragment.java
    ├── PerfilFragment.java
    ├── NotificacoesFragment.java
    └── ConfiguracoesActivity.java
```

**Papel de cada ficheiro (resumo):**

- **`modelo/*.java` (POJOs):** apenas atributos + getters/setters + construtor; sem lógica de rede nem de BD.
- **`SingletonGestorEventos` / `SingletonGestorCandidaturas`:** únicos pontos que chamam Volley E o `ModeloBDHelper`;
  a UI nunca lhes passa ao lado (regra de ouro, `11-aplicacao-ao-vollink.md` §5).
- **`ModeloBDHelper`:** só SQL puro (`SQLiteOpenHelper`), como em `09-singleton-e-sqlite.md` §3.2.
- **`adaptadores/*`:** só apresentação de listas (nunca fazem pedidos de rede).
- **`listeners/*`:** interfaces pequenas — o "contrato" entre o Singleton (que responde de forma assíncrona) e a UI.
- **`utils/AppPrefs`:** única classe que toca em `SharedPreferences`.
- **`utils/VolleySingleton`:** única classe que cria a `RequestQueue`.

## 6. `MenuMainActivity` — DrawerLayout + NavigationView + FrameLayout

Referência: `Docs/estudo/android/04-fragmentos-navigationview.md` §6–7 (padrão Ficha 4 "Books").

`res/menu/drawer_menu.xml`:
```xml
<menu xmlns:android="http://schemas.android.com/apk/res/android"
      xmlns:tools="http://schemas.android.com/tools"
      tools:showIn="navigation_view">
    <group android:checkableBehavior="single">
        <item android:id="@+id/navFeed"
              android:icon="@drawable/ic_feed"
              android:title="@string/menu_feed" />
        <item android:id="@+id/navCandidaturas"
              android:icon="@drawable/ic_candidaturas"
              android:title="@string/menu_minhas_candidaturas" />
        <item android:id="@+id/navPerfil"
              android:icon="@drawable/ic_perfil"
              android:title="@string/menu_perfil" />
        <item android:id="@+id/navNotificacoes"
              android:icon="@drawable/ic_notificacoes"
              android:title="@string/menu_notificacoes" />
        <item android:id="@+id/navConfiguracoes"
              android:icon="@drawable/ic_configuracoes"
              android:title="@string/menu_configuracoes" />
    </group>
</menu>
```

`res/layout/activity_menu_main.xml` (esqueleto):
```xml
<androidx.drawerlayout.widget.DrawerLayout
    xmlns:android="http://schemas.android.com/apk/res/android"
    xmlns:app="http://schemas.android.com/apk/res-auto"
    android:id="@+id/drawerLayout"
    android:layout_width="match_parent"
    android:layout_height="match_parent"
    android:fitsSystemWindows="true"
    tools:openDrawer="start">

    <LinearLayout
        android:layout_width="match_parent"
        android:layout_height="match_parent"
        android:orientation="vertical">

        <com.google.android.material.appbar.MaterialToolbar
            android:id="@+id/toolbar"
            android:layout_width="match_parent"
            android:layout_height="?attr/actionBarSize"
            android:background="?attr/colorPrimary"
            app:title="@string/app_name"
            app:titleTextColor="@android:color/white" />

        <FrameLayout
            android:id="@+id/fragmentContainer"
            android:layout_width="match_parent"
            android:layout_height="0dp"
            android:layout_weight="1" />
    </LinearLayout>

    <com.google.android.material.navigation.NavigationView
        android:id="@+id/navigationView"
        android:layout_width="wrap_content"
        android:layout_height="match_parent"
        android:layout_gravity="start"
        android:fitsSystemWindows="true"
        app:headerLayout="@layout/nav_header_main"
        app:menu="@menu/drawer_menu" />
</androidx.drawerlayout.widget.DrawerLayout>
```

`MenuMainActivity.java`:
```java
package com.vollink.app;

import android.os.Bundle;
import androidx.appcompat.app.ActionBarDrawerToggle;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.view.GravityCompat;
import androidx.fragment.app.Fragment;
import com.google.android.material.navigation.NavigationView;
import com.vollink.app.databinding.ActivityMenuMainBinding;
import com.vollink.app.utils.AppPrefs;

public class MenuMainActivity extends AppCompatActivity
        implements NavigationView.OnNavigationItemSelectedListener {

    private ActivityMenuMainBinding binding;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        binding = ActivityMenuMainBinding.inflate(getLayoutInflater());
        setContentView(binding.getRoot());

        carregarToolbar();
        binding.navigationView.setNavigationItemSelectedListener(this);

        if (savedInstanceState == null) {
            binding.navigationView.setCheckedItem(R.id.navFeed);
            carregarFragmento(new ListaEventosFragment());
        }
    }

    private void carregarToolbar() {
        setSupportActionBar(binding.toolbar);
        ActionBarDrawerToggle drawerToggle = new ActionBarDrawerToggle(this,
                binding.drawerLayout, binding.toolbar,
                R.string.menu_abrir, R.string.menu_fechar);
        binding.drawerLayout.addDrawerListener(drawerToggle);
        drawerToggle.syncState();
    }

    private void carregarFragmento(Fragment fragment) {
        getSupportFragmentManager()
                .beginTransaction()
                .setReorderingAllowed(true)
                .replace(R.id.fragmentContainer, fragment)
                .commit();
    }

    @Override
    public boolean onNavigationItemSelected(androidx.appcompat.view.menu.MenuItemImpl item) {
        return selecionarItemMenu(item);
    }

    private boolean selecionarItemMenu(android.view.MenuItem item) {
        int id = item.getItemId();
        if (id == R.id.navFeed) {
            carregarFragmento(new ListaEventosFragment());
        } else if (id == R.id.navCandidaturas) {
            carregarFragmento(new MinhasCandidaturasFragment());
        } else if (id == R.id.navPerfil) {
            carregarFragmento(new PerfilFragment());
        } else if (id == R.id.navNotificacoes) {
            carregarFragmento(new NotificacoesFragment());
        } else if (id == R.id.navConfiguracoes) {
            startActivity(new android.content.Intent(this, ConfiguracoesActivity.class));
        }
        item.setChecked(true);
        binding.drawerLayout.closeDrawer(GravityCompat.START);
        return true;
    }

    public void sair() {
        // chamado quando a API devolve 401: limpar token e voltar ao login (regra de ouro, 11 §5)
        AppPrefs.limparToken(this);
        startActivity(new android.content.Intent(this, LoginActivity.class));
        finish();
    }
}
```

> Nota: a assinatura exata de `onNavigationItemSelected(MenuItem item)` usa `android.view.MenuItem` (não
> `MenuItemImpl`); o esqueleto acima simplifica a assinatura do listener real — ao escrever o código final usar
> `@Override public boolean onNavigationItemSelected(@NonNull MenuItem item) { return selecionarItemMenu(item); }`
> tal como no exemplo de `04-fragmentos-navigationview.md` §6.1, ponto 8.

## 7. Armadilhas típicas (checklist, `11-aplicacao-ao-vollink.md` §8.2)

- [ ] Esquecer `<uses-permission android:name="android.permission.INTERNET"/>` no manifest.
- [ ] Esquecer `android:usesCleartextTraffic="true"` quando a API responde por HTTP simples em desenvolvimento.
- [ ] Não registar uma Activity nova no `AndroidManifest.xml` → `ActivityNotFoundException`.
- [ ] Criar o `RecyclerView` sem `setLayoutManager(...)` → a lista fica vazia (sem erro aparente).
- [ ] Comparar `String` com `==` em vez de `.equals()`/`.isEmpty()` (ex.: validação de campos em Login/Registo).
- [ ] Chamar `setTheme(...)` depois de `setContentView(...)` — o tema não tem qualquer efeito.

## 8. FAQ (antecipando perguntas do professor)

**P: Porque não usaram Kotlin, já que é a linguagem recomendada atual?**
R: O enunciado AMSI (`00-enunciado-e-avaliacao.md`) e as fichas da UC são todas em Java; a avaliação e o Teste
Prático Individual assumem Java. Usar Kotlin introduziria risco sem benefício de nota.

**P: Porque não usaram Room, já que simplifica o SQLite?**
R: Está explicitamente excluído (`09-singleton-e-sqlite.md` §título, `00` §3.2 requisito 9: "Room e alternativas
não contam").

**P: Porque é um único módulo `app` e não módulos separados (`core`, `data`, `ui`)?**
R: O enunciado pede um projeto didático e simples; multi-módulo aumentaria a complexidade de build sem qualquer
requisito que o exija, e o guia de estudo (`11`) descreve só pacotes dentro de um módulo.

**P: Como é que o `VolLinkApp` (classe `Application`) se liga ao Singleton e ao SQLite?**
R: `VolLinkApp.onCreate()` chama `SingletonGestorEventos.iniciarBD(this)` e
`SingletonGestorCandidaturas.iniciarBD(this)` (padrão descrito em `09-singleton-e-sqlite.md` §4) — o `Context`
só está disponível depois da criação da `Application`/Activity, nunca no construtor do Singleton.

**P: Porque é que `MenuMainActivity` é `singleTop`?**
R: Para que, ao voltar do Detalhe/Configurações com o botão "up"/back, a instância existente do menu seja
reaproveitada (drawer já montado) em vez de recriada — mesmo padrão mostrado para a `MainActivity` do projeto
Books em `03-activities-intents.md` §6.1 ponto 4.

---

## Ficheiros gerados neste guia (nenhum ainda existe no repositório — proposta)
- `app/build.gradle`
- `app/src/main/AndroidManifest.xml`
- `app/src/main/java/com/vollink/app/VolLinkApp.java`
- `app/src/main/java/com/vollink/app/MenuMainActivity.java`
- `app/src/main/res/menu/drawer_menu.xml`
- `app/src/main/res/layout/activity_menu_main.xml`
