# 05 — Autenticação e Registo

> ✅ Já implementado no repositório.
> Fontes de verdade: código real em `common/models/LoginForm.php`, `frontend/models/SignupForm.php`, `frontend/models/VerifyEmailForm.php`, `common/models/User.php`, `common/models/UserDetails.php`; testes em `frontend/tests/Functional/` e `frontend/tests/Unit/Models/`; teoria em `Docs/estudo/plataformas/05-autenticacao-acf-rbac.md`; regras de negócio em `Docs/src/base-de-dados.md` e `Docs/src/permissoes.md`.

## 1. Teoria: `IdentityInterface` e `Yii::$app->user`

`Docs/estudo/plataformas/05` secção 3: o estado do utilizador autenticado acede-se via `Yii::$app->user` (`->identity`, `->id`, `->isGuest`). O login é `Yii::$app->user->login($identity)`; o logout, `Yii::$app->user->logout()`. O modelo `User` implementa `yii\web\IdentityInterface`, com os 5 métodos: `findIdentity($id)`, `findIdentityByAccessToken()`, `getId()`, `getAuthKey()`, `validateAuthKey($key)` — ver ficheiro 03 deste guia para os detalhes de cada um.

## 2. `LoginForm.php` (`common/models/LoginForm.php`) — login por email ou username

Modelo de formulário (`yii\base\Model`, não ActiveRecord — não corresponde a nenhuma tabela, só valida e processa input).

**Propriedades**: `username`, `password`, `rememberMe` (bool, default `true`).

**`rules()`** (linhas 22-32): `username`+`password` obrigatórios; `rememberMe` booleano; `password → validatePassword` (validador inline).

**`validatePassword()`** (linhas 41-50):
```php
public function validatePassword(string $attribute, array|null $params): void
{
    if (!$this->hasErrors()) {
        $user = $this->getUser();
        if (!$user || !$user->validatePassword($this->password)) {
            $this->addError($attribute, 'Incorrect username or password.');
        }
    }
}
```

**`getUser()`** (linhas 71-78) delega em `User::findByLogin($this->username)` — **não** em `findByUsername()`. Isto é o que permite **login por email ou username**: `User::findByLogin()` (em `common/models/User.php`, linhas 180-188) faz:
```php
public static function findByLogin(string $login): User|null
{
    $user = static::find()
        ->where(['status' => self::STATUS_ACTIVE, 'deleted_at' => null])
        ->andWhere(['or', ['username' => $login], ['email' => $login]])
        ->one();

    return $user !== null && $user->canLogin() ? $user : null;
}
```
Repara em dois detalhes importantes: (1) o `WHERE` já filtra `status = ACTIVE` e `deleted_at IS NULL` ao nível da query; (2) **mesmo assim** chama `$user->canLogin()` no fim, que revalida `status === STATUS_ACTIVE && (details === null || details->isApproved())` — a dupla verificação existe porque `status = ACTIVE` sozinho não chega (uma empresa pode ter `status = ACTIVE` mas `account_status = PENDING` nalgum fluxo futuro; o método centraliza a regra para nunca depender só do `WHERE`).

**`login()`** (linhas 57-64):
```php
public function login(): bool
{
    if ($this->validate()) {
        return Yii::$app->user->login($this->getUser(), $this->rememberMe ? 3600 * 24 * 30 : 0);
    }
    return false;
}
```
Se `rememberMe` estiver marcado, a sessão dura 30 dias (cookie); caso contrário, dura só a sessão do browser (`0`).

## 3. `SignupForm.php` (`frontend/models/SignupForm.php`) — registo distinto voluntário vs empresa

**Propriedades e tipo de conta** (linhas 18-26): `ACCOUNT_VOLUNTEER = 'volunteer'`, `ACCOUNT_COMPANY = 'company'`; campos `username` (só voluntário), `companyName` (só empresa), `birthDate`, `email`, `password`, `accountType`.

