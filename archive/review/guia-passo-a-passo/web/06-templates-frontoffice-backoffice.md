# 06 — Templates front-office e back-office

## ✅ Já implementado

> Fontes: `Docs/src/desenvolvimento.md` ("Templates de interface"), `Docs/src/arquitetura.md` ("Templates de interface" e "Tabela `user` intocada"), `Docs/src/roadmap.md` (linha "✅ Templates de interface..."), `Docs/estudo/plataformas/00-enunciado-e-avaliacao.md` (§2.1 Fase 1: "templates web para as UIs ... sem funcionalidades"), código real em `archive/VolLink_Web/backend/` e `archive/VolLink_Web/frontend/`.

## 1. O que a Fase 1 do enunciado exige

`Docs/estudo/plataformas/00-enunciado-e-avaliacao.md` §2.1 pede, sem ligação a dados reais:

- Página principal do front-office e respetivos menus, **sem funcionalidades** (template do htmlcodex.com ou HTML/CSS equivalente).
- Dashboard (página principal) do back-office e menus, **sem funcionalidades** (módulo AdminLTE).

`Docs/src/desenvolvimento.md` ("Templates de interface") e `Docs/src/arquitetura.md` fixam os **únicos** templates permitidos:

| Aplicação | Template permitido |
|---|---|
| `backend/` | [`hail812/yii2-adminlte3`](https://github.com/hail812/yii2-adminlte3) (AdminLTE 3, assenta em Bootstrap 4 / `yiisoft/yii2-bootstrap4`) |
| `frontend/` | Um template do [htmlcodex.com](https://htmlcodex.com/) **ou** HTML e CSS próprio |

Não se acrescentam outras bibliotecas de CSS ou de ícones — regra repetida em `desenvolvimento.md` e no enunciado deste guia.

## 2. Back-office: AdminLTE 3

Instalação (documentada em `arquitetura.md`):

```powershell
composer require "hail812/yii2-adminlte3:~1.1"
```

O pacote traz as vistas de layout, os *assets* (CSS/JS do AdminLTE) e os widgets (`Menu`, `Breadcrumbs`, `Alert`) usados no `backend/views/layouts/main.php`. O dashboard (`backend/views/site/index.php`) e o menu lateral (sidebar) vêm diretamente dos mockups em `Docs/src/assets/mockups/backoffice/dashboard.png`.

**Armadilha:** o AdminLTE 3 não é o mesmo que "Yii2 Advanced" — o enunciado (§2.1) chama-lhe por vezes "módulo Yii2 Admin LTE", mas o pacote real instalado é `hail812/yii2-adminlte3`. O Yii2 Advanced é só o esqueleto de pastas (`frontend/`, `backend/`, `common/`, `console/`); **não conta como template de interface** (ver `arquitetura.md` §"Templates de interface").

## 3. Front-office: HTML/CSS próprio

O projeto optou por **HTML e CSS próprio** (não um template do htmlcodex.com), construído a partir dos mockups de `Docs/src/mockups.md`. Dois ficheiros concentram essa decisão:

- `frontend/web/css/site.css` — todo o estilo visual (grelhas, cartões, pills de estado, formulários, drawers).
- `frontend/helpers/Icon.php` — um *helper* estático que devolve **SVG inline** para cada ícone usado nas vistas (nunca se inclui uma biblioteca de ícones externa como Font Awesome ou Bootstrap Icons no frontend).

```php
// frontend/helpers/Icon.php (padrão usado nas vistas)
echo Icon::get('calendar'); // devolve uma string com <svg>...</svg>
```

Nas views, chama-se sempre `Icon::get('nome')` em vez de `<i class="fas fa-...">`, porque o front-office não usa Font Awesome (essa biblioteca só está disponível no back-office, via AdminLTE).

## 4. `MockData`: o papel dos dados de exemplo

A Fase 1 pede páginas **sem funcionalidades**. Para construir o HTML dos mockups sem ligar ainda à base de dados, o projeto tem duas classes-espelho:

- `backend/mock/MockData.php`
- `frontend/mock/MockData.php`

Cada uma expõe métodos estáticos que devolvem **arrays PHP** com a forma dos dados que a view precisa — por exemplo, `MockData::companyEvents()`, `MockData::notifications()`, `MockData::pendingApplications()`. As views (`backend/views/*`, `frontend/views/*`) continuam, nas funcionalidades ainda não implementadas, a chamar estes métodos a partir do controlador:

```php
// frontend/controllers/CompanyController.php (ainda por ligar — ver roadmap linha 4)
public function actionDashboard(): string
{
    return $this->render('dashboard', [
        'stats' => MockData::companyStats(),
        'events' => MockData::companyEvents(),
        'applications' => MockData::pendingApplications(),
    ]);
}
```

Isto cumpre exatamente o espírito da Fase 1: a página existe, tem a estrutura visual certa, mas não há lógica de negócio nem leitura real da base de dados. `desenvolvimento.md` é explícito sobre o destino deste código:

> "As páginas dos mockups já existem em `backend/views` e `frontend/views` e leem `MockData`. Ao criar o modelo de uma funcionalidade, o controlador passa a fazer a query e o método do `MockData` que deixou de ser usado apaga-se."

Ou seja: `MockData` é **andaime temporário**, não arquitetura definitiva. Cada funcionalidade ligada a dados reais deve eliminar o método correspondente de `MockData` (não deixar código morto).

## 5. Exemplo real de substituição: o feed público de eventos (US1)

O requisito RF-FO-04 ("feed de eventos publicados, ordenado por data de início, com paginação") já está implementado e liga-se aos modelos reais — é o exemplo perfeito de "antes/depois" entre mock e dados reais.

### Antes (padrão que ainda existe noutras páginas, ex. `CompanyController::actionEvents`)

```php
// frontend/controllers/CompanyController.php — ainda usa MockData (ver 08 e 10)
public function actionEvents(string $estado = 'todos'): string
{
    $filter = array_key_exists($estado, self::EVENT_TABS) ? $estado : 'todos';
    $events = MockData::companyEvents();

    if (isset(self::EVENT_STATES[$filter])) {
        $events = array_values(array_filter(
            $events,
            static fn (array $event): bool => $event['state'] === self::EVENT_STATES[$filter],
        ));
    }

    return $this->render('events', ['events' => $events, 'filter' => $filter, 'tabs' => self::EVENT_TABS]);
}
```

Aqui `MockData::companyEvents()` devolve um **array de arrays associativos** (`['state' => 'Publicado', ...]`), e o filtro é feito em PHP puro com `array_filter`, sem qualquer query SQL.

### Depois (real, já implementado): `frontend/controllers/EventController.php`

```php
declare(strict_types=1);

namespace frontend\controllers;

use common\models\Event;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

final class EventController extends Controller
{
    public function actionView(int $id): string
    {
        $event = Event::find()
            ->where(['id' => $id, 'status' => Event::STATUS_PUBLISHED])
            ->with(['creator.details', 'shifts'])
            ->one();

        if ($event === null) {
            throw new NotFoundHttpException('O evento não existe ou ainda não foi publicado.');
        }

        return $this->render('view', ['event' => $event]);
    }
}
```

E o feed em si usa `Event::findPublished()` (definido no próprio modelo `common/models/Event.php`):

```php
// common/models/Event.php
public static function findPublished(): ActiveQuery
{
    return static::find()
        ->where(['status' => self::STATUS_PUBLISHED])
        ->orderBy(['start_time' => SORT_ASC]);
}
```

### Diferenças-chave entre o padrão mock e o padrão real

| Aspeto | `MockData` (mock) | `Event::find()` (real) |
|---|---|---|
| Origem dos dados | Array PHP codificado à mão no `MockData.php` | Query `ActiveQuery` sobre a tabela `event` |
| Tipo devolvido à view | `array` associativo | Objeto `ActiveRecord` (`Event`), com acesso a `$event->title`, `$event->getShifts()`, etc. |
| Filtros | `array_filter` em memória | `->where(...)` traduzido para SQL (`WHERE status = 'PUBLISHED'`) |
| Relações (turnos, empresa) | Teriam de ser arrays aninhados à mão | `->with(['creator.details', 'shifts'])` faz *eager loading* real (ver [Plataformas 04 §2.4](../../../Docs/estudo/plataformas/04-basic-advanced-master-detail.md)) |
| Estados do evento | Strings livres em português (`'Publicado'`) | Constantes PHP em inglês (`Event::STATUS_PUBLISHED`), nunca strings soltas (regra de `desenvolvimento.md`) |
| Vagas disponíveis | Calculadas/fixas no array mock | Calculadas em tempo real: `$event->getAvailableSeats()` = `capacity - candidaturas APPROVED` |
| Erro 404 | Não existe — o mock devolve sempre algo | `NotFoundHttpException` se o evento não existir ou não estiver `PUBLISHED` |

Reparem que o `404` é uma regra de negócio: um `DRAFT` nunca deve ser visível publicamente, mesmo que alguém adivinhe o `id` na URL — isto só é possível porque a query filtra por `status` **no SQL**, e não depois, em PHP.

## 6. Testes já ligados a este exemplo

`frontend/tests/Functional/EventFeedCest.php` cobre: lista sem autenticação, pesquisa por texto, filtros de categoria/localização/data, detalhe do evento e `404` para rascunhos. É o modelo a seguir quando se substituir outro `MockData` por dados reais (ver [11-testes-e-qualidade.md](11-testes-e-qualidade.md)).

## 7. Armadilhas

1. **Misturar templates.** Nunca incluir Bootstrap do AdminLTE no `frontend/`, nem ícones Font Awesome fora do `backend/`. O enunciado e `desenvolvimento.md` são explícitos: só os dois templates listados, sem adicionar bibliotecas de CSS/ícones.
2. **Deixar `MockData` morto.** Ao ligar uma página a dados reais, apagar o método de `MockData` que deixou de ser chamado — caso contrário acumula-se código morto que confunde quem lê o repositório.
3. **Esquecer o crédito do HTML Codex.** Se algum dia se optar por um template do htmlcodex.com em vez do HTML/CSS próprio, a licença CC BY 4.0 obriga a manter o link de crédito no rodapé (`arquitetura.md`).
4. **Confundir "Advanced" com "template de interface".** O Yii2 Advanced é estrutura de pastas, não front-end.

## 8. FAQ (perguntas típicas do professor)

**P: Porque é que o back-office usa AdminLTE e o front-office não usa nada do htmlcodex.com?**
R: O enunciado permite as duas opções para o front-office (htmlcodex.com **ou** HTML/CSS); o grupo optou por construir o seu próprio CSS a partir dos mockups para ter controlo total sobre a UI e evitar as limitações de licença do HTML Codex. O back-office só tem uma opção permitida: AdminLTE 3 via `hail812/yii2-adminlte3`.

**P: Onde estão os ícones do front-office, já que não há biblioteca de ícones?**
R: `frontend/helpers/Icon.php` devolve SVG inline por nome (`Icon::get('calendar')`). É um helper estático do próprio projeto, não uma dependência externa.

**P: `MockData` é parte da arquitetura final?**
R: Não. É andaime da Fase 1. Cada funcionalidade, ao ser implementada com o modelo real (ver guias 08, 09 e 10), substitui a chamada a `MockData` pela query ActiveRecord correspondente e remove o método não utilizado.

**P: Como provar que o feed de eventos já não usa mock?**
R: `frontend/controllers/EventController.php` e `frontend/controllers/SiteController.php` não importam `frontend\mock\MockData`; usam apenas `common\models\Event`. O teste `EventFeedCest.php` verifica o comportamento fim-a-fim, incluindo o `404` de rascunhos — um resultado impossível de obter com um array estático de mock.

**P: Que outras páginas ainda usam `MockData` neste momento?**
R: `frontend/controllers/ApplicationController.php`, `CompanyController.php`, `NotificationController.php` e `backend/controllers/EventController.php`/`CompanyController.php` — todas marcadas com comentários `TODO(feat/...)` no próprio código, e cobertas pelos guias [08](08-eventos-e-turnos.md), [09](09-candidaturas-e-presencas.md) e [10](10-empresa-notificacoes-backoffice-final.md).
