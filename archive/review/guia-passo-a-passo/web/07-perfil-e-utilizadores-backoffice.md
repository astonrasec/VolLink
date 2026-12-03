# 07 — Perfil e utilizadores (back-office)

## ✅ Já implementado

> Fontes: `Docs/src/requisitos.md` (RF-FO-05, RF-FO-12, RF-BO-01, RF-BO-05), `Docs/src/funcionalidades-web.md` (§2 Perfil, §10 Back-office), `Docs/src/desenvolvimento.md` (convenções), `Docs/estudo/plataformas/06-widgets-dataprovider-softdelete.md` (Soft Delete), `Docs/estudo/plataformas/07-gridview-avancado-roles-por-user.md` (GridView, SearchModel, `getRolesByUser`, `visibleButtons`), código real em `frontend/controllers/ProfileController.php`, `backend/controllers/UserController.php`, `backend/models/UserForm.php`, `backend/views/user/index.php`.

## 1. Perfil do voluntário/empresa autenticado: `ProfileController`

Requisitos cobertos: RF-FO-05 (consultar/editar nome, competências, data de nascimento), RF-FO-12 (alterar palavra-passe com confirmação da atual), RF-FO-14 (histórico de participações e total de horas).

```php
// frontend/controllers/ProfileController.php (real)
final class ProfileController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['password' => ['post']],
            ],
        ];
    }
    // actionIndex, actionUpdate, actionPassword...
}
```

Pontos a destacar:

- `AccessControl` com `'roles' => ['@']` é o **ACF simples** da aula 05 (`Docs/estudo/plataformas/05-autenticacao-acf-rbac.md` §5): basta estar autenticado, não há regra RBAC fina — qualquer utilizador autenticado só vê e edita o **seu próprio** perfil (`Yii::$app->user->identity`), nunca o de outro utilizador por `id` na URL.
- `VerbFilter` força `actionPassword` a aceitar só `POST` — alinhado com a regra de segurança de `Docs/estudo/plataformas/08-aplicacao-ao-vollink.md` §4.1 ("delete só por POST"; aqui aplica-se o mesmo princípio a uma ação que muda estado sensível).
- O histórico de horas (RF-FO-14) é calculado com uma query real, não armazenado:

```php
$attendances = Attendance::find()
    ->innerJoinWith('application')
    ->with('shift.event')
    ->where(['application.user_id' => $user->id, 'attendance.confirmed' => 1])
    ->orderBy(['attendance.id' => SORT_DESC])
    ->all();

$total = 0.0;
foreach ($attendances as $attendance) {
    $total += (float) $attendance->hours_worked;
}
```

`innerJoinWith('application')` filtra **só** as presenças do utilizador autenticado (nunca de outro voluntário), e `with('shift.event')` faz eager loading de duas relações encadeadas para a view não disparar uma query por linha (problema N+1 — ver `Docs/estudo/plataformas/04-basic-advanced-master-detail.md` §2.4).

- `currentDetails()` devolve sempre um `UserDetails` válido, mesmo que o utilizador ainda não tenha perfil gravado (`?? new UserDetails(...)`) — evita `null` na view sem complicar o controlador com condicionais.

### `ProfileForm` e `ChangePasswordForm`

Não são `ActiveRecord`: são `yii\base\Model` (formulários desacoplados do modelo de base de dados), o padrão recomendado quando o formulário não mapeia 1:1 para uma tabela ou mistura campos de mais do que uma. `ProfileForm` grava em `UserDetails` (nome, competências, data de nascimento); `ChangePasswordForm` valida a palavra-passe atual antes de chamar `$user->setPassword()` (bcrypt via `Yii::$app->security->generatePasswordHash()`, RNF-03).

## 2. Gestão de utilizadores no back-office: `UserController` + `UserForm`

Requisitos: RF-BO-01 (criar, editar, desativar), RF-BO-05 (alterar estado e ver último login).

```php
// backend/controllers/UserController.php (real)
public function behaviors(): array
{
    return [
        'access' => [
            'class' => AccessControl::class,
            'rules' => [
                ['allow' => true, 'roles' => ['userModerate']],
            ],
        ],
        'verbs' => [
            'class' => VerbFilter::class,
            'actions' => ['delete' => ['post']],
        ],
    ];
}
```

Dois detalhes de segurança da Fase 2 (`Docs/estudo/plataformas/08-aplicacao-ao-vollink.md` §4.1) já cumpridos:

1. **`delete` só por `POST`** via `VerbFilter`, evitando apagar uma conta com um link `GET`/CSRF.
2. **Guarda contra apagar a própria conta**, em `actionDelete`:

```php
public function actionDelete(int $id): Response
{
    $user = $this->findUser($id);

    if ($user->id === Yii::$app->user->id) {
        Yii::$app->session->setFlash('error', 'Não podes eliminar a tua própria conta.');
    } else {
        $user->softDelete();
        Yii::$app->session->setFlash('success', 'Utilizador eliminado.');
    }

    return $this->redirect(['index']);
}
```