**Validação condicional por tipo de conta** (linhas 31-94) — usa `'when' => fn(): bool => ...` + `'whenClient' => ...` para que o mesmo formulário valide campos diferentes consoante o rádio `accountType` escolhido, tanto no servidor como no browser (via `clientWhen()`, linhas 100-105, que gera JS a verificar o valor do campo marcado):
- `username`: obrigatório, único, 2-255 chars — só quando `!isCompany()`.
- `companyName`: obrigatório, máx. 100 — só quando `isCompany()`.
- `birthDate`: formato `Y-m-d`, não pode ser no futuro — validado só no servidor (`'whenClient' => 'function () { return false; }'`, linha 83, porque comparar com "hoje" no cliente seria redundante/arriscado de desincronizar com o fuso do servidor).
- `email`: obrigatório, formato válido, único, máx. 255 — sempre.
- `password`: obrigatório, comprimento mínimo de `Yii::$app->params['user.passwordMinLength']` (parametrizado, não *hardcoded*).

**`signup()`** (linhas 124-181) — o fluxo completo, passo a passo real:
```php
public function signup(MailerInterface $mailer, string $supportEmail, string $appName): bool|null
{
    if (!$this->validate()) { return null; }

    $user = new User();
    $user->username = $this->isCompany() ? $this->email : $this->username;  // empresa entra pelo email
    $user->email = $this->email;
    $user->setPassword($this->password);          // bcrypt via Yii::$app->security
    $user->generateAuthKey();                      // chave de cookie "remember me"
    $user->generateEmailVerificationToken();

    if (!$user->save()) { ...; return null; }

    $details = new UserDetails([
        'user_id' => $user->id,
        'name' => $this->isCompany() ? $this->companyName : $this->username,
        'account_type' => $this->isCompany() ? UserDetails::TYPE_COMPANY : UserDetails::TYPE_VOLUNTEER,
        'birth_date' => !$this->isCompany() && $this->birthDate !== '' ? $this->birthDate : null,
        'account_status' => UserDetails::STATUS_PENDING,   // ambos começam PENDING
        'email_verified' => false,
    ]);

    if (!$details->save()) { ...; $user->delete(); return null; }   // rollback manual se o perfil falhar

    $auth = Yii::$app->authManager;
    $role = $auth->getRole($this->isCompany() ? 'empresa' : 'voluntario');
    if ($role !== null) {
        $auth->assign($role, $user->id);            // atribuição do role RBAC AQUI
    }

    if (!Yii::$app->params['user.requireEmailVerification']) {
        $user->status = User::STATUS_ACTIVE;
        $user->save(false, ['status']);
        if (!$this->isCompany()) {
            $details->account_status = UserDetails::STATUS_APPROVED;
            $details->save(false, ['account_status']);
        }
        return true;
    }

    return $this->sendEmail($mailer, $user, $supportEmail, $appName);
}
```

**A diferença voluntário vs empresa está em dois pontos exatos:**
1. **Username**: a empresa usa sempre o próprio email como `username` (linha 133) — não escolhe um nome de utilizador.
2. **Estado final após verificar email**: o voluntário passa automaticamente a `APPROVED` depois de confirmar o email (ver `VerifyEmailForm` abaixo); a empresa fica sempre `PENDING` até um SysAdmin a aprovar manualmente no back-office — mesmo depois de confirmar o email.

A atribuição do role RBAC acontece **sempre no `signup()`**, logo a seguir a gravar `user` e `user_details`, chamando `$auth->assign($role, $user->id)` — é exatamente o padrão ensinado em `Docs/estudo/plataformas/05` secção 6.3 ("Evitar hardcode das atribuições nas migrations... No registo: atribuir o perfil base após o signup com sucesso").

## 4. `VerifyEmailForm.php` (`frontend/models/VerifyEmailForm.php`)

**Construtor** (linhas 23-36) recebe o `token` do URL (`?token=...`), procura o `User` com `User::findByVerificationToken($token)` e lança `InvalidArgumentException` se o token for vazio ou não corresponder a nenhum utilizador — isto é o que gera o erro HTTP 400 visto nos testes funcionais.

