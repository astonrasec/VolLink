🧩 Proposta de implementação (pair programming) — ainda não existe no repositório

# Android — Guia 05: Cache SQLite, SharedPreferences e checklist de entrega

> Fontes únicas: `Docs/estudo/android/09-singleton-e-sqlite.md` (SQLiteOpenHelper, CRUD puro, Singleton+BD),
> `Docs/estudo/android/06-menus-sharedpreferences.md` (SharedPreferences), `Docs/estudo/android/10-api-rest-volley.md`
> (VolleySingleton, fallback para cache), `Docs/estudo/android/11-aplicacao-ao-vollink.md` §5–8
> (checklist de entrega, dicas do Teste Prático Individual).

## 1. Requisito e referência

- SQLite obrigatório para cache local de eventos e candidaturas; **Room não conta**
  (`09-singleton-e-sqlite.md` título + `00-enunciado-e-avaliacao.md` §3.2 requisito 9).
- `SQLiteOpenHelper` com `onCreate`/`onUpgrade` (`09` §3.1–3.2).
- Operações `insert/update/delete` registo a registo, **nunca "apagar tudo e reinserir"**
  (`09` §4; `11-aplicacao-ao-vollink.md` §5).
- Fallback para a cache quando não há rede (já usado no Guia 03, `SingletonGestorEventos.carregarEventos`).
- `VolleySingleton` (fila de pedidos Volley) já definido no Guia 02 — aqui mostramos onde se encaixa no
  esquema geral.
- `AppPrefs` (wrapper de SharedPreferences) já definido no Guia 02.

## 2. `modelo/ModeloBDHelper.java` — SQLiteOpenHelper completo