### Soft delete real (`User::softDelete()`)

```php
// common/models/User.php
public function softDelete(): bool
{
    $this->deleted_at = time();

    return $this->save(false, ['deleted_at']);
}
```

Isto segue exatamente `Docs/estudo/plataformas/06-widgets-dataprovider-softdelete.md` §4.1, com uma variação: o estudo usa `status = 0` para "eliminado"; o VolLink usa uma coluna dedicada `deleted_at` (timestamp nullable) **em adição** a `status` (que continua a distinguir ativo/inativo). É uma decisão de modelo de dados documentada em `Docs/src/base-de-dados.md` — não há contradição, apenas uma coluna extra para o "quando foi eliminado" ficar explícito, em vez de sobrecarregar `status` com um terceiro significado.

As listagens já excluem eliminados:

```php
// backend/controllers/UserController.php
public function actionIndex(): string
{
    $users = User::find()->with('details')->where(['deleted_at' => null])->orderBy(['id' => SORT_DESC])->all();

    return $this->render('index', ['users' => $users]);
}
```

E o `User::findIdentity()` (login) já filtra `deleted_at => null` — um utilizador eliminado não consegue autenticar-se, cumprindo a ligação natural entre soft delete e autenticação descrita no estudo 06.

### Atribuição de role na criação (`UserForm::save()`)

```php
// backend/models/UserForm.php (real, resumido)
$auth = Yii::$app->authManager;
$auth->revokeAll($user->id);
$auth->assign($auth->getRole($this->role), $user->id);
```

Cada vez que o SysAdmin cria ou edita um utilizador, o `UserForm` revoga todos os roles anteriores e atribui exatamente um, escolhido de `UserForm::ROLES` (`voluntario`, `empresa`, `sysAdmin`). Isto garante que nunca há dois roles em simultâneo — coerente com `Docs/src/permissoes.md` ("3 roles"; não há hierarquia nem acumulação no MVP).

Guarda adicional em `UserForm::validateOwnAccount()`: um administrador não pode mudar o próprio `role` nem o próprio `status` (perdia o acesso ao back-office sem outra conta sysAdmin disponível) — regra de negócio específica do VolLink, não prevista no estudo genérico.

A criação/edição de `User` + `UserDetails` corre em **transação** (`Yii::$app->db->beginTransaction()`), porque são duas tabelas que têm de ficar consistentes (padrão Master+Detail de integridade, ver `08-aplicacao-ao-vollink.md` §4.1).

## 3. Pretty URLs (`urlManager`)

`frontend/config/main.php` já ativa URLs amigáveis:

```php
'urlManager' => [
    'enablePrettyUrl' => true,
    'showScriptName' => false,
    'rules' => [],
],
```

Com `enablePrettyUrl` e `showScriptName => false`, uma rota como `index.php?r=event/view&id=12` passa a ser acedida como `/event/view/12` (ou `/event/view?id=12`, consoante as regras declaradas) sem o `index.php` visível, desde que o `.htaccess`/Apache reescreva os pedidos para `index.php` (ver `Docs/src/arquitetura.md` §"Fluxo de um pedido web"). O array `rules` está vazio porque, para já, as rotas automáticas (`controller/action`) chegam; regras explícitas só são precisas quando se quer um padrão diferente (ex.: `event/<id:\d+>` em vez de `event/view?id=12`).

**Nota:** a configuração de testes (`frontend/config/test.php`) força `showScriptName => true` — necessário para o Codeception conseguir montar URLs determinísticas nos testes funcionais sem depender de reescrita Apache no ambiente de teste.

## 4. GridView, SearchModel e `getRolesByUser`: o que falta segundo a aula 07

`Docs/estudo/plataformas/07-gridview-avancado-roles-por-user.md` propõe, para listagens com filtros e papéis, três peças: `SearchModel` (filtros com `andFilterWhere`), `GridView` com `visibleButtons` ligado a `can()`, e `getRolesByUser()` para mostrar o papel de cada linha.

**Verificação no código real (`backend/views/user/index.php`):** a vista **não** usa `GridView` nem `ActiveDataProvider`. Usa uma tabela HTML normal (`<table class="table vl-table">`), preenchida em PHP puro a partir do array `$users` devolvido pelo controlador, com um filtro de pesquisa e de estado feito em **JavaScript no browser** (atributos `data-filter-table`, `data-filter-search`, `data-filter-state`), não em SQL. Ainda assim, já usa `getRolesByUser()`:

```php
// backend/views/user/index.php (real)
$typeOf = static function (User $user): string {
    $roles = array_keys(Yii::$app->authManager->getRolesByUser($user->id));

    return UserForm::ROLES[$roles[0] ?? ''] ?? '-';
};
```