**`verifyEmail()`** (linhas 43-84) — dentro de uma **transação** (`Yii::$app->db->beginTransaction()`):
```php
if ($details !== null) {
    $details->email_verified = true;

    // A empresa só fica ativa depois da validação do SysAdmin.
    if (!$details->isCompany()) {
        $details->account_status = UserDetails::STATUS_APPROVED;
    }
    $details->save(false);
}

if ($details === null || !$details->isCompany()) {
    $user->status = User::STATUS_ACTIVE;
}
$user->save(false);
```

Este é exatamente o ponto onde a diferença **voluntário ACTIVE vs empresa PENDING** se concretiza: o voluntário, ao confirmar o email, fica `user.status = ACTIVE` **e** `user_details.account_status = APPROVED` — consegue entrar de imediato. A empresa confirma o email (`email_verified = true`), mas o `if (!$details->isCompany())` impede o `account_status` de passar a `APPROVED` e o `user.status` de passar a `ACTIVE` — fica bloqueada em `account_status = PENDING` até ação manual do SysAdmin (provavelmente via `userModerate`, ver ficheiro 04 deste guia). Isto está coberto pelo teste `VerifyEmailFormTest::testCompanyEmailVerificationKeepsAccountPending()`.

## 5. `auth_key` e hash de password — onde e como

Ambos vivem em `common/models/User.php`, delegados ao componente `security` do Yii2 (nunca implementação manual):
```php
public function setPassword(string $password): void
{
    $this->password_hash = Yii::$app->security->generatePasswordHash($password);   // bcrypt
}

public function generateAuthKey(): void
{
    $this->auth_key = Yii::$app->security->generateRandomString();
}

public function generateEmailVerificationToken(): void
{
    $this->verification_token = Yii::$app->security->generateRandomString() . '_' . time();
}
```
`generatePasswordHash()` usa bcrypt (RNF-03 do projeto, citado em `Docs/estudo/plataformas/08` linha 90: "Passwords com `Yii::$app->security->generatePasswordHash()` (bcrypt)"). O token de verificação de email junta um `_` + timestamp Unix, usado depois por `User::isPasswordResetTokenValid()` (lógica semelhante para o reset de password) para calcular expiração.

## 6. Testes existentes — o que cada um cobre

### `frontend/tests/Functional/SignupCest.php` (black-box, via formulário HTTP real)
- `signupWithEmptyFields` — submete o formulário vazio, espera erros `required` em `username`, `email`, `password`.
- `signupWithWrongEmail` — email inválido (`'ttttt'`) gera só o erro de formato de email, não bloqueia os outros campos válidos.
- `signupSuccessfully` — voluntário: regista com sucesso, confirma `User` persistido com `status = STATUS_INACTIVE` (ainda não verificou email), confirma que um email foi enviado (`seeEmailIsSent()`), confirma a mensagem de sucesso em português.
- `signupCompanySuccessfully` — empresa: regista com `accountType = company`, confirma `User.status = INACTIVE` e `UserDetails.account_status = PENDING`/`account_type = COMPANY`, confirma email enviado e a mensagem específica de empresa ("Conta de empresa criada... aguarda a validação do SysAdmin").

### `frontend/tests/Functional/VerifyEmailCest.php` (black-box)
- `checkEmptyToken` / `checkInvalidToken` / `checkNoToken` / `checkAlreadyActivatedToken` — todos esperam HTTP 400 com a mensagem de erro correspondente (token vazio, inválido, em falta, ou já usado).
- `checkSuccessVerification` — com um token válido de fixture, confirma a mensagem "Your email has been confirmed!", confirma que o `User` fica com `status = STATUS_ACTIVE`.