```java
package com.vollink.app.modelo;

import android.content.ContentValues;
import android.content.Context;
import android.database.Cursor;
import android.database.sqlite.SQLiteDatabase;
import android.database.sqlite.SQLiteOpenHelper;

import java.util.ArrayList;

/**
 * Cache SQLite de Evento e Candidatura (09-singleton-e-sqlite.md §3).
 * Esta classe NÃO conhece Volley nem SharedPreferences — só SQL puro.
 */
public class ModeloBDHelper extends SQLiteOpenHelper {

    private static final String DB_NAME = "vollink_cache.db";
    private static final int DB_VERSION = 1;

    // --- tabela evento ---
    private static final String TABLE_EVENTO = "evento";
    private static final String COL_EV_ID = "id";
    private static final String COL_EV_TITULO = "titulo";
    private static final String COL_EV_CATEGORIA = "categoria";
    private static final String COL_EV_LOCAL = "local";
    private static final String COL_EV_INICIO = "inicio";
    private static final String COL_EV_FIM = "fim";
    private static final String COL_EV_DESCRICAO = "descricao";
    private static final String COL_EV_ORGANIZADOR = "organizador";

    // --- tabela candidatura ---
    private static final String TABLE_CANDIDATURA = "candidatura";
    private static final String COL_CA_ID = "id";
    private static final String COL_CA_EVENTO_ID = "evento_id";
    private static final String COL_CA_TURNO_ID = "turno_id";
    private static final String COL_CA_ESTADO = "estado";
    private static final String COL_CA_DATA = "data_candidatura";

    private final SQLiteDatabase database;

    public ModeloBDHelper(Context context) {
        super(context.getApplicationContext(), DB_NAME, null, DB_VERSION);
        this.database = this.getWritableDatabase();
    }

    @Override
    public void onCreate(SQLiteDatabase db) {
        db.execSQL("CREATE TABLE " + TABLE_EVENTO + " (" +
                COL_EV_ID + " INTEGER PRIMARY KEY, " +
                COL_EV_TITULO + " TEXT NOT NULL, " +
                COL_EV_CATEGORIA + " TEXT, " +
                COL_EV_LOCAL + " TEXT, " +
                COL_EV_INICIO + " TEXT, " +
                COL_EV_FIM + " TEXT, " +
                COL_EV_DESCRICAO + " TEXT, " +
                COL_EV_ORGANIZADOR + " TEXT" +
                ");");

        db.execSQL("CREATE TABLE " + TABLE_CANDIDATURA + " (" +
                COL_CA_ID + " INTEGER PRIMARY KEY, " +
                COL_CA_EVENTO_ID + " INTEGER NOT NULL, " +
                COL_CA_TURNO_ID + " INTEGER NOT NULL, " +
                COL_CA_ESTADO + " TEXT, " +
                COL_CA_DATA + " TEXT" +
                ");");
    }

    @Override
    public void onUpgrade(SQLiteDatabase db, int oldVersion, int newVersion) {
        // alteração estrutural entre versões: recriar (só afeta a cache, nunca dados "de servidor")
        db.execSQL("DROP TABLE IF EXISTS " + TABLE_EVENTO);
        db.execSQL("DROP TABLE IF EXISTS " + TABLE_CANDIDATURA);
        onCreate(db);
    }

    // ===================== CRUD evento (uma operação de cada vez — nunca apagar tudo) =====================

    public boolean existeEvento(int id) {
        Cursor cursor = database.rawQuery(
                "SELECT " + COL_EV_ID + " FROM " + TABLE_EVENTO + " WHERE " + COL_EV_ID + " = ?",
                new String[]{String.valueOf(id)});
        boolean existe = cursor.moveToFirst();
        cursor.close();
        return existe;
    }

    public void inserirEvento(Evento evento) {
        database.insert(TABLE_EVENTO, null, valoresDe(evento));
    }

    public void atualizarEvento(Evento evento) {
        database.update(TABLE_EVENTO, valoresDe(evento),
                COL_EV_ID + " = ?", new String[]{String.valueOf(evento.getId())});
    }

    public void removerEvento(int id) {
        database.delete(TABLE_EVENTO, COL_EV_ID + " = ?", new String[]{String.valueOf(id)});
    }

    private ContentValues valoresDe(Evento evento) {
        ContentValues values = new ContentValues();
        values.put(COL_EV_ID, evento.getId());
        values.put(COL_EV_TITULO, evento.getTitulo());
        values.put(COL_EV_CATEGORIA, evento.getCategoria());
        values.put(COL_EV_LOCAL, evento.getLocal());
        values.put(COL_EV_INICIO, evento.getInicio());
        values.put(COL_EV_FIM, evento.getFim());
        values.put(COL_EV_DESCRICAO, evento.getDescricao());
        values.put(COL_EV_ORGANIZADOR, evento.getOrganizador());
        return values;
    }

    public ArrayList<Evento> getAllEventos() {
        ArrayList<Evento> eventos = new ArrayList<>();
        Cursor cursor = database.rawQuery("SELECT * FROM " + TABLE_EVENTO, null);
        if (cursor.moveToFirst()) {
            do {
                eventos.add(new Evento(
                        cursor.getInt(0), cursor.getString(1), cursor.getString(2),
                        cursor.getString(3), cursor.getString(4), cursor.getString(5),
                        cursor.getString(6), cursor.getString(7)));
            } while (cursor.moveToNext());
        }
        cursor.close();
        return eventos;
    }

    public Evento getEventoPorId(int id) {
        Cursor cursor = database.rawQuery(
                "SELECT * FROM " + TABLE_EVENTO + " WHERE " + COL_EV_ID + " = ?",
                new String[]{String.valueOf(id)});
        Evento evento = null;
        if (cursor.moveToFirst()) {
            evento = new Evento(
                    cursor.getInt(0), cursor.getString(1), cursor.getString(2),
                    cursor.getString(3), cursor.getString(4), cursor.getString(5),
                    cursor.getString(6), cursor.getString(7));
        }
        cursor.close();
        return evento;
    }

    // ===================== CRUD candidatura (mesma lógica, registo a registo) =====================

    public void inserirCandidatura(Candidatura candidatura) {
        database.insert(TABLE_CANDIDATURA, null, valoresDe(candidatura));
    }

    public void atualizarCandidatura(Candidatura candidatura) {
        database.update(TABLE_CANDIDATURA, valoresDe(candidatura),
                COL_CA_ID + " = ?", new String[]{String.valueOf(candidatura.getId())});
    }

    public void removerCandidatura(int id) {
        database.delete(TABLE_CANDIDATURA, COL_CA_ID + " = ?", new String[]{String.valueOf(id)});
    }

    private ContentValues valoresDe(Candidatura candidatura) {
        ContentValues values = new ContentValues();
        values.put(COL_CA_ID, candidatura.getId());
        values.put(COL_CA_EVENTO_ID, candidatura.getEventoId());
        values.put(COL_CA_TURNO_ID, candidatura.getTurnoId());
        values.put(COL_CA_ESTADO, candidatura.getEstado());
        values.put(COL_CA_DATA, candidatura.getDataCandidatura());
        return values;
    }

    public ArrayList<Candidatura> getAllCandidaturas() {
        ArrayList<Candidatura> candidaturas = new ArrayList<>();
        Cursor cursor = database.rawQuery("SELECT * FROM " + TABLE_CANDIDATURA, null);
        if (cursor.moveToFirst()) {
            do {
                candidaturas.add(new Candidatura(
                        cursor.getInt(0), cursor.getInt(1), cursor.getInt(2),
                        cursor.getString(3), cursor.getString(4)));
            } while (cursor.moveToNext());
        }
        cursor.close();
        return candidaturas;
    }
}
```