Isto corresponde exatamente ao §3 da aula 07, mas sem o `format => 'raw'` + badges HTML sugerido lá (aqui `Html::encode($typeOf($user))` imprime só texto simples, dentro de um `<td>`).

### Avaliação: falta ou não falta o upgrade?

Para o âmbito do MVP (poucas dezenas de utilizadores esperados em ambiente académico), a tabela HTML com filtro client-side **cumpre o requisito funcional** (RF-BO-01, RF-BO-05) e os critérios de Fase 1 (CRUD completo com soft delete). Não há, no entanto, **paginação no servidor** nem **filtro traduzido em SQL** — o filtro de pesquisa/estado só atua sobre os `$users` já carregados na página, o que não escala e não é o padrão ensinado na aula 07 para avaliação de "qualidade/otimização" (10% da nota, `Docs/estudo/plataformas/00-enunciado-e-avaliacao.md` §2.7).

**Proposta de upgrade (pair programming, não aplicada ainda):**

1. Criar `backend/models/UserSearch.php` (extends `User`), com atributos virtuais `$name`, `$role`, `$state` marcados `safe`, e `search($params): ActiveDataProvider` com `andFilterWhere` + `joinWith('details')` + `joinWith('assignments')` (requer uma relação `User::getAssignments()` para `auth_assignment`, hoje inexistente).
2. Substituir a tabela HTML em `backend/views/user/index.php` por `GridView::widget([...])`, com:
   - coluna de cargo via `getRolesByUser()` + `'format' => 'raw'` (badges, como no exemplo da aula 07 §3.1);
   - `ActionColumn` com `visibleButtons => ['delete' => fn ($model) => $model->id !== Yii::$app->user->id]`, movendo a guarda "não podes eliminar-te" também para a UI, não só para o controlador.
3. Manter o filtro de pesquisa textual, mas resolvido com `andFilterWhere(['like', 'user_details.name', $this->name])` em vez de JavaScript.

Isto não é urgente para a Fase 1 (que já está concluída e aprovada nos mockups), mas é o caminho recomendado se a lista de utilizadores crescer ou se o professor pedir explicitamente paginação/filtro no servidor na Fase 2.

## 5. Armadilhas

1. **Comparar `status` com `deleted_at`** — são colunas diferentes; o login filtra as duas.
2. **Esquecer `revokeAll` antes de `assign`** — sem isto, um utilizador pode acumular roles incompatíveis (ex.: `voluntario` + `empresa` em simultâneo), violando a regra de negócio "3 roles, 1 por utilizador".
3. **Confundir regra de negócio (`validateOwnAccount`) com RBAC** — a proibição de mudar o próprio role/estado é lógica de formulário (`UserForm`), não uma permissão RBAC; não se deve tentar resolver isto com uma `Rule` do RBAC.
4. **Esperar que a listagem atual filtre no servidor** — hoje não filtra; se for preciso provar isso ao professor, basta mostrar que não existe `SearchModel` em `backend/models/` nem `ActiveDataProvider` em `UserController::actionIndex()`.

## 6. FAQ

**P: O CRUD de utilizadores usa soft delete?**
R: Sim — `User::softDelete()` marca `deleted_at = time()` e todas as listagens/login filtram `deleted_at => null`.

**P: Porque é que `UserController::actionDelete` não chama `User::deleteAll` nem `$user->delete()`?**
R: Porque `delete()` do `ActiveRecord` faria um `DELETE` físico. O soft delete é um método próprio (`softDelete()`), chamado explicitamente — não se sobrescreveu `delete()` como no esboço genérico da aula 06, para deixar claro, à leitura do código, que se trata de uma operação deliberada e não do comportamento por omissão do Yii.

**P: A listagem de utilizadores usa `GridView`?**
R: Não — usa uma tabela HTML com `MockData`-like preenchimento direto do array de `User`, e filtro em JavaScript. O upgrade para `GridView` + `SearchModel` + `getRolesByUser` com `format => 'raw'` está descrito na secção 4 como proposta, não como implementação atual.

**P: Como é que um utilizador fica com o role certo logo no registo (front-office)?**
R: Fora do âmbito deste ficheiro — ver `SignupForm::signup()` (US10, já implementado) e `Docs/src/funcionalidades-web.md` §1. O `UserForm` do back-office é o caminho equivalente para quando é o **SysAdmin** a criar a conta.

**P: Onde fica a validação de que a palavra-passe tem 8+ caracteres com letras e números (RNF-08)?**
R: Em `ChangePasswordForm`/`UserForm` (regras `string, min => 8`); uma validação de composição (letras **e** números) ainda não está implementada em nenhum dos dois formulários — é uma lacuna a assinalar se o professor perguntar especificamente pelo RNF-08.