### `frontend/tests/Unit/Models/SignupFormTest.php` (white-box, do modelo diretamente)
- `testCorrectSignup` — regista voluntário, confirma `User` com `status = INACTIVE`, confirma o email enviado (destinatário, remetente, assunto, e que o corpo contém o `verification_token`).
- `testCompanySignupStaysPending` — regista empresa, confirma `username = email`, `account_type = COMPANY`, `account_status = PENDING`, `email_verified = false`.
- `testSignupSavesBirthDate` — confirma que `birth_date` é persistida corretamente no `UserDetails` do voluntário.
- `testBirthDateCannotBeInTheFuture` — valida que uma data de nascimento futura falha a validação (`getErrors('birthDate')` não vazio).
- `testSignupWithoutEmailVerification` — com `user.requireEmailVerification = false`, confirma que o voluntário fica logo `ACTIVE`/`APPROVED` e `canLogin() === true`.
- `testCompanyWithoutEmailVerificationWaitsForApproval` — mesmo com verificação de email desligada, a empresa fica `ACTIVE` mas `canLogin() === false` (porque falta a aprovação do SysAdmin — prova que `canLogin()` depende de `account_status`, não só de `user.status`).
- `testCompanySignupRequiresName`: `companyName` vazio bloqueia o signup com erro nesse campo.
- `testNotCorrectSignup`: username/email já existentes geram as mensagens exatas "This username has already been taken."/"This email address has already been taken.".

### `frontend/tests/Unit/Models/VerifyEmailFormTest.php` (white-box)
- `testVerifyWrongToken` — token vazio ou inexistente lança `InvalidArgumentException` (cobre o construtor).
- `testAlreadyActivatedToken` — token já usado também lança a exceção (confirma que `findByVerificationToken` só encontra utilizadores ainda `INACTIVE`, ver `common/models/User.php` linhas 215-223: a query filtra `status = STATUS_INACTIVE`).
- `testVerifyCorrectToken` — token válido ativa o `User` (`status = ACTIVE`), confirma a password continua válida depois da operação.
- `testCompanyEmailVerificationKeepsAccountPending` — monta manualmente um `User`+`UserDetails` de empresa `PENDING`, verifica o email, e confirma que `user.status` **fica `INACTIVE`** (não passa a `ACTIVE`) e `account_status` **continua `PENDING`** — é o teste que prova diretamente a regra "empresa fica pendente até aprovação do SysAdmin".

## 7. FAQ rápido (pair programming)

**P: Em que momento exato é atribuído o role RBAC a um novo utilizador?**
R: Dentro de `SignupForm::signup()`, imediatamente depois de gravar `user` e `user_details`, com `$auth->assign($auth->getRole(...), $user->id)` — antes de decidir se o utilizador fica ativo ou precisa de confirmar email.

**P: Um voluntário consegue entrar logo a seguir ao registo, sem confirmar email?**
R: Só se `Yii::$app->params['user.requireEmailVerification']` estiver `false` (modo de teste/dev). Em produção, fica `status = INACTIVE` até clicar no link de verificação — aí passa a `ACTIVE` e `account_status = APPROVED` automaticamente.

**P: Uma empresa que confirma o email consegue entrar?**
R: Não. `VerifyEmailForm::verifyEmail()` marca `email_verified = true`, mas o `if (!$details->isCompany())` impede qualquer transição automática de `account_status`/`user.status` para uma empresa — fica presa em `PENDING` até ação manual do SysAdmin no back-office.

**P: Porque é que `User::findByLogin()` já filtra `status = ACTIVE` no `WHERE` e ainda chama `canLogin()` a seguir?**
R: Porque `status = ACTIVE` sozinho não garante que a conta pode entrar — falta verificar `account_status` em `user_details`. `canLogin()` centraliza essa regra completa num único método, para não ter de repetir a lógica em cada sítio que precisa de validar login.

**P: Porque é que a empresa usa o email como `username` em vez de escolher um?**
R: Decisão de UX/negócio: a empresa não precisa de um nome de utilizador distinto — já tem `name` (o nome da empresa) em `user_details` e entra sempre pelo email, que é único e exigido de qualquer forma.