## 3. `modelo/Candidatura.java` (POJO usado acima)

```java
package com.vollink.app.modelo;

public class Candidatura {
    private final int id;
    private final int eventoId;
    private final int turnoId;
    private String estado;              // "pendente", "confirmada", "cancelada"
    private final String dataCandidatura;

    public Candidatura(int id, int eventoId, int turnoId, String estado, String dataCandidatura) {
        this.id = id;
        this.eventoId = eventoId;
        this.turnoId = turnoId;
        this.estado = estado;
        this.dataCandidatura = dataCandidatura;
    }

    public int getId() { return id; }
    public int getEventoId() { return eventoId; }
    public int getTurnoId() { return turnoId; }
    public String getEstado() { return estado; }
    public void setEstado(String estado) { this.estado = estado; }
    public String getDataCandidatura() { return dataCandidatura; }
}
```

## 4. Onde e quando instanciar a BD — `VolLinkApp.java`

Conforme `09-singleton-e-sqlite.md` §4: a BD é instanciada no Singleton, via um método `iniciarBD(Context)`
chamado o mais cedo possível (na classe `Application`, nunca no construtor do Singleton, que não recebe `Context`).

```java
package com.vollink.app;

import android.app.Application;
import com.vollink.app.modelo.SingletonGestorCandidaturas;
import com.vollink.app.modelo.SingletonGestorEventos;

public class VolLinkApp extends Application {
    @Override
    public void onCreate() {
        super.onCreate();
        SingletonGestorEventos.iniciarBD(this);
        SingletonGestorCandidaturas.iniciarBD(this);
    }
}
```

> Não esquecer `android:name=".VolLinkApp"` em `<application>` no `AndroidManifest.xml` (já incluído no Guia 01).

## 5. Regra "cada operação grava logo na BD" (nunca gravar tudo em `onPause`)

Exemplo já aplicado no Guia 03 (`SingletonGestorEventos.atualizarCache`): cada evento recebido do servidor é
verificado (`existeEvento`) e tratado como `inserirEvento` ou `atualizarEvento` — nunca
`modeloDB.removerAllEventos()` seguido de reinserção total. O mesmo padrão aplica-se ao cancelamento de
candidatura:

```java
// SingletonGestorCandidaturas.java (excerto)
public void cancelarCandidaturaLocal(int candidaturaId) {
    modeloDB.removerCandidatura(candidaturaId);   // uma operação, um registo — nunca "limpar tudo"
}

public void registarCandidaturaLocal(Candidatura candidatura) {
    modeloDB.inserirCandidatura(candidatura);      // reflete imediatamente o POST com sucesso na API
}
```

## 6. Esquema geral (resumo visual, igual ao de `10-api-rest-volley.md` §7)

```
Activity/Fragment  ──pede──▶  SingletonGestorX  ──Volley──▶  API REST
        ▲                          │   ▲                          │
        └─────callback/listener────┘   └──── grava cache ◀────────┘
                                   SQLite (ModeloBDHelper)
```

