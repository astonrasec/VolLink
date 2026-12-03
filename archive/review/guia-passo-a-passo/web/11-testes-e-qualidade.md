# 11 — Testes e qualidade

## ✅ Já implementado (base) · 🧩 Proposta de implementação (cobertura das funcionalidades novas)

> Fontes: `Docs/estudo/plataformas/09-testes-codeception.md` (mínimo exigido pelo enunciado), `Docs/estudo/plataformas/00-enunciado-e-avaliacao.md` §2.4 (testes de software, 10% da nota) e §2.7 (critérios de avaliação), `Docs/estudo/plataformas/08-aplicacao-ao-vollink.md` §4.1 (checklist de segurança da Fase 2), `Docs/src/desenvolvimento.md` ("Qualidade"). Suites reais listadas por `search_files` em `archive/VolLink_Web/{common,frontend,backend}/tests`.

## 1. O que o enunciado exige (mínimo obrigatório)

`Docs/estudo/plataformas/00-enunciado-e-avaliacao.md` §2.4, citado ao detalhe:

> **Testes unitários — 3 casos de teste sobre um modelo de domínio selecionado:**
> 1. Verificação de **restrições de campos obrigatórios**;
> 2. Verificação de **regras de validação estrutural** (formato, intervalos ou tipos de dados);
> 3. Verificação de **operações de persistência do Active Record** ou **métodos de lógica de negócio interna**.
>
> **Teste funcional — 1 caso de teste:**
> - Validação do **fluxo de submissão do formulário de criação** da entidade principal (**Create do CRUD**), aferindo o **estado final persistido** na camada de dados.

Framework: Codeception (peso 10% da nota total, `Docs/estudo/plataformas/00-enunciado-e-avaliacao.md` §2.7).

## 2. Suites de teste reais já existentes

Levantamento feito com `search_files` sobre `archive/VolLink_Web/`:

### `common/tests/` — modelos de domínio partilhados

| Ficheiro | O que cobre |
|---|---|
| `common/tests/Unit/Models/LoginFormTest.php` | Validação e autenticação do formulário de login |
| `common/tests/Unit/Models/DomainModelsTest.php` | **O ficheiro mais relevante para este guia** — 8 métodos de teste sobre `Event`, `Shift`, `Application`, `Attendance`, `Notification`, `UserDetails`: defaults e relações (`testEventDefaultsAndRelations`), eventos publicados e vagas disponíveis (`testPublishedEventsAndAvailableSeats`), turno dentro das datas do evento (`testShiftMustStayInsideEventDates`), candidatura a corresponder ao evento do turno + duplicação (`testApplicationMustMatchShiftEvent`), presença a corresponder ao turno da candidatura (`testAttendanceMustMatchApplicationShift`), relação `confirmedBy` (`testAttendanceConfirmedByRelation`), tipos/estado de notificação (`testNotificationTypesStatusAndRelations`), relação 1:1 `UserDetails`↔`User` (`testUserDetailsRelationBothWays`) |

`DomainModelsTest` já cumpre, isoladamente, os três tipos de verificação do enunciado **várias vezes** (ex.: `testApplicationMustMatchShiftEvent` testa simultaneamente validação estrutural — `event_id` tem de bater com o turno — e persistência — `$application->save()` e leitura das relações).

### `frontend/tests/Unit/Models/` — formulários de autenticação

| Ficheiro | O que cobre |
|---|---|
| `SignupFormTest.php` | Registo (voluntário/empresa), estado inicial `PENDING` |
| `VerifyEmailFormTest.php` | Confirmação de email, diferenciação voluntário/empresa |
| `PasswordResetRequestFormTest.php` | Pedido de recuperação de password |
| `ResetPasswordFormTest.php` | Alteração de password com token válido |
| `ResendVerificationEmailFormTest.php` | Reenvio do email de verificação |
| `ContactFormTest.php` | Formulário de contacto público |

### `frontend/tests/Functional/` e `Acceptance/` — fluxos HTTP ponta-a-ponta

| Ficheiro | O que cobre |
|---|---|
| `EventFeedCest.php` | **Já citado no guia 06** — feed público sem autenticação, pesquisa, filtros (categoria/localização/datas), detalhe do evento, `404` para rascunhos |
| `SignupCest.php` | Submissão do formulário de registo |
| `VerifyEmailCest.php` | Fluxo de verificação de email por link |
| `ResendVerificationEmailCest.php` | Reenvio de verificação |
| `LoginCest.php` | Login válido/inválido |
| `ProfileCest.php` | Edição de perfil autenticado |
| `ContactCest.php`, `HomeCest.php`, `AboutCest.php` | Páginas institucionais |
| `Acceptance/HomeCest.php` | Teste de aceitação (browser real/headless) da página inicial |

### `backend/tests/Functional/`

