# Guia passo a passo — VolLink resolvido e explicado

> Material de apoio ao **pair programming** (sem agentes de IA a escrever código na
> entrega — ver `archive/review/README.md` §1 para as regras do professor). Cada
> ficheiro explica **um ponto do projeto**, com teoria (ligada a `Docs/estudo/`),
> código real ou proposto, armadilhas conhecidas e uma FAQ final. Serve para tirar
> dúvidas enquanto se reescreve o projeto à mão.

## Como ler

Cada ficheiro começa com um destes dois cabeçalhos:

- **✅ Já implementado no repositório** — descreve código que já existe em
  `archive/VolLink_Web/`; os excertos são reais, lidos diretamente do repositório.
- **🧩 Proposta de implementação (pair programming)** — a funcionalidade ainda não
  existe (ver `Docs/src/roadmap.md`); o ficheiro propõe uma solução completa e
  concreta, seguindo sempre os padrões já usados no resto do projeto e a matéria de
  `Docs/estudo/`. É um ponto de partida para escrever o código em par, não um
  substituto para o escrever.

Em caso de dúvida sobre um facto concreto (nome de ficheiro, estado, permissão),
a fonte não é este guia — é sempre `Docs/src/*.md`, `Docs/estudo/**/*.md` ou o
código em `archive/VolLink_Web/`. Este guia só organiza e explica essas fontes.

Ver também `archive/review/README.md` para o histórico do projeto e a revisão
crítica (o que estava mal desenhado, como o RBAC inicial, e porquê).

---

## 1. Website — PLSI (`archive/VolLink_Web/`)

| # | Ficheiro | Estado | Conteúdo |
|---|---|---|---|
| 01 | [`web/01-fundacao-e-ambiente.md`](web/01-fundacao-e-ambiente.md) | ✅ | Yii2 Advanced, estrutura de pastas, instalação, environments, aliases Apache |
| 02 | [`web/02-base-de-dados-e-migracoes.md`](web/02-base-de-dados-e-migracoes.md) | ✅ | As 7 tabelas de domínio, migrações reais, soft delete, regras de FK/estado |
| 03 | [`web/03-modelos-activerecord.md`](web/03-modelos-activerecord.md) | ✅ | `User`, `UserDetails`, `Event`, `Shift`, `Application`, `Attendance`, `Notification` |
| 04 | [`web/04-rbac-passo-a-passo.md`](web/04-rbac-passo-a-passo.md) | ✅ | RBAC construído do zero, correto à primeira; o erro histórico do "voluntário-coordenador" |
| 05 | [`web/05-autenticacao-e-registo.md`](web/05-autenticacao-e-registo.md) | ✅ | Login, registo (voluntário vs empresa), verificação de email |
| 06 | [`web/06-templates-frontoffice-backoffice.md`](web/06-templates-frontoffice-backoffice.md) | ✅ | AdminLTE 3, HTML/CSS próprio, `MockData` → modelos reais (US1) |
| 07 | [`web/07-perfil-e-utilizadores-backoffice.md`](web/07-perfil-e-utilizadores-backoffice.md) | ✅ | Perfil (editar/password), CRUD de utilizadores com soft delete |
| 08 | [`web/08-eventos-e-turnos.md`](web/08-eventos-e-turnos.md) | 🧩 | CRUD de eventos/turnos pela empresa, Master-Detail, ciclo de vida |
| 09 | [`web/09-candidaturas-e-presencas.md`](web/09-candidaturas-e-presencas.md) | 🧩 | Candidaturas por turno, aprovação/rejeição, presenças e horas |
| 10 | [`web/10-empresa-notificacoes-backoffice-final.md`](web/10-empresa-notificacoes-backoffice-final.md) | 🧩 | Perfil público da empresa, dashboard, notificações/email, recuperação de password, back-office ligado aos modelos reais |
| 11 | [`web/11-testes-e-qualidade.md`](web/11-testes-e-qualidade.md) | ✅/🧩 | Codeception, mínimos exigidos, `composer cs/static/tests`, checklist de segurança |

## 2. API REST (extensão do website, `api/` — por criar)

| # | Ficheiro | Estado | Conteúdo |
|---|---|---|---|
| 01 | [`api/01-fundacao-e-autenticacao-api.md`](api/01-fundacao-e-autenticacao-api.md) | 🧩 | Quarta aplicação Yii2 no mesmo repositório, token Bearer sobre `auth_key` |
| 02 | [`api/02-endpoints-eventos-perfil-candidaturas.md`](api/02-endpoints-eventos-perfil-candidaturas.md) | 🧩 | Os 14 endpoints, controllers e exemplos de pedido/resposta JSON |
| 03 | [`api/03-seguranca-testes-e-checklist.md`](api/03-seguranca-testes-e-checklist.md) | 🧩 | Segurança (RNF-07), testes, checklist do requisito "CRUD completo" da AMSI |

## 3. App Android — AMSI (projeto Gradle separado — por criar)

| # | Ficheiro | Estado | Conteúdo |
|---|---|---|---|
| 01 | [`android/01-criar-projeto-e-arquitetura.md`](android/01-criar-projeto-e-arquitetura.md) | 🧩 | Novo projeto no Android Studio, `build.gradle`, pacotes, `MenuMainActivity` |
| 02 | [`android/02-autenticacao-login-registo.md`](android/02-autenticacao-login-registo.md) | 🧩 | `LoginActivity`, `RegistoActivity`, Volley + token em `SharedPreferences` |
| 03 | [`android/03-feed-detalhe-candidaturas.md`](android/03-feed-detalhe-candidaturas.md) | 🧩 | Feed (RecyclerView), Detalhe (master/detail), Candidatura, Minhas candidaturas |
| 04 | [`android/04-perfil-notificacoes-configuracoes.md`](android/04-perfil-notificacoes-configuracoes.md) | 🧩 | Perfil, Notificações, Configurações do servidor |
| 05 | [`android/05-sqlite-cache-sharedpreferences-e-entrega.md`](android/05-sqlite-cache-sharedpreferences-e-entrega.md) | 🧩 | `SQLiteOpenHelper`, `VolleySingleton`, `AppPrefs`, checklist final de entrega |

---

## Divisão por UC (para não misturar critérios de avaliação)

- **PLSI** (back-office, front-office, RBAC, testes) → secção 1 (website) +
  secção 2 (API, porque é código Yii2 no mesmo repositório).
- **AMSI** (app Android) → secção 3, projeto Gradle totalmente à parte, só ligado
  por HTTP à API da secção 2.

Critérios de peso (não repetidos nos ficheiros individuais, ver sempre
`Docs/estudo/plataformas/00-enunciado-e-avaliacao.md` e
`Docs/estudo/android/00-enunciado-e-avaliacao.md` para os valores exatos):
Front-end 20 % · Back-end 45 % · Autenticação/Autorização 15 % · Testes 10 % ·
Qualidade 10 % (PLSI); PE1 15 % + PE2 15 % + P1 20 % + P2 50 % × %TPI (AMSI).