- A UI nunca chama Volley nem `ModeloBDHelper` diretamente — só o Singleton.
- Sucesso Volley → grava/atualiza SQLite registo a registo → devolve dados por listener.
- Falha de rede (`NoConnectionError`/`TimeoutError`) → o Singleton lê a cache SQLite e devolve-a por listener,
  de forma transparente para a UI (ver `SingletonGestorEventos.carregarEventos`, Guia 03 §5).
- `401` → listener `onSessaoExpirada()` → `AppPrefs.limparToken` + volta ao `LoginActivity` (Guia 01 §6,
  método `MenuMainActivity.sair()`).

## 7. Checklist de entrega completo (`11-aplicacao-ao-vollink.md` §7)

- [ ] `Build → Rebuild Project` **sem erros** — se falhar, a nota do projeto é **0 valores**.
- [ ] **≥ 6 e ≤ ~10** atividades/fragments; fragments efetivamente usados (não só Activities).
  → Contagem desta app: 9 ecrãs (Login, Registo, Feed, Detalhe, Candidatura, Minhas Candidaturas, Perfil,
  Notificações, Configurações) = 5 Activities + 4 Fragments.
- [ ] **≥ 4 funcionalidades com CRUD via Volley**; **C, R, U e D cobertos em pelo menos um recurso**.
  → Candidatura: `POST` (Guia 03 §8), `GET` (Guia 03 §9), `PUT` turno (gap a implementar, Guia 03 §11),
  `DELETE` (Guia 03 §9).
- [ ] **≥ 2 atividades com input**: Login, Registo, Candidatura, Perfil, Configurações.
- [ ] **≥ 2 atividades dinâmicas**: Feed, Detalhe, Minhas Candidaturas, Notificações.
- [ ] **Master/detail funcional**: Feed → Detalhe do evento (Guia 03 §7).
- [ ] **SharedPreferences** (`server_url`, `token`, `user_name`) e **SQLite** (cache evento/candidatura);
  **sem Room**.
- [ ] **Menu de configuração do servidor a funcionar** — testar mudando a URL e confirmando que os pedidos
  seguintes usam o novo endereço (Guia 04 §8).
- [ ] **Rede nunca na main thread** — toda a rede passa por Volley (assíncrono por construção); nenhuma
  classe usa `HttpURLConnection` diretamente.
- [ ] **Relatório PDF** com: introdução (contexto, requisitos finais, motivação); desenvolvimento (metodologia,
  divisão de tarefas, tecnologias, problemas e soluções, justificações, funcionalidades não implementadas);
  conclusões (`00-enunciado-e-avaliacao.md` §4.1).
- [ ] **Repositório GitHub** com os 4 docentes adicionados como membros + link do servidor da API
  (`00-enunciado-e-avaliacao.md` §3.4, §1.1).
- [ ] (só exame normal) upload de imagem + PDF por email; ZIP `AMSI202627_ADENDA_<NR>.ZIP` ≤ 100 MB
  (`00` §4).

## 8. Dicas para o Teste Prático Individual — TPI (`11-aplicacao-ao-vollink.md` §8)

50 minutos de implementação de funcionalidades, avaliação individual (0–100%), multiplica a nota do projeto.
Preparar de **memória** (sem copiar deste guia no teste):

1. **Snippets mentais** a treinar:
   - `Intent` + `putExtra`/`getIntExtra` com chave como constante (Guia 03 §7).
   - `RecyclerView` + `Adapter` + `ViewHolder` + listener de clique (Guia 03 §4).
   - `FragmentManager.beginTransaction().replace(...).commit()` (Guia 01 §6).
   - `SharedPreferences.edit().putString(...).apply()` (Guia 02 §2).
   - `SQLiteOpenHelper` (`onCreate`/`onUpgrade`) + `insert/update/delete/rawQuery` (este guia, §2).
   - `JsonObjectRequest`/`JsonArrayRequest` + `getHeaders()` com `Authorization: Bearer` (Guia 02 §5, Guia 03 §5).