| Ficheiro | O que cobre |
|---|---|
| `UserCest.php` | CRUD de utilizadores no back-office (ligado a RF-BO-01, ver guia 07) |
| `LoginCest.php` | Login do back-office, incluindo bloqueio de utilizadores sem `accessBackoffice` |

**Conclusão da auditoria:** o requisito mínimo do enunciado (3 unit + 1 funcional sobre a entidade principal) está **largamente excedido** — `DomainModelsTest` sozinho cobre os 3 tipos exigidos sobre `Event`/`Shift`/`Application`/`Attendance`, e `EventFeedCest` cobre o funcional sobre a entidade principal (`Event`), embora seja um teste de **leitura** (feed/detalhe), não do **Create**. Falta, especificamente, um teste funcional do **formulário de criação de `Event`** — ver secção 4.

## 3. Comandos de qualidade

```powershell
composer cs          # phpcs — verifica PSR-12 (desenvolvimento.md: "Estilo: PSR-12 (composer cs)")
composer cs-fix       # corrige automaticamente o que o phpcs sabe corrigir
composer static       # phpstan — análise estática (common/phpstan.neon)
composer tests        # codeception — corre todas as suites configuradas em codeception.yml
```

Preparação do ambiente de testes (`Docs/estudo/plataformas/09-testes-codeception.md` §4):

```bash
php yii_test migrate              # migra a base de dados de testes (config própria, não a de produção)
vendor/bin/codecept build         # gera os Actors (UnitTester, FunctionalTester...)

vendor/bin/codecept run                              # tudo
vendor/bin/codecept run -c common unit               # só common/unit
vendor/bin/codecept run -c common unit Models/DomainModelsTest.php --debug
vendor/bin/codecept run -c backend functional
```

## 4. Proposta: teste funcional do Create de `Event` (para a nova funcionalidade do guia 08)

Hoje não existe nenhum `EventCreateCest`. Seguindo o esboço de `Docs/estudo/plataformas/09-testes-codeception.md` §6, adaptado às rotas reais do guia [08-eventos-e-turnos.md](08-eventos-e-turnos.md):

```php
<?php

declare(strict_types=1);

namespace frontend\tests\Functional;

use common\models\Event;
use frontend\tests\FunctionalTester;

final class EventCreateCest
{
    public function _before(FunctionalTester $I): void
    {
        // user de fixture com role "empresa" (eventCreate) e conta aprovada
        $I->amLoggedInAs(2);
    }

    public function createEventWithValidData(FunctionalTester $I): void
    {
        $I->amOnRoute('event-manage/create');
        $I->submitForm('#event-form', [
            'Event[title]' => 'Limpeza da praia',
            'Event[description]' => 'Ação de voluntariado na orla costeira.',
            'Event[category]' => 'Ambiente',
            'Event[location]' => 'Leiria',
            'Event[start_time]' => '2027-03-01 09:00:00',
            'Event[end_time]' => '2027-03-01 13:00:00',
            'Event[application_deadline]' => '2027-02-27 23:59:59',
            'Event[capacity]' => '50',
        ]);

        $I->seeRecord(Event::class, ['title' => 'Limpeza da praia', 'status' => Event::STATUS_DRAFT]);
        $I->see('Evento criado em rascunho');
    }

    public function cannotCreateWithoutRequiredFields(FunctionalTester $I): void
    {
        $I->amOnRoute('event-manage/create');
        $I->submitForm('#event-form', ['Event[title]' => '']);

        $I->dontSeeRecord(Event::class, ['description' => 'Ação de voluntariado na orla costeira.']);
    }

    public function volunteerCannotAccessCreate(FunctionalTester $I): void
    {
        $I->amLoggedInAs(3); // user de fixture com role "voluntario" — sem eventCreate
        $I->amOnRoute('event-manage/create');
        $I->seeResponseCodeIs(403);
    }
}
```

Terceiro cenário (`volunteerCannotAccessCreate`) cobre diretamente o critério de avaliação "Autenticação e Autorização" (15%, `Docs/estudo/plataformas/00-enunciado-e-avaliacao.md` §2.7) — garante, por teste automatizado, que a permissão `eventCreate` é mesmo imposta no servidor e não só escondida na UI.

## 5. Proposta: 3 testes unitários adicionais sobre `Event` (foco no CRUD novo)

Para reforçar especificamente as regras de negócio introduzidas pelo guia 08 (capacidade, transições de estado), a acrescentar a `common/tests/Unit/Models/EventTest.php` (ficheiro novo, companheiro de `DomainModelsTest.php`, sem repetir os testes que já lá estão):

```php
<?php

declare(strict_types=1);

namespace common\tests\Unit\Models;

use Codeception\Test\Unit;
use common\models\Event;

final class EventTest extends Unit
{
    // (1) campos obrigatórios
    public function testRequiredFieldsAreEnforced(): void
    {
        $event = new Event();
        verify($event->validate())->false();
        verify($event->hasErrors('title'))->true();
        verify($event->hasErrors('creator_id'))->true();
    }

    // (2) validação estrutural
    public function testCapacityMustBePositiveInteger(): void
    {
        $event = new Event(['capacity' => 0]);
        $event->validate(['capacity']);
        verify($event->hasErrors('capacity'))->true();
    }

    // (3) lógica de negócio interna (estados, nunca strings soltas)
    public function testDefaultStatusIsDraft(): void
    {
        $event = new Event();
        $event->validate();
        verify($event->status)->equals(Event::STATUS_DRAFT);
    }
}
```

Nota: `DomainModelsTest::testEventDefaultsAndRelations` já verifica `status === STATUS_DRAFT` depois de gravar; `EventTest::testDefaultStatusIsDraft` foca-se no **default da validação**, antes da gravação — complementares, não duplicados.

## 6. Checklist de segurança da Fase 2 (`08-aplicacao-ao-vollink.md` §4.1)

Aplicado especificamente às funcionalidades propostas nos guias 08, 09 e 10:

| Prática | Onde se aplica nas propostas |
|---|---|
| **CSRF** | `ActiveForm` nas views de evento/turno (guia 08) gera `_csrf` automaticamente; nenhum formulário usa `Html::beginForm` sem o `csrf` por omissão ativo |
| **Delete só por `POST`** | `VerbFilter` em `actionDeleteShift` (guia 08), `actionWithdraw`/`actionDecide` (guia 09) — todas as mutações de estado por `POST` |
| **Mass assignment** | `actionCreate` de `Event` nunca deixa `creator_id` nem `status` virem do `load()` do pedido (guia 08 §3); `Shift` nunca aceita `event_id` do formulário (atribuído no controlador) |
| **XSS / `Html::encode`** | Todas as views deste conjunto de guias que imprimem dados de utilizador (nome do voluntário, título do evento, motivo de rejeição) devem passar por `Html::encode()`, nunca interpolação direta |
| **SQL injection** | O dashboard da empresa (guia 10) usa `createCommand()` com **parâmetros nomeados** (`:companyId`), nunca concatenação de strings |
| **Transações em Master+Detail** | `actionDecide` (guia 09) envolve a leitura de vagas + mudança de estado numa `Yii::$app->db->beginTransaction()`; `UserForm::save()` (guia 07, já implementado) faz o mesmo para `User`+`UserDetails` |
| **bcrypt** | `User::setPassword()` usa `Yii::$app->security->generatePasswordHash()` — já implementado e reutilizado sem alterações em todos os guias que tocam palavras-passe |

## 7. Armadilhas

1. **Escrever testes só "verdes por acaso".** Um teste que nunca falha (ex.: `assertTrue(true)`) não conta — os exemplos acima falham deliberadamente se a regra de negócio for quebrada (ex.: `testCapacityMustBePositiveInteger` falha se alguém remover a regra `min => 1` de `Event::rules()`).
2. **Testes unitários a bater na base de dados de produção.** `php yii_test migrate` usa configuração de teste própria (`*/config/test.php`, já existente) — nunca apontar os testes à BD real.
3. **Esquecer fixtures para o `creator_id` de `Event`.** Testes de `Event` exigem um `User` válido gravado antes (ver `DomainModelsTest::_before()`), senão a FK falha mesmo com dados "corretos" no resto do modelo.
4. **Confundir teste funcional com teste de aceitação.** `Functional` corre sem browser real (módulo `Yii2`), mais rápido; `Acceptance` precisa de um driver de browser (Selenium/WebDriver) — o enunciado só exige o funcional.

## 8. FAQ

**P: Qual é "a entidade principal" para efeitos do teste funcional obrigatório?**
R: `Event` — é o agregador central do domínio (RF-FO-02/03/04, Master de `Shift`, `Application` via `Shift`, `Notification`), e a sua criação é a ação mais crítica a validar com um teste de Create.

**P: Os testes já existentes chegam para a nota de 10% mesmo sem o `EventCreateCest`?**
R: O mínimo (3 unit + 1 funcional) já está coberto por `DomainModelsTest` + `EventFeedCest`, mas `EventFeedCest` testa **leitura** pública, não o **Create**; a proposta da secção 4 fecha essa lacuna específica assim que o CRUD de eventos do guia 08 for implementado.

**P: Porque Codeception e não PHPUnit puro?**
R: É a escolha do enunciado (§2.6: "Testes com Codeception") e já está configurado no `codeception.yml` do repositório, com módulos Yii2 (`amOnRoute`, `seeRecord`, `amLoggedInAs`) que simplificam testes funcionais sobre controllers Yii2.

**P: `composer static` (PHPStan) é exigido pelo enunciado?**
R: Não é um dos testes obrigatórios de §2.4, mas conta para "Qualidade de implementação, otimização e inovação" (10%, §2.7) e já está configurado (`phpstan.neon` existente) — correr antes de cada PR, como indicado em `desenvolvimento.md`.