2. **Erros típicos a não repetir sob pressão de tempo:**
   - Esquecer `INTERNET` no manifest.
   - Esquecer `usesCleartextTraffic` em HTTP.
   - Não registar a Activity nova no manifest.
   - `RecyclerView` sem `LayoutManager` (lista não aparece, sem erro visível).
   - Usar `==` para comparar `String`.
   - `setTheme` depois de `setContentView`.
3. **Compilar cedo e muitas vezes**; submeter no Moodle **dentro do prazo** (obrigatório, sem exceções).

## 9. Armadilhas típicas (consolidação final, `11` §8.2)

- [ ] Esquecer `INTERNET` no manifest.
- [ ] Esquecer `usesCleartextTraffic` quando a API responde por HTTP.
- [ ] Não registar uma Activity nova no `AndroidManifest.xml`.
- [ ] `RecyclerView` sem `LayoutManager`.
- [ ] Usar `==` para comparar `String`.
- [ ] `setTheme` depois de `setContentView`.
- [ ] (específico deste guia) chamar `removerAllEventos()`/`removerAllCandidaturas()` e reinserir tudo em vez de
  atualizar registo a registo — além de ineficiente, perde o id interno e pode quebrar referências de
  `Candidatura.eventoId`.
- [ ] Esquecer de fechar o `Cursor` (`cursor.close()`) depois de o percorrer — fuga de recursos.

## 10. FAQ final

**P: Porque é que o `ModeloBDHelper` guarda só colunas de texto/inteiro simples, sem chaves estrangeiras SQL?**
R: SQLite no Android suporta `FOREIGN KEY`, mas o enunciado não exige integridade referencial — para manter a
app "deliberadamente simples" optámos por validar a relação evento↔candidatura em Java (no Singleton), não na BD.

**P: Como se testa o requisito "rede nunca bloqueia a UI"?**
R: Todas as chamadas passam por `VolleySingleton`, que usa a `RequestQueue` assíncrona do Volley (threads
próprias, callbacks na main thread) — nunca `HttpURLConnection`/`Thread` manuais. Para comprovar ao professor:
mostrar que a UI continua responsiva com `ProgressBar` a girar durante o pedido.

**P: O que fazer se o professor pedir para adicionar um novo campo ao evento?**
R: 1) adicionar a coluna em `onCreate` **e** no `onUpgrade` (subir `DB_VERSION`); 2) atualizar `Evento` (POJO);
3) atualizar `JsonParser.parseEvento`; 4) atualizar `valoresDe(Evento)` e o `getAllEventos()`/`getEventoPorId`
do `ModeloBDHelper`. Sempre pela mesma ordem: modelo → parser → BD → UI.

**P: Como garantir que o checklist do requisito 3 (CRUD completo) é defensável na prova oral?**
R: Apontar exatamente os 4 métodos HTTP implementados sobre o recurso Candidatura (Guia 03), com o código de
cada um, e explicar o gap do `PUT` (mudar de turno) como "próximo passo documentado" se ainda não estiver feito
— nunca inventar que está feito se não estiver.

---

## Ficheiros gerados neste guia (proposta)
- `app/src/main/java/com/vollink/app/modelo/ModeloBDHelper.java`
- `app/src/main/java/com/vollink/app/modelo/Candidatura.java`
- `app/src/main/java/com/vollink/app/VolLinkApp.java` (referenciado e detalhado aqui; declarado no Guia 01)

## Resumo dos 5 guias (navegação)
1. `01-criar-projeto-e-arquitetura.md` — projeto, Gradle, manifest, pacotes, `MenuMainActivity`.
2. `02-autenticacao-login-registo.md` — `AppPrefs`, `VolleySingleton`, `LoginActivity`, `RegistoActivity`.
3. `03-feed-detalhe-candidaturas.md` — Feed, Detalhe (master/detail), Candidatura, Minhas Candidaturas.
4. `04-perfil-notificacoes-configuracoes.md` — Perfil, Notificações, Configurações.
5. `05-sqlite-cache-sharedpreferences-e-entrega.md` (este ficheiro) — `ModeloBDHelper`, checklist de entrega, TPI.
