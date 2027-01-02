# VolLink — Diário de pair programming (Web)

Registo de tudo o que o assistente de IA (Claude) explica durante o desenvolvimento, para servir de relatório.
As entradas são acrescentadas no fim, com data e hora. As entradas antigas não se reescrevem: uma correção é uma entrada nova.

## Regras combinadas

1. **O aluno escreve o código e corre os comandos.** O assistente explica passo a passo e não altera o projeto. O único ficheiro que o assistente escreve é este diário.
2. **Só a parte Web** (PLSI). Android e API ficam de fora.
3. **Matéria:** apenas o que está em `Docs/estudo/plataformas/`. Se algo precisar de mais, o assistente avisa antes e o aluno decide.
4. **Ecrãs:** seguir `Docs/Mockups/`.
5. **Especificação:** `ULO-TeSP-PSI-PSI-2627-Template_especificacao_SI(1).docx` (estrutura do relatório) e `ULO-TeSP-PSI-PSI-2627-VolLink_final.docx` (requisitos).

---

## Entrada 1 — 2026-12-26 22:13 — Ponto de partida

### O que foi lido

- Os 10 guias de `Docs/estudo/plataformas/`.
- Os 24 mockups Web (5 de back-office e 19 de front-office).
- O template e o relatório final em Word (a especificação não foi lida linha a linha: vai-se consultando em cada funcionalidade).

### Decisões que saem dos guias

| Tema | Decisão | Fonte |
|---|---|---|
| Template Yii2 | **Advanced** (`frontend/`, `backend/`, `common/`, `console/`) | guias 04 (§1) e 05 (Ficha 5) |
| Pasta `web/` atual | É o template **Basic**, quase de origem. Será posta de lado no passo de criação do projeto | — |
| Front-office | HTML e CSS, a seguir os mockups | guia 00 (§2.1) |
| Back-office | AdminLTE 3 | guia 00 (§2.1) |
| Base de dados | MariaDB, tabelas criadas por **migrations** | guias 03 e 08 |
| IDE | PHPStorm (obrigatório na UC) | guia 01 (§5.2) |
| Código antigo em `archive/` | Não se copia | pedido de pair programming |

### Ordem de trabalho proposta

Primeiro o que o enunciado pede na Fase 1, depois a Fase 2.

1. Ambiente (PHP, Composer, MariaDB)
2. Base de dados e utilizador no MariaDB
3. Criar o projeto Yii2 Advanced
4. Migrations
5. RBAC
6. Registo e login
7. Gestão de utilizadores no back-office, com soft delete
8. Templates: front-office e back-office
9. Eventos e turnos
10. Candidaturas
11. Presenças e horas
12. Notificações
13. Resto do back-office (empresas, eventos, estatísticas)
14. Testes (3 unitários e 1 funcional, no mínimo)
15. Entrega (zip, SQL e README com credenciais)

### Onde os mockups pedem mais do que os guias ensinam

A decidir quando lá chegarmos. A proposta é sempre a opção mais simples.

| Mockup | O que mostra | Opção simples |
|---|---|---|
| Back-office: utilizadores, empresas, eventos | Painel lateral com o detalhe | Página `view` com `DetailView` (guia 06) |
| Gerir candidaturas | Janela "Aprovar ou rejeitar" | Página própria com os dois botões |
| Criar evento | Assistente em 3 passos | Criar o evento e depois os turnos (master-detail, guia 04) |
| Registo | Caixa "Aceito os termos" | Não apareceu na pesquisa ao relatório Word: confirmar se é para fazer |

Nota: o guia 09 (testes) avisa que não há material de aulas sobre Codeception; é um complemento.

---

## Entrada 2 — 2026-12-26 22:13 — Passo 1: preparar o ambiente

**Objetivo:** ter PHP, Composer e MariaDB instalados. Ainda não se escreve código.
**Matéria:** guia 01, §4 (pré-requisitos), §5.1 (stack web) e §5.3 (Composer).
**Situação de partida:** `php`, `composer` e `mariadb` não estão instalados (CachyOS).

### 1.1 Instalar os programas

```bash
sudo pacman -Syu --needed php php-gd composer mariadb
```

| Parte | O que faz |
|---|---|
| `sudo` | corre como administrador (pede a tua palavra-passe) |
| `pacman -Syu` | atualiza a lista de pacotes **e o sistema todo**, e instala. No Arch/CachyOS não se devem fazer atualizações parciais |
| `--needed` | não reinstala o que já está atualizado |
| `php` | a linguagem (versão 8.5 nos repositórios; o projeto pede 8.2 ou superior) |
| `php-gd` | extensão de imagem, usada pelo captcha do formulário de contacto do Yii2 |
| `composer` | gestor de dependências do PHP: é ele que vai descarregar o Yii2 |
| `mariadb` | o servidor de base de dados (compatível com MySQL) |

### 1.2 Ligar as extensões do PHP

No Arch as extensões vêm desligadas em `/etc/php/php.ini`, com um `;` no início da linha (`;` é comentário).

```bash
sudo sed -i -E 's/^;(extension=(gd|iconv|intl|pdo_mysql))$/\1/' /etc/php/php.ini
```

| Parte | O que faz |
|---|---|
| `sed -i` | edita o próprio ficheiro |
| `-E` | usa expressões regulares "estendidas" |
| `^;(...)$` | apanha só as linhas que são exatamente `;extension=...` |
| `\1` | volta a escrever a linha sem o `;` |

| Extensão | Para que serve |
|---|---|
| `pdo_mysql` | o PHP falar com o MariaDB (guia 02, §5: a ligação é feita com PDO) |
| `intl` | formatar datas e textos por idioma |
| `gd` | gerar imagens (captcha) |
| `iconv` | converter codificações de texto |

### 1.3 Confirmar

```bash
php -v
```

```bash
composer --version
```

```bash
mariadb --version
```

```bash
php -m | grep -E '^(ctype|gd|iconv|intl|mbstring|PDO|pdo_mysql)$'
```

**Resultado esperado:** os três primeiros mostram uma versão; o último mostra **7 linhas**, uma por extensão. Se faltar alguma, anota qual.

### Feito quando

Os quatro comandos correm sem erros e aparecem as 7 extensões. O servidor MariaDB só se arranca no passo 2.

**Estado:** por executar.

---

## Entrada 3 — 2026-12-26 22:16 — Passo 1 corrigido: usar o CleanServe

**Substitui o passo 1 da Entrada 2.** Não é preciso instalar PHP, Composer nem MariaDB com o `pacman`.

### Porquê

O aluno tem uma ferramenta própria, o [CleanServe](https://github.com/LyeZinho/cleanserve), já instalada (0.5.1): traz o PHP, o Composer, um servidor com hot reload e um stack Docker com MySQL.

### O que se encontrou

O CleanServe tem **dois PHP diferentes**:

| Quem usa | Binário | Extensões |
|---|---|---|
| `cleanserve php` (linha de comandos) | `~/.cleanserve/php/php-8.4.19/…` | faltam `ctype`, `session`, `filter`, `tokenizer`, `dom`, `Phar`, `gd`, `iconv` |
| `cleanserve up` (servidor) | `~/.cleanserve/bin/php-8.4/php` (8.4.23) | tem todas |

O Yii2 precisa de várias das que faltam, e as migrações correm pela linha de comandos. **Contorno:** usar na linha de comandos o mesmo binário do servidor, através de dois atalhos.

### 1.1 Criar os atalhos

```bash
alias vphp="$HOME/.cleanserve/bin/php-8.4/php"
```

```bash
alias vcomposer="$HOME/.cleanserve/bin/php-8.4/php $HOME/.cleanserve/tools/composer/2.8/composer.phar"
```

`alias` dá um nome curto a um comando. Os atalhos duram até fechares o terminal. No fish, para ficarem guardados:

```bash
funcsave vphp vcomposer
```

Daqui em diante, `vphp` é o `php` dos guias e `vcomposer` é o `composer`.

### 1.2 Confirmar o PHP e o Composer

```bash
vphp -v
```

```bash
vphp -r 'foreach (["ctype","session","filter","tokenizer","dom","Phar","gd","iconv","intl","pdo_mysql","mbstring"] as $e) echo $e, ": ", extension_loaded($e) ? "ok" : "FALTA", PHP_EOL;'
```

```bash
vcomposer --version
```

`-r` corre o código PHP escrito na própria linha. Esperado: versão 8.4.23, onze linhas com `ok` e a versão do Composer.

### 1.3 Confirmar a base de dados

Já há um MySQL 8 a correr em Docker, criado antes pelo CleanServe, em `127.0.0.1:3306`. Serve em vez do MariaDB (guia 01, §4).

```bash
docker ps --filter name=cleanserve-vollink-web-mysql-1 --format '{{.Names}} {{.Status}} {{.Ports}}'
```

```bash
docker exec -it cleanserve-vollink-web-mysql-1 mysql -uroot -p -e "SELECT VERSION();"
```

`docker exec -it` corre um comando dentro do contentor; `-p` pede a palavra-passe. É a `MYSQL_ROOT_PASSWORD` do ficheiro `VolLink_Web/.cleanserve/stack/docker-compose.yml`.

O contentor pode ter dados da versão antiga. No passo 2 vê-se o que lá está antes de criar a base de dados; não se apaga nada.

### Nota para a entrega

Os docentes não têm o CleanServe. O projeto tem de funcionar com PHP normal (`php yii serve` ou Apache), e o README da entrega deve explicar isso.

### Feito quando

Os comandos de 1.2 e 1.3 correm sem erros e com o resultado esperado.

**Estado:** por executar.

---

## Entrada 4 — 2026-12-26 22:27 — Correção do CleanServe (ferramenta, não o projeto)

Uma sessão separada do assistente corrigiu a falha dos dois PHP no CleanServe. **Aqui houve código escrito pela IA, na ferramenta CleanServe e não no VolLink.**

- **Onde:** `~/repo/cleanserve-php-fix`, ramo `fix/single-php-runtime`, sem commit nem push.
- **Causa:** cada comando escolhia o PHP à sua maneira.
- **Testes:** essa sessão indica 218 testes a passar. Não foram repetidos aqui.
- **Instalado:** ainda não.

Para instalar (compila o código, precisa do Rust/`cargo`, e copia o binário para `~/.local/bin`):

```bash
sh /home/pedro/repo/cleanserve-php-fix/scripts/install-local.sh
```

Instalar é **opcional** para o passo 1: os atalhos `vphp` e `vcomposer` continuam a funcionar. Depois de instalar, também se pode usar `cleanserve php` e `cleanserve composer`.

**Passo 1:** continua por executar.

---

## Entrada 5 — 2026-12-27 12:18

### "Abri e nada": a porta 8080 é do Steam

**O que se viu:** o CleanServe dizia `running`, mas com 0 pedidos, e o browser mostrava "Inspectable WebContents".

**Causa (verificada com `ss -ltnp`):** há dois programas na porta 8080, em endereços diferentes:

| Endereço | Programa |
|---|---|
| `127.0.0.1:8080` (IPv4) | CleanServe |
| `[::1]:8080` (IPv6) | Steam (`steamwebhelper`) |

O nome `localhost` corresponde aos dois endereços e o browser tentou primeiro o IPv6. Por isso falou com o Steam.

**Solução:** abrir <http://127.0.0.1:8080/>, ou arrancar noutra porta. No projeto novo usamos a **8000**:

```bash
cleanserve up --port 8000
```

**Segundo ponto:** em `127.0.0.1:8080` o servidor responde, mas com o erro `vendor/autoload.php: No such file or directory`. É normal: a pasta `web/` é o template Basic, nunca teve as dependências instaladas e não a vamos usar. **Não é preciso corrigir nada nela.**

Parar o servidor (dentro de `web/`):

```bash
cleanserve down
```

**CleanServe corrigido:** a outra sessão instalou a versão corrigida em `~/.local/bin/cleanserve` (indica que `php`, `composer` e `doctor` usam o PHP 8.4.23). A correção continua sem commit: não apagar `~/repo/cleanserve-php-fix`, e não correr `cleanserve update`, que reporia a falha.

**Falta:** confirmar o resto do Passo 1 (os dois comandos `docker`, para ver o MySQL).

---

## Entrada 6 — 2026-12-27 12:23

### Passo 1: erro na parte do MySQL (correção minha)

**O que foi dito pelo aluno:** "Deu erro". A mensagem de erro não foi vista.

**Erro meu nas entradas anteriores:** indiquei a password no ficheiro `VolLink_Web/.cleanserve/stack/docker-compose.yml`. Essa pasta **já não existe**. O contentor MySQL foi criado a partir dela e continua a correr (verificado com `docker ps` e `docker inspect`; os registos mostram `ready for connections`, versão 8.0.46).

**Correção:** a password está guardada numa variável dentro do próprio contentor, por isso não é preciso escrevê-la:

```bash
docker exec cleanserve-vollink-web-mysql-1 sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "SELECT VERSION(); SHOW DATABASES;"'
```

- `docker exec` corre um comando dentro do contentor.
- `MYSQL_PWD` passa a password ao `mysql` sem a mostrar.
- `SHOW DATABASES` lista as bases de dados existentes. Precisamos disso no Passo 2, para não apagar nada da aplicação antiga.

**Resultado esperado:** a versão 8.0.46 e uma lista de bases de dados.

---

## Entrada 7 — 2026-12-27 12:24

### Passo 2 — Criar o projeto Yii2 Advanced (para o site abrir)

Os comandos do MySQL funcionaram. O projeto não abria porque ainda não existe projeto para abrir: `web/` é o template Basic, sem `vendor/`, e a porta 8080 é do Steam. A base de dados passa a ser o passo seguinte (a página inicial não precisa dela). Referência: guia 05, "seguir os passos 1–3" da instalação do Advanced.

**2.1 Parar o servidor antigo**

```bash
cd ~/repo/VolLink/web
```
```bash
cleanserve down
```

**2.2 Pôr o Basic de lado** (`git mv` muda a pasta de sítio e o Git guarda o histórico)

```bash
cd ~/repo/VolLink
```
```bash
git mv web archive/web-basic
```

**2.3 Criar o projeto** (`create-project` copia o modelo e instala as dependências em `vendor/`; o último `web` é o nome da pasta)

```bash
vcomposer create-project --prefer-dist yiisoft/yii2-app-advanced web
```

Se pedir um "token" do GitHub, parar e mostrar a mensagem.

**2.4 Inicializar** (cria os ficheiros `*-local.php` e os `index.php`)

```bash
cd ~/repo/VolLink/web
```
```bash
vphp init
```

Responder `0` (Development) e depois `yes`.

**2.5 Configurar o CleanServe**: criar o ficheiro `web/cleanserve.json` no PHPStorm:

```json
{
  "name": "vollink",
  "engine": { "php": "8.4" },
  "server": {
    "root": "frontend/web/",
    "port": 8000,
    "hot_reload": true
  }
}
```

`root` é a pasta que o servidor publica: no Advanced, o front-office está em `frontend/web/`. O back-office (`backend/web/`) fica para mais tarde.

**2.6 Arrancar** (dentro de `web/`)

```bash
cleanserve up --port 8000 --http-only
```

Abrir <http://localhost:8000>. **Esperado:** a página de boas-vindas do Yii ("Congratulations!").

**Testado pelo assistente:** numa pasta temporária, um `cleanserve.json` com `root` `frontend/web/` serviu a página, e `cleanserve composer` passou os argumentos ao Composer. O `create-project` e o `init` não foram testados.

---

## Entrada 8 — 2026-12-27 12:28

### CleanServe: correção da porta ocupada (ferramenta, não o VolLink)

Outra sessão corrigiu a deteção de porta ocupada em `~/repo/cleanserve-port-fix` (ramo `fix/localhost-port-in-use`). Segundo essa sessão, os testes passam; não os repeti. Não há commit, push nem instalação, por isso o `cs` instalado ainda tem o problema. Não afeta o Passo 2, que usa a porta 8000.

---

## Entrada 9 — 2026-12-27 12:33

### "`vphp` e `vcomposer` não existem" (correção do Passo 2)

**Causa:** os atalhos da entrada 3 não estão guardados (não há funções em `~/.config/fish/functions`). Já não são precisos: o CleanServe corrigido corre o PHP completo com `cleanserve php` e `cleanserve composer`.

**Já feito (verificado):** 2.2 (`git mv`) e 2.3 (projeto Advanced criado, com `vendor/`).

**Falta:**

```bash
cd ~/repo/VolLink/web
```
```bash
cleanserve php init
```

Responder `0` (Development) e `yes`.

No PHPStorm, substituir o conteúdo de `web/cleanserve.json` (o ficheiro gerado publica a pasta errada, na porta 8080):

```json
{
  "name": "vollink",
  "engine": { "php": "8.4" },
  "server": {
    "root": "frontend/web/",
    "port": 8000,
    "hot_reload": true,
    "tls": false
  }
}
```

```bash
cleanserve up --port 8000 --http-only
```

Abrir <http://localhost:8000>. **Esperado:** página "Build with Yii Framework" (corrige a entrada 7, que dizia "Congratulations!").

**Testado pelo assistente:** `init`, este `cleanserve.json` e o arranque, numa cópia temporária do projeto: resposta HTTP 200.

---

## Entrada 10 — 2026-12-27 12:35

### "Isso não atrapalha o web e o back?"

**Resposta:** o código não é afetado. O `cleanserve.json` só diz ao servidor que pasta publicar. Mas a configuração da entrada 9 só abria o front-office. O Advanced tem duas entradas (`frontend/web` e `backend/web`), por isso usam-se **dois servidores, um ficheiro em cada pasta** (substitui a entrada 9).

`web/frontend/cleanserve.json`:

```json
{
  "name": "vollink-frontend",
  "engine": { "php": "8.4" },
  "server": { "root": "web/", "port": 8000, "hot_reload": true, "tls": false }
}
```

`web/backend/cleanserve.json`:

```json
{
  "name": "vollink-backend",
  "engine": { "php": "8.4" },
  "server": { "root": "web/", "port": 8010, "hot_reload": true, "tls": false }
}
```

Apagar o ficheiro gerado na raiz, que publica a pasta errada:

```bash
rm ~/repo/VolLink/web/cleanserve.json
```

Terminal 1 (front, <http://localhost:8000>):

```bash
cd ~/repo/VolLink/web/frontend
```
```bash
cleanserve up --port 8000 --http-only
```

Terminal 2 (back, <http://localhost:8010>):

```bash
cd ~/repo/VolLink/web/backend
```
```bash
cleanserve up --port 8010 --http-only
```

A porta do back é 8010 e não 8001 porque cada servidor usa também a porta seguinte (hot reload). No back aparece "Sign in to your account"; o login ainda não funciona porque falta a base de dados (próximo passo). Se uma alteração em `common/` não recarregar o browser sozinha, atualizar à mão (não testado).

**Testado pelo assistente:** os dois servidores ao mesmo tempo, numa cópia temporária (portas 8777 e 8787): front e back responderam HTTP 200 com CSS.

---

## Entrada 11 — 2026-12-29 22:14

### Ponto da situação

**Verificado:** existem `web/frontend/cleanserve.json`, `web/backend/cleanserve.json`, os dois `index.php` e `common/config/main-local.php`; o ficheiro da raiz foi apagado; o MySQL está a correr em `127.0.0.1:3306`; os servidores web estão parados.

**Por confirmar:** se o front (8000) e o back (8010) abrem no browser.

Terminal 1:

```bash
cd ~/repo/VolLink/web/frontend
```
```bash
cleanserve up --port 8000 --http-only
```

Terminal 2:

```bash
cd ~/repo/VolLink/web/backend
```
```bash
cleanserve up --port 8010 --http-only
```

**A seguir:** Passo 3, base de dados. Nada foi ainda commitado.

---

## Entrada 12 — 2026-12-29 22:47

### Guia completo do front-office (os 19 mockups)

**Pedido:** fazer o front-office inteiro como está nos mockups, passo a passo, o mais simples possível.

#### O que este guia faz e o que não faz

- **Faz:** os 19 ecrãs, com o menu de cada perfil, filtros, separadores, tabelas, janela de decisão e validação dos formulários.
- **Não faz:** gravar nem ler dados. Os ecrãs usam **dados de exemplo** iguais aos dos mockups. Login, registo e botões de ação precisam da base de dados, que é o guia seguinte.
- **Para ver os três perfis** sem login há uma linha no rodapé: "Ver como: visitante · voluntário · empresa". É temporária.

#### Regras seguidas

- Yii2 Advanced, só dentro de `web/frontend/` (mais duas linhas em `web/common/config/main.php`).
- `ListView` e `GridView` com Data Provider (guia 06). Aqui é `ArrayDataProvider`; quando houver base de dados passa a `ActiveDataProvider` e as vistas quase não mudam.
- `ActiveForm` e modelos com `rules()` (guia 03). `Html::encode()` no texto que vem de fora (guia 06, contra XSS).
- Front em HTML/CSS com o Bootstrap que o template já traz (RNF-15). O **AdminLTE fica só para o back-office**.
- Nomes no código em inglês, texto no ecrã em português (guia 08).
- A única coisa de fora são os ícones (Bootstrap Icons) e a letra (Inter), por CDN.
- **Mudança em relação à entrada 1:** "Aprovar ou rejeitar" é uma janela (modal do Bootstrap), como no mockup.
- **Sem mockup** (feitos no mínimo): separador Turnos, passos 2 e 3 de criar evento, "Editar perfil" do voluntário.

#### Onde fica cada mockup

| Mockup | Endereço (depois de `http://localhost:8000/index.php?r=`) | Passo |
|---|---|---|
| Feed Home | `site/index` (visitante) | 2 |
| Feed Autenticado | `site/index` (voluntário) | 2 |
| Detalhe do evento | `event/view&id=1` | 3 |
| Login | `site/login` | 4 |
| Registo | `site/signup` | 4 |
| Recuperar palavra-passe | `site/request-password-reset` | 4 |
| Verificar email | `site/check-email` | 4 |
| As minhas candidaturas | `application/index` | 5 |
| Notificações | `notification/index` | 6 |
| Perfil e histórico | `profile/index` | 7 |
| Dashboard - Empresa | `company/dashboard` | 8 |
| Os meus eventos - Empresa | `event/mine` | 9 |
| Criar evento - Empresa | `event/create` | 10 |
| Gerir evento: Resumo | `event/manage&id=1` | 11 |
| Gerir evento: Candidaturas | `event/manage&id=1&tab=candidaturas` | 11 |
| Gerir evento: Presenças | `event/manage&id=1&tab=presencas` | 11 |
| Gerir evento: Relatório | `event/manage&id=1&tab=relatorio` | 11 |
| Perfil público da empresa | `company/view` | 12 |
| Editar perfil público | `company/update` | 12 |

#### Como trabalhar

1. Deixar o servidor do front ligado (`cd ~/repo/VolLink/web/frontend` e `cleanserve up --port 8000 --http-only`).
2. No PHPStorm, criar cada ficheiro no caminho indicado (botão direito na pasta, **New > File**). Os caminhos são a partir de `web/`. Se a pasta não existir, criar primeiro.
3. Quando o passo diz "substituir", apagar o conteúdo antigo e escrever o novo.
4. No fim de cada passo, fazer a verificação. Se der erro, parar e mostrar a mensagem.

---

#### Passo 0: guardar o que já existe

Antes de mexer, fazemos um commit num ramo novo. Se algo correr mal, volta-se atrás. As passwords e o `vendor/` estão no `.gitignore` (verificado).

```bash
cd ~/repo/VolLink
```
```bash
git switch -c feat/frontoffice
```
```bash
git add web archive Docs/diario-pair-programming.md
```
```bash
git commit -m "chore: move basic template to archive and add yii2 advanced"
```

---

#### Passo 1: a base (nome, estilos, menu e rodapé)

Um **layout** é a moldura de todas as páginas; cada **view** é o que vai lá dentro (`$content`).

**1.1** Em `common/config/main.php`, acrescentar duas linhas logo a seguir a `return [`. A primeira dá o nome à aplicação; a segunda põe as mensagens de erro do Yii em português (RNF-02).

```php
    'name' => 'VolLink',
    'language' => 'pt-PT',
```

**1.2** Substituir `frontend/assets/AppAsset.php`. Um **Asset Bundle** diz que CSS e JavaScript a página carrega. Sai o tema escuro do template (os mockups são claros) e entra o JavaScript do Bootstrap (menu em telemóvel e janela modal).

```php
<?php

namespace frontend\assets;

use yii\bootstrap5\BootstrapAsset;
use yii\bootstrap5\BootstrapPluginAsset;
use yii\web\AssetBundle;
use yii\web\YiiAsset;

class AppAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap',
        'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css',
        'css/site.css',
    ];
    public $depends = [
        YiiAsset::class,
        BootstrapAsset::class,
        BootstrapPluginAsset::class,
    ];
}
```

**1.3** Substituir `frontend/web/css/site.css`. As cores estão em variáveis no topo; o resto são as classes `vl-...` usadas nas views.

```css
:root {
    --vl-teal: #0f766e;
    --vl-teal-dark: #115e59;
    --vl-teal-light: #ccfbf1;
    --vl-bg: #f8fafc;
    --vl-border: #e2e8f0;
}

body {
    font-family: Inter, system-ui, sans-serif;
    background: var(--vl-bg);
    color: #0f172a;
}

a { color: var(--vl-teal); text-decoration: none; }
h1 { font-weight: 700; font-size: 1.75rem; }
h2 { font-weight: 600; font-size: 1.25rem; }

/* Botões */
.btn { font-weight: 600; }
.btn-primary {
    --bs-btn-bg: var(--vl-teal);
    --bs-btn-border-color: var(--vl-teal);
    --bs-btn-hover-bg: var(--vl-teal-dark);
    --bs-btn-hover-border-color: var(--vl-teal-dark);
    --bs-btn-active-bg: var(--vl-teal-dark);
    --bs-btn-active-border-color: var(--vl-teal-dark);
    --bs-btn-disabled-bg: var(--vl-teal);
    --bs-btn-disabled-border-color: var(--vl-teal);
}
.btn-light {
    --bs-btn-bg: #fff;
    --bs-btn-border-color: var(--vl-border);
}

/* Menu */
.vl-nav { background: #fff; border-bottom: 1px solid var(--vl-border); }
.vl-brand { color: var(--vl-teal); font-weight: 700; font-size: 1.4rem; }
.vl-nav .nav-link.active { color: var(--vl-teal); }
.vl-avatar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 2.25rem;
    height: 2.25rem;
    flex-shrink: 0;
    border-radius: 50%;
    background: var(--vl-teal-light);
    color: var(--vl-teal);
    font-weight: 700;
    font-size: .8rem;
}
.vl-avatar-lg { width: 4.5rem; height: 4.5rem; font-size: 1.25rem; }

/* Faixa verde clara (feed e perfil público) */
.vl-hero { background: var(--vl-teal-light); }

/* Cartões */
.vl-card {
    background: #fff;
    border: 1px solid var(--vl-border);
    border-radius: .75rem;
}
.vl-card-head { padding: 1rem 1.25rem; font-weight: 500; }
.vl-ambiente { background: #dcfce7; color: #166534; }
.vl-social   { background: #ffedd5; color: #9a3412; }
.vl-educacao { background: #dbeafe; color: #1e40af; }

/* Etiquetas de estado */
.vl-badge {
    display: inline-block;
    padding: .2rem .7rem;
    border-radius: 2rem;
    font-size: .75rem;
    font-weight: 600;
}
.vl-badge::before { content: '● '; }
.vl-green { background: #dcfce7; color: #15803d; }
.vl-amber { background: #fef3c7; color: #b45309; }
.vl-red   { background: #fee2e2; color: #b91c1c; }
.vl-gray  { background: #f1f5f9; color: #475569; }

/* Separadores (tabs) */
.vl-tabs { border-bottom: 1px solid var(--vl-border); gap: .5rem; }
.vl-tabs .nav-link { color: #64748b; border-bottom: 2px solid transparent; }
.vl-tabs .nav-link.active { color: var(--vl-teal); border-color: var(--vl-teal); font-weight: 600; }

/* Tabelas */
.vl-table th {
    background: var(--vl-bg);
    color: #64748b;
    font-size: .8rem;
    font-weight: 600;
    padding: .75rem 1rem;
}
.vl-table td { padding: .9rem 1rem; vertical-align: middle; }

/* Ícone quadrado */
.vl-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 2.5rem;
    height: 2.5rem;
    flex-shrink: 0;
    border-radius: .5rem;
    background: var(--vl-teal-light);
    color: var(--vl-teal);
}

/* Login e registo: ecrã dividido */
.vl-split { min-height: 100vh; }
.vl-split-brand { background: var(--vl-teal); color: #fff; }
.vl-form-card { width: 100%; max-width: 26rem; }

/* Escolha do tipo de conta */
.vl-type { border: 1px solid var(--vl-border); border-radius: .75rem; text-align: left; }
.btn-check:checked + .vl-type { border-color: var(--vl-teal); background: #f0fdfa; }
```

**1.4** Criar `frontend/helpers/Ui.php` (pasta nova `helpers`). São os bocados de HTML que se repetem: etiqueta de estado, avatar com iniciais e cartão de número. Assim escrevem-se uma vez só.

```php
<?php

namespace frontend\helpers;

use yii\helpers\Html;

class Ui
{
    /** Etiqueta colorida de um estado. */
    public static function badge($status)
    {
        $colors = [
            'Aprovada' => 'green', 'Publicado' => 'green', 'Concluído' => 'green',
            'Pendente' => 'amber',
            'Rejeitada' => 'red', 'Cancelado' => 'red',
        ];
        return Html::tag('span', Html::encode($status), ['class' => 'vl-badge vl-' . ($colors[$status] ?? 'gray')]);
    }

    /** "Ana Silva" -> "AS" */
    public static function initials($name)
    {
        $words = explode(' ', $name);
        return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr(end($words), 0, 1));
    }

    public static function avatar($name, $class = '')
    {
        return Html::tag('span', Html::encode(self::initials($name)), ['class' => 'vl-avatar ' . $class]);
    }

    /** Cartão com número, usado no dashboard, resumo e relatório. */
    public static function stat($label, $value, $icon)
    {
        return '<div class="col"><div class="vl-card p-3 h-100 d-flex justify-content-between align-items-start">'
            . '<div><div class="small text-secondary">' . Html::encode($label) . '</div>'
            . '<div class="fs-3 fw-bold">' . Html::encode($value) . '</div></div>'
            . '<span class="vl-icon"><i class="bi bi-' . $icon . '"></i></span></div></div>';
    }
}
```

**1.5** Substituir `frontend/views/layouts/main.php`. Se uma view definir `fullWidth`, ocupa a largura toda (faixa verde); senão fica centrada num `container`.

```php
<?php

/** @var yii\web\View $this */
/** @var string $content */

use common\widgets\Alert;
use yii\helpers\Html;

$this->render('_head');
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100">
<head>
    <?php $this->head() ?>
    <title><?= Html::encode($this->title) ?> - VolLink</title>
</head>
<body class="d-flex flex-column h-100">
<?php $this->beginBody() ?>

<?= $this->render('_header') ?>

<main class="flex-grow-1">
    <?php if (!empty($this->params['fullWidth'])): ?>
        <?= $content ?>
    <?php else: ?>
        <div class="container py-5">
            <?= Alert::widget() ?>
            <?= $content ?>
        </div>
    <?php endif ?>
</main>

<?= $this->render('_footer') ?>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
```

**1.6** Criar `frontend/views/layouts/auth.php`: layout sem menu nem rodapé, para login, registo e recuperação.

```php
<?php

/** @var yii\web\View $this */
/** @var string $content */

use yii\helpers\Html;

$this->render('_head');
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <?php $this->head() ?>
    <title><?= Html::encode($this->title) ?> - VolLink</title>
</head>
<body>
<?php $this->beginBody() ?>
<?= $content ?>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
```

**1.7** Substituir `frontend/views/layouts/_header.php`. O menu muda conforme o papel, como nos mockups. O papel vem da sessão só enquanto não há login; depois passa a vir do RBAC com `can()` (guia 05).

```php
<?php

/** @var yii\web\View $this */

use frontend\helpers\Ui;
use yii\helpers\Html;
use yii\helpers\Url;

// TEMPORÁRIO: sem login a funcionar, o "papel" vem da sessão (links no rodapé).
$role = Yii::$app->session->get('role', 'guest');

$link = function ($label, $route, $badge = null) {
    $active = Yii::$app->controller->route === $route[0] ? ' active' : '';
    $html = Html::encode($label);
    if ($badge) {
        $html .= ' <span class="badge rounded-pill text-bg-danger align-top">' . $badge . '</span>';
    }
    return '<li class="nav-item">' . Html::a($html, $route, ['class' => 'nav-link' . $active]) . '</li>';
};
?>
<header class="vl-nav">
    <nav class="navbar navbar-expand-lg container py-3">
        <a class="vl-brand" href="<?= Url::home() ?>">VolLink</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
                <?php if ($role === 'guest'): ?>
                    <?= $link('Eventos', ['site/index']) ?>
                    <?= $link('Entrar', ['site/login']) ?>
                    <li class="nav-item"><?= Html::a('Criar conta', ['site/signup'], ['class' => 'btn btn-primary']) ?></li>
                <?php elseif ($role === 'volunteer'): ?>
                    <?= $link('Eventos', ['site/index']) ?>
                    <?= $link('As minhas candidaturas', ['application/index']) ?>
                    <?= $link('Notificações', ['notification/index'], 3) ?>
                    <li class="nav-item"><?= Ui::avatar('Ana Silva') ?></li>
                    <?= $link('Perfil', ['profile/index']) ?>
                    <?= $link('Histórico', ['profile/index', '#' => 'historico']) ?>
                    <?= $link('Sair', ['site/view-as', 'role' => 'guest']) ?>
                <?php else: ?>
                    <?= $link('Dashboard', ['company/dashboard']) ?>
                    <?= $link('Os meus eventos', ['event/mine']) ?>
                    <?= $link('Perfil público', ['company/view']) ?>
                    <?= $link('Notificações', ['notification/index'], 2) ?>
                    <li class="nav-item"><?= Ui::avatar('Associação Horizonte') ?></li>
                    <?= $link('Sair', ['site/view-as', 'role' => 'guest']) ?>
                    <li class="nav-item"><?= Html::a('<i class="bi bi-plus-lg"></i> Criar evento', ['event/create'], ['class' => 'btn btn-primary']) ?></li>
                <?php endif ?>
            </ul>
        </div>
    </nav>
</header>
```

**1.8** Substituir `frontend/views/layouts/_footer.php`.

```php
<?php

/** @var yii\web\View $this */

use yii\helpers\Html;
?>
<footer class="bg-white border-top py-4 text-center text-secondary small">
    VolLink · <?= date('Y') ?>
    <!-- TEMPORÁRIO: apagar quando o login funcionar -->
    <div class="mt-2">
        Ver como:
        <?= Html::a('visitante', ['site/view-as', 'role' => 'guest']) ?> ·
        <?= Html::a('voluntário', ['site/view-as', 'role' => 'volunteer']) ?> ·
        <?= Html::a('empresa', ['site/view-as', 'role' => 'company']) ?>
    </div>
</footer>
```

**Verificação:** <http://localhost:8000> mostra "VolLink" no topo com "Eventos, Entrar, Criar conta" e o rodapé. O centro ainda é o do template.

---

#### Passo 2: página inicial (Feed Home e Feed Autenticado)

O pedido entra no **controller**, que vai buscar os dados e os entrega à **view** (MVC, guia 01).

**2.1** Criar `frontend/models/SampleData.php`. É o único sítio com dados falsos; quando houver base de dados apaga-se.

```php
<?php

namespace frontend\models;

/**
 * Dados de exemplo iguais aos dos mockups.
 * TEMPORÁRIO: é substituído por ActiveRecord quando existir base de dados.
 */
class SampleData
{
    public static function events()
    {
        return [
            [
                'id' => 1, 'title' => 'Limpeza da praia', 'category' => 'Ambiente', 'company' => 'Associação Horizonte',
                'verified' => true, 'date' => '24/11/2026', 'isoDate' => '2026-11-24', 'time' => '09:00–13:00',
                'location' => 'Leiria', 'places' => 50, 'applications' => 42, 'deadline' => '22/11/2026',
                'status' => 'Publicado',
            ],
            [
                'id' => 2, 'title' => 'Banco alimentar', 'category' => 'Social', 'company' => 'Câmara Municipal de Leiria',
                'verified' => false, 'date' => '28/11/2026', 'isoDate' => '2026-11-28', 'time' => '14:00–18:00',
                'location' => 'Leiria', 'places' => 30, 'applications' => 18, 'deadline' => '26/11/2026',
                'status' => 'Publicado',
            ],
            [
                'id' => 3, 'title' => 'Workshop de CV', 'category' => 'Educação', 'company' => 'Câmara Municipal de Leiria',
                'verified' => false, 'date' => '12/12/2026', 'isoDate' => '2026-12-12', 'time' => '15:00–17:00',
                'location' => 'Leiria', 'places' => 25, 'applications' => 9, 'deadline' => '10/12/2026',
                'status' => 'Publicado',
            ],
            [
                'id' => 4, 'title' => 'Apoio a idosos', 'category' => 'Social', 'company' => 'Associação Horizonte',
                'verified' => true, 'date' => '10/10/2026', 'isoDate' => '2026-10-10', 'time' => '10:00–12:00',
                'location' => 'Leiria', 'places' => 20, 'applications' => 20, 'deadline' => '08/10/2026',
                'status' => 'Concluído',
            ],
        ];
    }

    public static function event($id)
    {
        foreach (self::events() as $event) {
            if ($event['id'] == $id) {
                return $event;
            }
        }
        return null;
    }

    public static function companyEvents()
    {
        return array_values(array_filter(self::events(), function ($e) {
            return $e['company'] === 'Associação Horizonte';
        }));
    }

    public static function shifts()
    {
        return [
            ['name' => 'Turno da manhã', 'time' => '09:00–13:00', 'places' => 24, 'present' => 18, 'hours' => '72 h'],
            ['name' => 'Turno da tarde', 'time' => '14:00–18:00', 'places' => 26, 'present' => 17, 'hours' => '52,5 h'],
        ];
    }

    public static function applications()
    {
        return [
            ['eventId' => 1, 'title' => 'Limpeza da praia', 'company' => 'Associação Horizonte', 'date' => '24/11/2026', 'status' => 'Aprovada'],
            ['eventId' => 2, 'title' => 'Banco alimentar', 'company' => 'Câmara Municipal de Leiria', 'date' => '28/11/2026', 'status' => 'Pendente'],
            ['eventId' => 3, 'title' => 'Workshop de CV', 'company' => 'Câmara Municipal de Leiria', 'date' => '12/12/2026', 'status' => 'Rejeitada'],
        ];
    }

    public static function notifications()
    {
        return [
            ['icon' => 'check-circle', 'unread' => true, 'title' => 'A tua candidatura foi aprovada', 'text' => 'A Associação Horizonte aprovou a tua candidatura.', 'when' => 'Hoje, 10:24'],
            ['icon' => 'alarm', 'unread' => true, 'title' => 'Lembrete: Limpeza da praia amanhã às 09:00', 'text' => 'Consulta os detalhes do evento antes de participares.', 'when' => 'Ontem'],
            ['icon' => 'calendar-event', 'unread' => false, 'title' => 'Novo evento da Associação Horizonte', 'text' => 'Foi publicado um novo evento que pode interessar-te.', 'when' => '18/11/2026'],
        ];
    }

    public static function history()
    {
        return [
            ['title' => 'Apoio a idosos', 'info' => '10/10/2026 · Turno da manhã', 'hours' => '2 h'],
            ['title' => 'Recolha solidária', 'info' => '02/09/2026 · Turno completo', 'hours' => '4,5 h'],
            ['title' => 'Limpeza urbana', 'info' => '18/07/2026 · Turno da manhã', 'hours' => '6 h'],
        ];
    }

    public static function volunteers()
    {
        return [
            ['name' => 'Ana Silva', 'email' => 'ana.silva@email.pt', 'event' => 'Limpeza da praia', 'skills' => 'Primeiros socorros', 'date' => '20/11/2026', 'status' => 'Pendente', 'hours' => 4],
        ];
    }
}
```

**2.2** Substituir `frontend/controllers/SiteController.php`.

- `actionIndex` recebe os filtros pelo endereço, filtra a lista e põe-na num `ArrayDataProvider` com 3 por página.
- `actionViewAs` e `actionNotYet` são temporárias.
- As ações do template que enviam emails (repor palavra-passe, verificar email) saem por agora e voltam com a base de dados. Ficam guardadas no commit do passo 0.

```php
<?php

namespace frontend\controllers;

use frontend\models\LoginEmailForm;
use frontend\models\RecoverForm;
use frontend\models\RegisterForm;
use frontend\models\SampleData;
use Yii;
use yii\data\ArrayDataProvider;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ErrorAction;

class SiteController extends Controller
{
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['not-yet' => ['post']],
            ],
        ];
    }

    public function actions()
    {
        return [
            'error' => ['class' => ErrorAction::class],
        ];
    }

    /** Página inicial: lista de eventos com filtros. */
    public function actionIndex($q = '', $category = '', $location = '', $date = '')
    {
        $events = array_filter(SampleData::events(), function ($e) use ($q, $category, $location, $date) {
            return $e['status'] === 'Publicado'
                && ($q === '' || mb_stripos($e['title'], $q) !== false)
                && ($category === '' || $e['category'] === $category)
                && ($location === '' || mb_stripos($e['location'], $location) !== false)
                && ($date === '' || $e['isoDate'] === $date);
        });

        $dataProvider = new ArrayDataProvider([
            'allModels' => array_values($events),
            'pagination' => ['pageSize' => 3],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'filters' => compact('q', 'category', 'location', 'date'),
        ]);
    }

    public function actionLogin()
    {
        $this->layout = 'auth';
        $model = new LoginEmailForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            Yii::$app->session->setFlash('info', 'Dados válidos. O login verdadeiro precisa da base de dados.');
        }

        return $this->render('login', ['model' => $model]);
    }

    public function actionSignup()
    {
        $this->layout = 'auth';
        $model = new RegisterForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            return $this->redirect(['check-email', 'email' => $model->email]);
        }

        return $this->render('signup', ['model' => $model]);
    }

    public function actionRequestPasswordReset()
    {
        $this->layout = 'auth';
        $model = new RecoverForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            Yii::$app->session->setFlash('info', 'O envio do link precisa da base de dados.');
        }

        return $this->render('recover', ['model' => $model]);
    }

    public function actionCheckEmail($email = 'ana.silva@email.pt')
    {
        $this->layout = 'auth';
        return $this->render('checkEmail', ['email' => $email]);
    }

    /** TEMPORÁRIO: troca o menu entre visitante, voluntário e empresa. */
    public function actionViewAs($role)
    {
        Yii::$app->session->set('role', $role);

        if ($role === 'company') {
            return $this->redirect(['company/dashboard']);
        }
        return $this->goHome();
    }

    /** TEMPORÁRIO: destino dos botões que ainda precisam da base de dados. */
    public function actionNotYet()
    {
        Yii::$app->session->setFlash('info', 'Este botão só faz alguma coisa quando houver base de dados.');
        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }
}
```

**2.3** Substituir `frontend/views/site/index.php`. O formulário usa **GET**: os filtros ficam no endereço. O `ListView` desenha um cartão por evento e a paginação.

```php
<?php

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */
/** @var array $filters */

use common\widgets\Alert;
use yii\helpers\Html;
use yii\widgets\ListView;

$this->title = 'Eventos';
$this->params['fullWidth'] = true;
$total = $dataProvider->getTotalCount();
?>
<?= Html::beginForm(['site/index'], 'get') ?>

<section class="vl-hero text-center py-5">
    <div class="container py-4">
        <h1 class="display-6 fw-bold">Encontra a tua próxima causa</h1>
        <p class="text-secondary">Eventos de voluntariado perto de ti.</p>
        <div class="vl-card p-2 d-flex gap-2 mx-auto mt-4" style="max-width: 40rem">
            <?= Html::textInput('q', $filters['q'], ['class' => 'form-control border-0', 'placeholder' => 'Pesquisar eventos', 'aria-label' => 'Pesquisar eventos']) ?>
            <?= Html::submitButton('Pesquisar', ['class' => 'btn btn-primary']) ?>
        </div>
    </div>
</section>

<div class="container pt-4">
    <?= Alert::widget() ?>

    <div class="vl-card p-3 mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md">
                <label class="form-label small" for="category">Categoria</label>
                <?= Html::dropDownList('category', $filters['category'],
                    ['Ambiente' => 'Ambiente', 'Social' => 'Social', 'Educação' => 'Educação'],
                    ['id' => 'category', 'class' => 'form-select', 'prompt' => 'Todas', 'onchange' => 'this.form.submit()']) ?>
            </div>
            <div class="col-md">
                <label class="form-label small" for="location">Localização</label>
                <?= Html::textInput('location', $filters['location'], ['id' => 'location', 'class' => 'form-control', 'placeholder' => 'Leiria']) ?>
            </div>
            <div class="col-md">
                <label class="form-label small" for="date">Data</label>
                <?= Html::input('date', 'date', $filters['date'], ['id' => 'date', 'class' => 'form-control', 'onchange' => 'this.form.submit()']) ?>
            </div>
            <div class="col-md-auto">
                <?= Html::a('Limpar', ['site/index'], ['class' => 'btn btn-link']) ?>
            </div>
        </div>
    </div>
</div>
<?= Html::endForm() ?>

<div class="container pb-4">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <div>
            <h2 class="mb-0">Eventos disponíveis</h2>
            <span class="small text-secondary">Escolhe uma causa e participa.</span>
        </div>
        <span class="small text-secondary"><?= $total ?> <?= $total === 1 ? 'evento' : 'eventos' ?></span>
    </div>

    <?= ListView::widget([
        'dataProvider' => $dataProvider,
        'itemView' => '/event/_card',
        'layout' => "<div class=\"row g-4\">{items}</div>\n<div class=\"d-flex justify-content-center mt-4\">{pager}</div>",
        'itemOptions' => ['class' => 'col-md-6 col-lg-4'],
        'pager' => ['class' => \yii\bootstrap5\LinkPager::class],
        'emptyText' => 'Não há eventos com esses filtros.',
    ]) ?>
</div>
```

**2.4** Criar `frontend/views/event/_card.php` (pasta nova `event`). O `_` no nome indica uma **vista parcial**. Recebe o evento em `$model`. O voluntário vê também o estado da sua candidatura.

```php
<?php

/** @var yii\web\View $this */
/** @var array $model um evento */

use frontend\helpers\Ui;
use frontend\models\SampleData;
use yii\helpers\Html;

$styles = [
    'Ambiente' => ['vl-ambiente', 'tree'],
    'Social' => ['vl-social', 'people'],
    'Educação' => ['vl-educacao', 'mortarboard'],
];
[$class, $icon] = $styles[$model['category']];

// o voluntário vê o estado da sua candidatura no cartão
$myStatus = null;
if (Yii::$app->session->get('role') === 'volunteer') {
    foreach (SampleData::applications() as $application) {
        if ($application['eventId'] == $model['id']) {
            $myStatus = $application['status'];
        }
    }
}
?>
<div class="vl-card overflow-hidden h-100">
    <div class="vl-card-head <?= $class ?>">
        <i class="bi bi-<?= $icon ?> me-2"></i><?= Html::encode($model['category']) ?>
    </div>
    <div class="p-3">
        <?php if ($myStatus): ?>
            <div class="mb-2"><?= Ui::badge($myStatus) ?></div>
        <?php endif ?>
        <h3 class="h5 fw-semibold mb-1"><?= Html::encode($model['title']) ?></h3>
        <div class="small text-secondary mb-3">
            <?= Html::encode($model['company']) ?>
            <?php if ($model['verified']): ?>
                <span class="text-success ms-1"><i class="bi bi-patch-check"></i> Verificada</span>
            <?php endif ?>
        </div>
        <div class="small text-secondary">
            <div class="mb-1"><i class="bi bi-calendar me-2"></i><?= $model['date'] ?> · <?= $model['time'] ?></div>
            <div class="mb-1"><i class="bi bi-geo-alt me-2"></i><?= Html::encode($model['location']) ?></div>
            <div class="mb-3"><i class="bi bi-people me-2"></i><?= $model['places'] ?> vagas</div>
        </div>
        <?= Html::a('Ver evento', ['event/view', 'id' => $model['id']], ['class' => 'btn btn-light w-100']) ?>
    </div>
</div>
```

**Verificação:** a página mostra a faixa verde, os filtros e 3 cartões. Escrever "praia" e **Pesquisar** deixa só um. No rodapé, "voluntário" acrescenta as etiquetas Aprovada, Pendente e Rejeitada.

---

#### Passo 3: detalhe do evento

**3.1** Criar `frontend/controllers/EventController.php`. Vai completo, porque serve também os passos 9, 10 e 11. `findEvent` responde com erro 404 se o evento não existir.

```php
<?php

namespace frontend\controllers;

use frontend\models\EventForm;
use frontend\models\SampleData;
use frontend\models\ShiftForm;
use Yii;
use yii\data\ArrayDataProvider;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

class EventController extends Controller
{
    /** Detalhe público do evento. */
    public function actionView($id)
    {
        return $this->render('view', [
            'event' => $this->findEvent($id),
            'shifts' => SampleData::shifts(),
        ]);
    }

    /** "Os meus eventos" (empresa). */
    public function actionMine($status = '')
    {
        $events = array_filter(SampleData::companyEvents(), function ($e) use ($status) {
            return $status === '' || $e['status'] === $status;
        });

        return $this->render('mine', [
            'dataProvider' => new ArrayDataProvider(['allModels' => array_values($events)]),
            'status' => $status,
        ]);
    }

    /** Criar evento, passo 1: detalhes. */
    public function actionCreate()
    {
        $model = new EventForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            return $this->redirect(['shifts']);
        }

        return $this->render('create', ['model' => $model]);
    }

    /** Criar evento, passo 2: turnos. */
    public function actionShifts()
    {
        return $this->render('shifts', [
            'shiftForm' => $this->handleShiftForm(),
            'shifts' => SampleData::shifts(),
        ]);
    }

    /** Criar evento, passo 3: publicar. */
    public function actionPublish()
    {
        return $this->render('publish');
    }

    /** Gerir evento: separadores Resumo, Turnos, Candidaturas, Presenças e Relatório. */
    public function actionManage($id, $tab = 'resumo')
    {
        $tabs = ['resumo', 'turnos', 'candidaturas', 'presencas', 'relatorio'];
        if (!in_array($tab, $tabs)) {
            throw new NotFoundHttpException('Separador desconhecido.');
        }

        return $this->render('manage', [
            'event' => $this->findEvent($id),
            'tab' => $tab,
            'shiftForm' => $tab === 'turnos' ? $this->handleShiftForm() : null,
        ]);
    }

    private function handleShiftForm()
    {
        $model = new ShiftForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            Yii::$app->session->setFlash('info', 'Turno válido. A gravação precisa da base de dados.');
        }

        return $model;
    }

    private function findEvent($id)
    {
        $event = SampleData::event($id);
        if ($event === null) {
            throw new NotFoundHttpException('Evento não encontrado.');
        }
        return $event;
    }
}
```

**3.2** Criar `frontend/views/event/view.php`. Duas colunas: à esquerda a informação e os turnos, à direita as vagas e o botão, que muda conforme o papel.

```php
<?php

/** @var yii\web\View $this */
/** @var array $event */
/** @var array $shifts */

use frontend\helpers\Ui;
use yii\helpers\Html;

$this->title = $event['title'];
$role = Yii::$app->session->get('role', 'guest');
?>
<nav class="small mb-3">
    <?= Html::a('Eventos', ['site/index']) ?> <span class="text-secondary">&rsaquo; <?= Html::encode($event['title']) ?></span>
</nav>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="vl-card p-4">
            <span class="vl-badge vl-green"><?= Html::encode($event['category']) ?></span>
            <h1 class="display-6 fw-bold mt-3"><?= Html::encode($event['title']) ?></h1>
            <div class="d-flex align-items-center gap-3 mb-3">
                <?= Ui::avatar($event['company']) ?>
                <div>
                    <div class="fw-semibold"><?= Html::encode($event['company']) ?></div>
                    <?php if ($event['verified']): ?>
                        <span class="small text-success"><i class="bi bi-patch-check"></i> Verificada</span>
                    <?php endif ?>
                </div>
            </div>
            <div class="row border-top border-bottom py-3 mb-4 small">
                <div class="col-md-4"><div class="text-secondary"><i class="bi bi-calendar me-1"></i> Data e hora</div><strong><?= $event['date'] ?>, <?= $event['time'] ?></strong></div>
                <div class="col-md-4"><div class="text-secondary"><i class="bi bi-geo-alt me-1"></i> Localização</div><strong><?= Html::encode($event['location']) ?></strong></div>
                <div class="col-md-4"><div class="text-secondary"><i class="bi bi-people me-1"></i> Capacidade</div><strong><?= $event['places'] ?> vagas</strong></div>
            </div>
            <h2>Sobre o evento</h2>
            <p class="text-secondary">Uma atividade aberta à comunidade, com acompanhamento da organização e todo o material necessário disponibilizado no local.</p>
            <h2 class="mt-4">Turnos</h2>
            <?php foreach ($shifts as $shift): ?>
                <div class="vl-card p-3 mb-2 d-flex align-items-center gap-3">
                    <span class="vl-icon"><i class="bi bi-clock"></i></span>
                    <div class="flex-grow-1">
                        <div class="fw-semibold small"><?= Html::encode($shift['name']) ?></div>
                        <div class="small text-secondary"><?= $shift['time'] ?></div>
                    </div>
                    <span class="small text-secondary"><?= $shift['places'] ?> vagas</span>
                    <?php if ($role === 'volunteer'): ?>
                        <?= Html::a('Candidatar', ['site/not-yet'], ['class' => 'btn btn-primary btn-sm', 'data-method' => 'post']) ?>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="vl-card p-4 text-center">
            <div class="text-start">
                <div><span class="display-6 fw-bold"><?= $event['places'] ?></span> <span class="text-secondary">vagas</span></div>
                <div class="fw-semibold mt-2"><?= $event['applications'] ?> candidaturas</div>
                <div class="small text-secondary">Prazo: <?= $event['deadline'] ?></div>
            </div>
            <hr>
            <?php if ($role === 'guest'): ?>
                <?= Html::a('Entrar para me candidatar', ['site/login'], ['class' => 'btn btn-primary w-100']) ?>
            <?php elseif ($role === 'volunteer'): ?>
                <p class="small text-secondary">Escolhe um turno e carrega em "Candidatar".</p>
            <?php endif ?>
            <?= Html::a('Ver perfil da empresa', ['company/view'], ['class' => 'btn btn-link mt-2']) ?>
        </div>
    </div>
</div>
```

**Verificação:** "Ver evento" abre o detalhe. Com `&id=99` no endereço aparece erro 404.

---

#### Passo 4: login, registo, recuperar palavra-passe e verificar email

Cada formulário tem um **modelo** com `rules()`. O `ActiveForm` usa essas regras para mostrar os erros no browser e o `validate()` repete-as no servidor.

O template já tem um `LoginForm` com *username*, mas os mockups usam **email** e o back-office ainda depende do antigo. Por isso criamos um novo.

**4.1** Criar `frontend/models/LoginEmailForm.php`:

```php
<?php

namespace frontend\models;

use yii\base\Model;

class LoginEmailForm extends Model
{
    public $email;
    public $password;

    public function rules()
    {
        return [
            [['email', 'password'], 'required'],
            ['email', 'email'],
        ];
    }

    public function attributeLabels()
    {
        return ['email' => 'Email', 'password' => 'Palavra-passe'];
    }
}
```

**4.2** Criar `frontend/models/RegisterForm.php`. A data de nascimento só é obrigatória para o voluntário (`when` no servidor, `whenClient` no browser).

```php
<?php

namespace frontend\models;

use yii\base\Model;

class RegisterForm extends Model
{
    public $type = 'volunteer';
    public $name;
    public $email;
    public $password;
    public $passwordRepeat;
    public $birthDate;
    public $terms;

    public function rules()
    {
        return [
            [['type', 'name', 'email', 'password', 'passwordRepeat'], 'required'],
            ['type', 'in', 'range' => ['volunteer', 'company']],
            [['name', 'email'], 'trim'],
            ['name', 'string', 'max' => 255],
            ['email', 'email'],
            // RNF-08: mínimo 8 caracteres, com letras e números
            ['password', 'string', 'min' => 8],
            ['password', 'match', 'pattern' => '/^(?=.*[A-Za-z])(?=.*\d).+$/', 'message' => 'Usa letras e números.'],
            ['passwordRepeat', 'compare', 'compareAttribute' => 'password', 'message' => 'As palavras-passe não coincidem.'],
            // só o voluntário tem data de nascimento (US2 e US10)
            ['birthDate', 'required', 'when' => function ($model) {
                return $model->type === 'volunteer';
            }, 'whenClient' => "function () { return $('input[name=\"RegisterForm[type]\"]:checked').val() === 'volunteer'; }"],
            ['birthDate', 'date', 'format' => 'php:Y-m-d'],
            ['terms', 'required', 'requiredValue' => 1, 'message' => 'Tens de aceitar os termos.'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'name' => 'Nome',
            'email' => 'Email',
            'password' => 'Palavra-passe',
            'passwordRepeat' => 'Confirmar palavra-passe',
            'birthDate' => 'Data de nascimento',
            'terms' => 'Aceito os termos e a política de privacidade.',
        ];
    }
}
```

**4.3** Criar `frontend/models/RecoverForm.php`:

```php
<?php

namespace frontend\models;

use yii\base\Model;

class RecoverForm extends Model
{
    public $email;

    public function rules()
    {
        return [
            ['email', 'required'],
            ['email', 'email'],
        ];
    }
}
```

**4.4** Criar `frontend/views/site/_brand.php` (a metade verde, partilhada):

```php
<?php

use yii\helpers\Html;
?>
<div class="col-lg-6 vl-split-brand d-none d-lg-flex flex-column justify-content-between p-5">
    <?= Html::a('VolLink', ['site/index'], ['class' => 'fs-4 fw-bold text-white']) ?>
    <div>
        <h2 class="display-5 fw-bold">Voluntariado que liga<br>pessoas e causas</h2>
        <p class="lead opacity-75">Encontra uma causa, candidata-te e acompanha o teu impacto.</p>
    </div>
    <div class="small opacity-75">VolLink · <?= date('Y') ?></div>
</div>
```

**4.5** Substituir `frontend/views/site/login.php`:

```php
<?php

/** @var yii\web\View $this */
/** @var frontend\models\LoginEmailForm $model */

use common\widgets\Alert;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Entrar';
?>
<div class="row g-0 vl-split">
    <?= $this->render('_brand') ?>
    <div class="col-lg-6 d-flex align-items-center justify-content-center p-4">
        <div class="vl-card vl-form-card p-4">
            <h1 class="h4">Entrar</h1>
            <p class="small text-secondary">Bem-vindo de volta.</p>
            <?= Alert::widget() ?>

            <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>
                <?= $form->field($model, 'email')->textInput(['placeholder' => 'ana.silva@email.pt']) ?>
                <?= $form->field($model, 'password')->passwordInput(['placeholder' => 'Introduz a tua palavra-passe']) ?>
                <div class="text-end mb-3 small">
                    <?= Html::a('Esqueci-me da palavra-passe', ['site/request-password-reset']) ?>
                </div>
                <?= Html::submitButton('Entrar', ['class' => 'btn btn-primary w-100']) ?>
            <?php ActiveForm::end(); ?>

            <p class="text-center small text-secondary mt-3 mb-0">
                Ainda não tens conta? <?= Html::a('Criar conta', ['site/signup']) ?>
            </p>
        </div>
    </div>
</div>
```

**4.6** Substituir `frontend/views/site/signup.php`. O tipo de conta são dois botões de rádio com aspeto de cartão. O JavaScript no fim liga o botão só com os termos aceites.

```php
<?php

/** @var yii\web\View $this */
/** @var frontend\models\RegisterForm $model */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Criar conta';

$types = [
    'volunteer' => ['Voluntário', 'Quero participar', 'person-heart'],
    'company' => ['Empresa', 'Quero organizar', 'building'],
];
?>
<div class="row g-0 vl-split">
    <?= $this->render('_brand') ?>
    <div class="col-lg-6 d-flex align-items-center justify-content-center p-4">
        <div class="vl-card vl-form-card p-4">
            <h1 class="h4">Criar conta</h1>
            <p class="small text-secondary">Escolhe como queres usar a VolLink.</p>

            <?php $form = ActiveForm::begin(['id' => 'signup-form']); ?>
                <div class="row g-2 mb-3">
                    <?php foreach ($types as $value => [$title, $text, $icon]): ?>
                        <div class="col-6">
                            <input type="radio" class="btn-check" name="RegisterForm[type]" id="type-<?= $value ?>"
                                   value="<?= $value ?>" <?= $model->type === $value ? 'checked' : '' ?>>
                            <label class="btn vl-type w-100 p-3" for="type-<?= $value ?>">
                                <i class="bi bi-<?= $icon ?>"></i>
                                <div><?= $title ?></div>
                                <div class="small fw-normal text-secondary"><?= $text ?></div>
                            </label>
                        </div>
                    <?php endforeach ?>
                </div>

                <?= $form->field($model, 'name')->textInput(['placeholder' => 'Nome completo']) ?>
                <?= $form->field($model, 'email')->textInput(['placeholder' => 'email@exemplo.pt']) ?>
                <div class="row g-2">
                    <div class="col-sm-6"><?= $form->field($model, 'password')->passwordInput(['placeholder' => 'Mínimo 8 caracteres']) ?></div>
                    <div class="col-sm-6"><?= $form->field($model, 'passwordRepeat')->passwordInput(['placeholder' => 'Repete a palavra-passe']) ?></div>
                </div>
                <div id="birth-date">
                    <?= $form->field($model, 'birthDate')->input('date') ?>
                </div>
                <?= $form->field($model, 'terms')->checkbox() ?>
                <?= Html::submitButton('Criar conta', ['class' => 'btn btn-primary w-100', 'id' => 'create-account']) ?>
            <?php ActiveForm::end(); ?>

            <p class="text-center small text-secondary mt-3 mb-0">
                Já tens conta? <?= Html::a('Entrar', ['site/login']) ?>
            </p>
        </div>
    </div>
</div>
<?php
// o botão só fica ativo com os termos aceites; a data de nascimento só aparece ao voluntário
$this->registerJs(<<<JS
function updateForm() {
    $('#create-account').prop('disabled', !$('#registerform-terms').is(':checked'));
    $('#birth-date').toggle($('#type-volunteer').is(':checked'));
}
$('#signup-form').on('change', 'input', updateForm);
updateForm();
JS);
```

**4.7** Criar `frontend/views/site/recover.php`:

```php
<?php

/** @var yii\web\View $this */
/** @var frontend\models\RecoverForm $model */

use common\widgets\Alert;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Recuperar palavra-passe';
?>
<div class="vl-split d-flex align-items-center justify-content-center p-4">
    <div class="vl-card vl-form-card p-4 text-center">
        <h1 class="h4">Recuperar palavra-passe</h1>
        <p class="small text-secondary">Indica o teu email e enviamos um link.</p>
        <?= Alert::widget() ?>

        <?php $form = ActiveForm::begin(['id' => 'recover-form']); ?>
            <?= $form->field($model, 'email')->textInput(['placeholder' => 'ana.silva@email.pt']) ?>
            <?= Html::submitButton('Enviar link', ['class' => 'btn btn-primary w-100']) ?>
        <?php ActiveForm::end(); ?>

        <?= Html::a('Voltar ao login', ['site/login'], ['class' => 'd-inline-block small mt-3']) ?>
    </div>
</div>
```

**4.8** Criar `frontend/views/site/checkEmail.php`:

```php
<?php

/** @var yii\web\View $this */
/** @var string $email */

use common\widgets\Alert;
use yii\helpers\Html;

$this->title = 'Confirma o teu email';
?>
<div class="vl-split d-flex align-items-center justify-content-center p-4">
    <div class="vl-card vl-form-card p-4 text-center">
        <h1 class="h4">Confirma o teu email</h1>
        <p class="small text-secondary">Enviámos um link para <?= Html::encode($email) ?>.</p>
        <?= Alert::widget() ?>
        <div class="my-3"><span class="vl-avatar vl-avatar-lg"><i class="bi bi-envelope-check fs-3"></i></span></div>
        <?= Html::a('Reenviar email', ['site/not-yet'], ['class' => 'btn btn-light w-100', 'data-method' => 'post']) ?>
        <?= Html::a('Voltar ao login', ['site/login'], ['class' => 'd-inline-block small mt-3']) ?>
        <div class="alert alert-info small mt-3 mb-0">A conta de empresa será validada pelo SysAdmin depois da confirmação.</div>
    </div>
</div>
```

**Verificação:** "Entrar" mostra o ecrã dividido. Em "Criar conta", escolher Empresa esconde a data de nascimento, e um registo válido leva a "Confirma o teu email".

---

#### Passo 5: as minhas candidaturas

**5.1** Criar `frontend/controllers/ApplicationController.php`. O separador escolhido chega em `status` e filtra a lista.

```php
<?php

namespace frontend\controllers;

use frontend\models\SampleData;
use yii\data\ArrayDataProvider;
use yii\web\Controller;

class ApplicationController extends Controller
{
    /** "As minhas candidaturas" (voluntário). */
    public function actionIndex($status = '')
    {
        $applications = array_filter(SampleData::applications(), function ($a) use ($status) {
            return $status === '' || $a['status'] === $status;
        });

        return $this->render('index', [
            'dataProvider' => new ArrayDataProvider(['allModels' => array_values($applications)]),
            'status' => $status,
        ]);
    }
}
```

**5.2** Criar `frontend/views/application/index.php`:

```php
<?php

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */
/** @var string $status */

use yii\helpers\Html;
use yii\widgets\ListView;

$this->title = 'As minhas candidaturas';
$tabs = ['' => 'Todas', 'Pendente' => 'Pendentes', 'Aprovada' => 'Aprovadas', 'Rejeitada' => 'Rejeitadas', 'Cancelada' => 'Canceladas'];
?>
<h1>As minhas candidaturas</h1>
<p class="text-secondary">Acompanha o estado das tuas candidaturas.</p>

<ul class="nav vl-tabs mb-4">
    <?php foreach ($tabs as $value => $label): ?>
        <li class="nav-item">
            <?= Html::a($label, ['index', 'status' => $value], ['class' => 'nav-link' . ($status === $value ? ' active' : '')]) ?>
        </li>
    <?php endforeach ?>
</ul>

<?= ListView::widget([
    'dataProvider' => $dataProvider,
    'itemView' => '_application',
    'layout' => '{items}',
    'emptyText' => 'Não há candidaturas neste estado.',
]) ?>
```

**5.3** Criar `frontend/views/application/_application.php`. "Cancelar" só aparece em candidaturas aprovadas ou pendentes, e usa POST com confirmação.

```php
<?php

/** @var array $model uma candidatura */

use frontend\helpers\Ui;
use yii\helpers\Html;
?>
<div class="vl-card p-3 mb-3 d-flex flex-wrap align-items-center gap-3">
    <div class="flex-grow-1">
        <div><?= Html::encode($model['title']) ?></div>
        <div class="small text-secondary"><?= Html::encode($model['company']) ?> · <?= $model['date'] ?></div>
    </div>
    <?= Ui::badge($model['status']) ?>
    <?= Html::a('Ver evento', ['event/view', 'id' => $model['eventId']], ['class' => 'btn btn-link']) ?>
    <?php if (in_array($model['status'], ['Aprovada', 'Pendente'])): ?>
        <?= Html::a('Cancelar', ['site/not-yet'], [
            'class' => 'btn btn-light',
            'data' => ['method' => 'post', 'confirm' => 'Cancelar esta candidatura?'],
        ]) ?>
    <?php endif ?>
</div>
```

**Verificação:** como voluntário, o menu "As minhas candidaturas" mostra 3; o separador "Pendentes" mostra 1.

---

#### Passo 6: notificações

**6.1** Criar `frontend/controllers/NotificationController.php`:

```php
<?php

namespace frontend\controllers;

use frontend\models\SampleData;
use yii\data\ArrayDataProvider;
use yii\web\Controller;

class NotificationController extends Controller
{
    public function actionIndex()
    {
        return $this->render('index', [
            'dataProvider' => new ArrayDataProvider(['allModels' => SampleData::notifications()]),
        ]);
    }
}
```

**6.2** Criar `frontend/views/notification/index.php`:

```php
<?php

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */

use yii\helpers\Html;
use yii\widgets\ListView;

$this->title = 'Notificações';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="mb-1">Notificações</h1>
        <p class="text-secondary mb-0">Mantém-te a par das tuas candidaturas e eventos.</p>
    </div>
    <?= Html::a('Marcar todas como lidas', ['site/not-yet'], ['class' => 'btn btn-light', 'data-method' => 'post']) ?>
</div>

<div class="vl-card overflow-hidden">
    <?= ListView::widget([
        'dataProvider' => $dataProvider,
        'itemView' => '_notification',
        'layout' => '{items}',
        'emptyText' => 'Não tens notificações.',
    ]) ?>
</div>
```

**6.3** Criar `frontend/views/notification/_notification.php`. As não lidas têm fundo claro e um ponto.

```php
<?php

/** @var array $model uma notificação */

use yii\helpers\Html;
?>
<div class="d-flex gap-3 p-3 border-bottom" <?= $model['unread'] ? 'style="background: #f0fdfa"' : '' ?>>
    <span class="vl-icon"><i class="bi bi-<?= $model['icon'] ?>"></i></span>
    <div class="flex-grow-1">
        <div class="fw-semibold"><?= Html::encode($model['title']) ?></div>
        <div class="text-secondary small"><?= Html::encode($model['text']) ?></div>
        <div class="text-secondary small mt-1"><?= $model['when'] ?></div>
    </div>
    <?php if ($model['unread']): ?>
        <span class="text-success" title="Não lida">●</span>
    <?php endif ?>
</div>
```

**Verificação:** 3 notificações; "Marcar todas como lidas" mostra o aviso de que precisa da base de dados.

---

#### Passo 7: perfil e histórico

**7.1** Criar `frontend/models/PasswordForm.php` (RF-FO-12 e RNF-08):

```php
<?php

namespace frontend\models;

use yii\base\Model;

class PasswordForm extends Model
{
    public $current;
    public $new;
    public $repeat;

    public function rules()
    {
        return [
            [['current', 'new', 'repeat'], 'required'],
            ['new', 'string', 'min' => 8],
            ['new', 'match', 'pattern' => '/^(?=.*[A-Za-z])(?=.*\d).+$/', 'message' => 'Usa letras e números.'],
            ['repeat', 'compare', 'compareAttribute' => 'new', 'message' => 'As palavras-passe não coincidem.'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'current' => 'Palavra-passe atual',
            'new' => 'Nova palavra-passe',
            'repeat' => 'Confirmar palavra-passe',
        ];
    }
}
```

**7.2** Criar `frontend/models/ProfileForm.php` (RF-FO-05):

```php
<?php

namespace frontend\models;

use yii\base\Model;

class ProfileForm extends Model
{
    public $name;
    public $skills;
    public $birthDate;

    public function rules()
    {
        return [
            [['name', 'birthDate'], 'required'],
            [['name', 'skills'], 'string', 'max' => 255],
            ['birthDate', 'date', 'format' => 'php:Y-m-d'],
        ];
    }

    public function attributeLabels()
    {
        return ['name' => 'Nome', 'skills' => 'Competências', 'birthDate' => 'Data de nascimento'];
    }
}
```

**7.3** Criar `frontend/controllers/ProfileController.php`:

```php
<?php

namespace frontend\controllers;

use frontend\models\PasswordForm;
use frontend\models\ProfileForm;
use frontend\models\SampleData;
use Yii;
use yii\web\Controller;

class ProfileController extends Controller
{
    /** Perfil, histórico e alteração da palavra-passe. */
    public function actionIndex()
    {
        $passwordForm = new PasswordForm();

        if ($passwordForm->load(Yii::$app->request->post()) && $passwordForm->validate()) {
            Yii::$app->session->setFlash('info', 'Dados válidos. A alteração precisa da base de dados.');
            return $this->refresh();
        }

        return $this->render('index', [
            'history' => SampleData::history(),
            'passwordForm' => $passwordForm,
        ]);
    }

    public function actionUpdate()
    {
        $model = new ProfileForm();
        $model->name = 'Ana Silva';
        $model->skills = 'Primeiros socorros, Comunicação';
        $model->birthDate = '1998-04-12';

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            Yii::$app->session->setFlash('info', 'Perfil válido. A gravação precisa da base de dados.');
            return $this->redirect(['index']);
        }

        return $this->render('update', ['model' => $model]);
    }
}
```

**7.4** Criar `frontend/views/profile/index.php`:

```php
<?php

/** @var yii\web\View $this */
/** @var array $history */
/** @var frontend\models\PasswordForm $passwordForm */

use frontend\helpers\Ui;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Perfil e histórico';
?>
<h1>Perfil e histórico</h1>
<p class="text-secondary">Consulta os teus dados e impacto.</p>

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="vl-card p-4 text-center h-100">
            <?= Ui::avatar('Ana Silva', 'vl-avatar-lg') ?>
            <h2 class="mt-3 mb-0">Ana Silva</h2>
            <div class="text-secondary small">ana.silva@email.pt</div>
            <hr>
            <div class="text-start">
                <div class="small text-secondary">Competências</div>
                <div>Primeiros socorros, Comunicação</div>
                <hr>
                <div class="small text-secondary">Data de nascimento</div>
                <div>12/04/1998</div>
            </div>
            <?= Html::a('Editar perfil', ['update'], ['class' => 'btn btn-light mt-4']) ?>
        </div>
    </div>
    <div class="col-lg-8" id="historico">
        <div class="vl-card overflow-hidden h-100">
            <div class="vl-split-brand p-4 d-flex justify-content-between align-items-center">
                <div>
                    <div class="fw-semibold">Histórico</div>
                    <div class="small opacity-75">Total de voluntariado</div>
                </div>
                <div class="fs-1 fw-bold">12,5 h</div>
            </div>
            <div class="px-4">
                <?php foreach ($history as $item): ?>
                    <div class="d-flex align-items-center gap-3 py-3 border-bottom">
                        <span class="text-success">●</span>
                        <div class="flex-grow-1">
                            <div class="fw-semibold small"><?= Html::encode($item['title']) ?></div>
                            <div class="small text-secondary"><?= Html::encode($item['info']) ?></div>
                        </div>
                        <strong><?= $item['hours'] ?></strong>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</div>

<div class="vl-card p-4">
    <h2>Segurança</h2>
    <?php $form = ActiveForm::begin(['id' => 'password-form']); ?>
    <div class="row g-3">
        <div class="col-md"><?= $form->field($passwordForm, 'current')->passwordInput(['placeholder' => 'Palavra-passe atual']) ?></div>
        <div class="col-md"><?= $form->field($passwordForm, 'new')->passwordInput(['placeholder' => 'Nova palavra-passe']) ?></div>
        <div class="col-md"><?= $form->field($passwordForm, 'repeat')->passwordInput(['placeholder' => 'Confirmar']) ?></div>
        <div class="col-md-auto pt-md-4 mt-md-4"><?= Html::submitButton('Guardar', ['class' => 'btn btn-primary']) ?></div>
    </div>
    <?php ActiveForm::end(); ?>
</div>
```

**7.5** Criar `frontend/views/profile/update.php`:

```php
<?php

/** @var yii\web\View $this */
/** @var frontend\models\ProfileForm $model */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Editar perfil';
?>
<div class="mx-auto" style="max-width: 57rem">
    <h1>Editar perfil</h1>
    <p class="text-secondary">Atualiza os teus dados.</p>
    <div class="vl-card p-4">
        <?php $form = ActiveForm::begin(); ?>
            <?= $form->field($model, 'name') ?>
            <?= $form->field($model, 'skills') ?>
            <?= $form->field($model, 'birthDate')->input('date') ?>
            <div class="d-flex justify-content-end gap-2">
                <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-light']) ?>
                <?= Html::submitButton('Guardar alterações', ['class' => 'btn btn-primary']) ?>
            </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>
```

**Verificação:** "Perfil" mostra os dados, 12,5 h e a caixa "Segurança". Uma palavra-passe nova sem números dá erro.

---

#### Passo 8: dashboard da empresa

**8.1** Criar `frontend/models/CompanyForm.php` (usado no passo 12):

```php
<?php

namespace frontend\models;

use yii\base\Model;

class CompanyForm extends Model
{
    public $name = 'Associação Horizonte';
    public $description = 'A Associação Horizonte promove a inclusão social e o envolvimento da comunidade através de projetos de voluntariado.';
    public $website = 'https://horizonte.pt';
    public $location = 'Leiria';

    public function rules()
    {
        return [
            [['name', 'description', 'location'], 'required'],
            [['name', 'location'], 'string', 'max' => 255],
            ['description', 'string'],
            ['website', 'url'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'name' => 'Nome da organização',
            'description' => 'Descrição',
            'website' => 'Website',
            'location' => 'Localização',
        ];
    }
}
```

**8.2** Criar `frontend/controllers/CompanyController.php`:

```php
<?php

namespace frontend\controllers;

use frontend\models\CompanyForm;
use frontend\models\SampleData;
use Yii;
use yii\data\ArrayDataProvider;
use yii\web\Controller;

class CompanyController extends Controller
{
    public function actionDashboard()
    {
        return $this->render('dashboard', [
            'events' => new ArrayDataProvider(['allModels' => SampleData::companyEvents()]),
            'pending' => new ArrayDataProvider(['allModels' => SampleData::volunteers()]),
        ]);
    }

    /** Perfil público da empresa. */
    public function actionView()
    {
        return $this->render('view', [
            'events' => new ArrayDataProvider(['allModels' => SampleData::companyEvents()]),
        ]);
    }

    public function actionUpdate()
    {
        $model = new CompanyForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            Yii::$app->session->setFlash('info', 'Perfil válido. A gravação precisa da base de dados.');
            return $this->redirect(['view']);
        }

        return $this->render('update', ['model' => $model]);
    }
}
```

**8.3** Criar `frontend/views/company/dashboard.php`. As tabelas são `GridView`; `'format' => 'raw'` deixa passar HTML, por isso o nome leva `Html::encode()`. Os cinco números são fixos até haver base de dados.

```php
<?php

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $events */
/** @var yii\data\ArrayDataProvider $pending */

use frontend\helpers\Ui;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = 'Dashboard';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="mb-1">Dashboard</h1>
        <p class="text-secondary mb-0">Visão geral da tua organização.</p>
    </div>
    <?= Html::a('<i class="bi bi-plus-lg"></i> Criar evento', ['event/create'], ['class' => 'btn btn-primary']) ?>
</div>

<div class="row row-cols-2 row-cols-lg-5 g-3 mb-4">
    <?= Ui::stat('Eventos ativos', '4', 'calendar-check') ?>
    <?= Ui::stat('Candidaturas pendentes', '6', 'clipboard') ?>
    <?= Ui::stat('Voluntários', '38', 'people') ?>
    <?= Ui::stat('Horas geradas', '124,5', 'clock') ?>
    <?= Ui::stat('Taxa de aprovação', '78%', 'graph-up-arrow') ?>
</div>

<div class="vl-card overflow-hidden mb-4">
    <h2 class="p-3 mb-0">Próximos eventos</h2>
    <?= GridView::widget([
        'dataProvider' => $events,
        'layout' => '{items}',
        'options' => ['class' => 'table-responsive'],
        'tableOptions' => ['class' => 'table vl-table mb-0'],
        'columns' => [
            ['attribute' => 'title', 'label' => 'Evento', 'enableSorting' => false],
            ['attribute' => 'date', 'label' => 'Data', 'enableSorting' => false],
            ['label' => 'Estado', 'format' => 'raw', 'value' => function ($e) {
                return Ui::badge($e['status']);
            }],
            ['attribute' => 'applications', 'label' => 'Candidaturas', 'enableSorting' => false],
            ['label' => 'Ação', 'format' => 'raw', 'value' => function ($e) {
                return Html::a('Gerir', ['event/manage', 'id' => $e['id']], ['class' => 'fw-semibold']);
            }],
        ],
    ]) ?>
</div>

<div class="vl-card overflow-hidden">
    <h2 class="p-3 mb-0">Candidaturas pendentes</h2>
    <?= GridView::widget([
        'dataProvider' => $pending,
        'layout' => '{items}',
        'options' => ['class' => 'table-responsive'],
        'tableOptions' => ['class' => 'table vl-table mb-0'],
        'columns' => [
            ['label' => 'Voluntário', 'format' => 'raw', 'value' => function ($v) {
                return Ui::avatar($v['name']) . ' <span class="ms-2">' . Html::encode($v['name']) . '</span>';
            }],
            ['attribute' => 'event', 'label' => 'Evento', 'enableSorting' => false],
            ['attribute' => 'date', 'label' => 'Data', 'enableSorting' => false],
            ['label' => 'Ações', 'format' => 'raw', 'value' => function () {
                return Html::a('Rejeitar', ['site/not-yet'], ['class' => 'btn btn-light btn-sm me-2', 'data-method' => 'post'])
                    . Html::a('Aprovar', ['site/not-yet'], ['class' => 'btn btn-primary btn-sm', 'data-method' => 'post']);
            }],
        ],
    ]) ?>
</div>
```

**Verificação:** no rodapé, "empresa" abre o dashboard com 5 cartões e 2 tabelas.

---

#### Passo 9: os meus eventos

**9.1** Criar `frontend/views/event/mine.php`. A ação `actionMine` já está no passo 3.

```php
<?php

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */
/** @var string $status */

use frontend\helpers\Ui;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = 'Os meus eventos';
$tabs = ['' => 'Todos', 'Rascunho' => 'Rascunho', 'Publicado' => 'Publicado', 'Cancelado' => 'Cancelado', 'Concluído' => 'Concluído', 'Arquivado' => 'Arquivado'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="mb-1">Os meus eventos</h1>
        <p class="text-secondary mb-0">Cria e gere os eventos da tua organização.</p>
    </div>
    <?= Html::a('<i class="bi bi-plus-lg"></i> Criar evento', ['create'], ['class' => 'btn btn-primary']) ?>
</div>

<ul class="nav vl-tabs mb-3">
    <?php foreach ($tabs as $value => $label): ?>
        <li class="nav-item">
            <?= Html::a($label, ['mine', 'status' => $value], ['class' => 'nav-link' . ($status === $value ? ' active' : '')]) ?>
        </li>
    <?php endforeach ?>
</ul>

<div class="vl-card overflow-hidden">
    <h2 class="p-3 mb-0">Eventos</h2>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'layout' => '{items}',
        'options' => ['class' => 'table-responsive'],
        'tableOptions' => ['class' => 'table vl-table mb-0'],
        'emptyText' => 'Não há eventos neste estado.',
        'columns' => [
            ['attribute' => 'title', 'label' => 'Evento', 'enableSorting' => false],
            ['attribute' => 'date', 'label' => 'Data', 'enableSorting' => false],
            ['label' => 'Estado', 'format' => 'raw', 'value' => function ($e) {
                return Ui::badge($e['status']);
            }],
            ['attribute' => 'applications', 'label' => 'Candidaturas', 'enableSorting' => false],
            ['label' => 'Ações', 'format' => 'raw', 'value' => function ($e) {
                return Html::a('Gerir', ['manage', 'id' => $e['id']], ['class' => 'fw-semibold me-3'])
                    . Html::a('Ver', ['view', 'id' => $e['id']], ['class' => 'btn btn-light btn-sm']);
            }],
        ],
    ]) ?>
</div>
```

**Verificação:** 2 eventos; o separador "Concluído" mostra 1.

---

#### Passo 10: criar evento (3 passos)

**10.1** Criar `frontend/models/EventForm.php`. As regras são os critérios da US5: tudo obrigatório, fim depois do início, prazo antes do início.

```php
<?php

namespace frontend\models;

use yii\base\Model;

class EventForm extends Model
{
    public $title;
    public $description;
    public $category = 'Ambiente';
    public $location;
    public $startAt;
    public $endAt;
    public $deadline;
    public $capacity;
    public $skills;

    public function rules()
    {
        return [
            // US5: todos os campos são obrigatórios
            [['title', 'description', 'category', 'location', 'startAt', 'endAt', 'deadline', 'capacity', 'skills'], 'required'],
            [['title', 'location', 'skills'], 'string', 'max' => 255],
            ['description', 'string'],
            ['category', 'in', 'range' => ['Ambiente', 'Social', 'Educação']],
            ['capacity', 'integer', 'min' => 1],
            [['startAt', 'endAt'], 'datetime', 'format' => 'php:Y-m-d\TH:i'],
            ['deadline', 'date', 'format' => 'php:Y-m-d'],
            // as datas vêm em formato ISO, por isso comparam-se como texto
            ['endAt', 'compare', 'compareAttribute' => 'startAt', 'operator' => '>', 'enableClientValidation' => false,
                'message' => 'O fim tem de ser depois do início.'],
            ['deadline', 'compare', 'compareAttribute' => 'startAt', 'operator' => '<', 'enableClientValidation' => false,
                'message' => 'O prazo tem de ser antes do início.'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'title' => 'Título',
            'description' => 'Descrição',
            'category' => 'Categoria',
            'location' => 'Localização',
            'startAt' => 'Início',
            'endAt' => 'Fim',
            'deadline' => 'Prazo de candidatura',
            'capacity' => 'Capacidade',
            'skills' => 'Competências necessárias',
        ];
    }
}
```

**10.2** Criar `frontend/models/ShiftForm.php`:

```php
<?php

namespace frontend\models;

use yii\base\Model;

class ShiftForm extends Model
{
    public $name;
    public $start;
    public $end;
    public $places;

    public function rules()
    {
        return [
            [['name', 'start', 'end', 'places'], 'required'],
            ['name', 'string', 'max' => 100],
            [['start', 'end'], 'time', 'format' => 'php:H:i'],
            ['end', 'compare', 'compareAttribute' => 'start', 'operator' => '>', 'enableClientValidation' => false,
                'message' => 'O fim tem de ser depois do início.'],
            ['places', 'integer', 'min' => 1],
        ];
    }

    public function attributeLabels()
    {
        return ['name' => 'Nome do turno', 'start' => 'Início', 'end' => 'Fim', 'places' => 'Vagas'];
    }
}
```

**10.3** Criar `frontend/views/event/_steps.php` (indicador 1, 2, 3):

```php
<?php

/** @var int $step passo atual (1, 2 ou 3) */
?>
<div class="d-flex justify-content-center align-items-center gap-3 mb-4 small">
    <?php foreach ([1 => 'Detalhes', 2 => 'Turnos', 3 => 'Publicar'] as $number => $label): ?>
        <span class="vl-avatar" <?= $number === $step ? 'style="background: var(--vl-teal); color: #fff"' : '' ?>><?= $number ?></span>
        <span class="fw-semibold"><?= $label ?></span>
        <?php if ($number < 3): ?><span class="flex-grow-1 border-top" style="max-width: 8rem"></span><?php endif ?>
    <?php endforeach ?>
</div>
```

**10.4** Criar `frontend/views/event/create.php`:

```php
<?php

/** @var yii\web\View $this */
/** @var frontend\models\EventForm $model */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Criar evento';
?>
<div class="mx-auto" style="max-width: 50rem">
    <h1 class="mb-1">Criar evento</h1>
    <p class="text-secondary">Preenche os detalhes e publica quando estiver pronto.</p>
    <?= $this->render('_steps', ['step' => 1]) ?>

    <div class="vl-card p-4">
        <?php $form = ActiveForm::begin(['id' => 'event-form']); ?>
            <?= $form->field($model, 'title')->textInput(['placeholder' => 'Nome do evento']) ?>
            <?= $form->field($model, 'description')->textarea(['rows' => 4, 'placeholder' => 'Descreve o objetivo e as atividades']) ?>
            <div class="row g-3">
                <div class="col-md-6"><?= $form->field($model, 'category')->dropDownList(['Ambiente' => 'Ambiente', 'Social' => 'Social', 'Educação' => 'Educação']) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'location')->textInput(['placeholder' => 'Local do evento']) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'startAt')->input('datetime-local') ?></div>
                <div class="col-md-6"><?= $form->field($model, 'endAt')->input('datetime-local') ?></div>
                <div class="col-md-6"><?= $form->field($model, 'deadline')->input('date') ?></div>
                <div class="col-md-6"><?= $form->field($model, 'capacity')->input('number', ['min' => 1, 'placeholder' => '50']) ?></div>
            </div>
            <?= $form->field($model, 'skills')->textInput(['placeholder' => 'Ex.: Comunicação, Primeiros socorros']) ?>
            <hr>
            <div class="d-flex justify-content-between">
                <?= Html::a('Voltar', ['mine'], ['class' => 'btn btn-light']) ?>
                <?= Html::submitButton('Continuar', ['class' => 'btn btn-primary']) ?>
            </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>
```

**10.5** Criar `frontend/views/event/_shifts.php`. É parcial porque serve aqui e no separador Turnos.

```php
<?php

/** @var array $shifts */
/** @var frontend\models\ShiftForm $shiftForm */

use yii\bootstrap5\ActiveForm;
use yii\data\ArrayDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;
?>
<div class="vl-card overflow-hidden mb-3">
    <h2 class="p-3 mb-0">Turnos</h2>
    <?= GridView::widget([
        'dataProvider' => new ArrayDataProvider(['allModels' => $shifts]),
        'layout' => '{items}',
        'options' => ['class' => 'table-responsive'],
        'tableOptions' => ['class' => 'table vl-table mb-0'],
        'columns' => [
            ['attribute' => 'name', 'label' => 'Turno', 'enableSorting' => false],
            ['attribute' => 'time', 'label' => 'Horário', 'enableSorting' => false],
            ['attribute' => 'places', 'label' => 'Vagas', 'enableSorting' => false],
            ['label' => 'Ações', 'format' => 'raw', 'value' => function () {
                return Html::a('Remover', ['site/not-yet'], ['class' => 'btn btn-light btn-sm', 'data-method' => 'post']);
            }],
        ],
    ]) ?>
</div>

<div class="vl-card p-3">
    <h2>Adicionar turno</h2>
    <?php $form = ActiveForm::begin(['id' => 'shift-form']); ?>
        <div class="row g-3">
            <div class="col-md-4"><?= $form->field($shiftForm, 'name') ?></div>
            <div class="col-md-3"><?= $form->field($shiftForm, 'start')->input('time') ?></div>
            <div class="col-md-3"><?= $form->field($shiftForm, 'end')->input('time') ?></div>
            <div class="col-md-2"><?= $form->field($shiftForm, 'places')->input('number', ['min' => 1]) ?></div>
        </div>
        <?= Html::submitButton('Adicionar', ['class' => 'btn btn-primary']) ?>
    <?php ActiveForm::end(); ?>
</div>
```

**10.6** Criar `frontend/views/event/shifts.php`:

```php
<?php

/** @var yii\web\View $this */
/** @var array $shifts */
/** @var frontend\models\ShiftForm $shiftForm */

use yii\helpers\Html;

$this->title = 'Criar evento - Turnos';
?>
<div class="mx-auto" style="max-width: 50rem">
    <h1>Criar evento</h1>
    <?= $this->render('_steps', ['step' => 2]) ?>
    <?= $this->render('_shifts', ['shifts' => $shifts, 'shiftForm' => $shiftForm]) ?>
    <div class="d-flex justify-content-between mt-3">
        <?= Html::a('Voltar', ['create'], ['class' => 'btn btn-light']) ?>
        <?= Html::a('Continuar', ['publish'], ['class' => 'btn btn-primary']) ?>
    </div>
</div>
```

**10.7** Criar `frontend/views/event/publish.php`:

```php
<?php

/** @var yii\web\View $this */

use yii\helpers\Html;

$this->title = 'Criar evento - Publicar';
?>
<div class="mx-auto" style="max-width: 50rem">
    <h1>Criar evento</h1>
    <?= $this->render('_steps', ['step' => 3]) ?>
    <div class="vl-card p-4">
        <h2>Tudo pronto?</h2>
        <p class="text-secondary">Depois de publicado, o evento fica visível para todos.</p>
        <div class="d-flex justify-content-between">
            <?= Html::a('Voltar', ['shifts'], ['class' => 'btn btn-light']) ?>
            <?= Html::a('Publicar evento', ['site/not-yet'], ['class' => 'btn btn-primary', 'data-method' => 'post']) ?>
        </div>
    </div>
</div>
```

**Verificação:** "Criar evento" vazio e **Continuar** mostra os erros em português; preenchido, avança para os turnos.

---

#### Passo 11: gerir evento (separadores)

**11.1** Criar `frontend/views/event/manage.php`. É o cabeçalho comum; no fim desenha a parcial do separador escolhido (`_tab_` + nome). O controller só aceita os cinco nomes conhecidos.

```php
<?php

/** @var yii\web\View $this */
/** @var array $event */
/** @var string $tab */
/** @var frontend\models\ShiftForm|null $shiftForm */

use frontend\helpers\Ui;
use yii\helpers\Html;

$this->title = 'Gerir ' . $event['title'];
$tabs = ['resumo' => 'Resumo', 'turnos' => 'Turnos', 'candidaturas' => 'Candidaturas', 'presencas' => 'Presenças', 'relatorio' => 'Relatório'];
?>
<nav class="small mb-2">
    <?= Html::a('Os meus eventos', ['mine']) ?> <span class="text-secondary">&rsaquo; <?= Html::encode($event['title']) ?></span>
</nav>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1><?= Html::encode($event['title']) ?></h1>
        <span class="small text-secondary"><?= Html::encode($event['company']) ?> ·</span> <?= Ui::badge($event['status']) ?>
    </div>
    <div class="d-flex gap-2">
        <?= Html::a('Editar', ['create'], ['class' => 'btn btn-light']) ?>
        <?= Html::a('Cancelar', ['site/not-yet'], ['class' => 'btn btn-danger', 'data' => ['method' => 'post', 'confirm' => 'Cancelar o evento?']]) ?>
        <?= Html::a('Concluir', ['site/not-yet'], ['class' => 'btn btn-primary', 'data-method' => 'post']) ?>
    </div>
</div>

<ul class="nav vl-tabs mb-4">
    <?php foreach ($tabs as $value => $label): ?>
        <li class="nav-item">
            <?= Html::a($label, ['manage', 'id' => $event['id'], 'tab' => $value], ['class' => 'nav-link' . ($tab === $value ? ' active' : '')]) ?>
        </li>
    <?php endforeach ?>
</ul>

<?= $this->render('_tab_' . $tab, ['event' => $event, 'shiftForm' => $shiftForm]) ?>
```

**11.2** Criar `frontend/views/event/_tab_resumo.php`:

```php
<?php

/** @var array $event */

use frontend\helpers\Ui;
use frontend\models\SampleData;
?>
<div class="row row-cols-2 row-cols-lg-5 g-3">
    <?= Ui::stat('Data e hora', substr($event['date'], 0, 5), 'calendar') ?>
    <?= Ui::stat('Localização', $event['location'], 'geo-alt') ?>
    <?= Ui::stat('Capacidade', $event['places'], 'people') ?>
    <?= Ui::stat('Candidaturas', $event['applications'], 'clipboard') ?>
    <?= Ui::stat('Turnos', count(SampleData::shifts()), 'clock') ?>
</div>
```

**11.3** Criar `frontend/views/event/_tab_turnos.php`:

```php
<?php

/** @var frontend\models\ShiftForm $shiftForm */

use frontend\models\SampleData;
?>
<?= $this->render('_shifts', ['shifts' => SampleData::shifts(), 'shiftForm' => $shiftForm]) ?>
```

**11.4** Criar `frontend/views/event/_tab_candidaturas.php`. O botão "Decidir" abre a janela através dos atributos `data-bs-toggle` e `data-bs-target`, sem JavaScript nosso.

```php
<?php

/** @var yii\web\View $this */
/** @var array $event */

use frontend\helpers\Ui;
use frontend\models\SampleData;
use yii\data\ArrayDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;

$volunteers = SampleData::volunteers();
?>
<div class="vl-card overflow-hidden">
    <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="mb-0">Candidaturas</h2>
            <span class="small text-secondary">Analisa as candidaturas ao evento.</span>
        </div>
        <label class="small">Estado
            <?= Html::dropDownList('estado', null, ['Pendente' => 'Pendentes', 'Aprovada' => 'Aprovadas', 'Rejeitada' => 'Rejeitadas'],
                ['class' => 'form-select', 'prompt' => 'Todas']) ?>
        </label>
    </div>
    <?= GridView::widget([
        'dataProvider' => new ArrayDataProvider(['allModels' => $volunteers]),
        'layout' => '{items}',
        'options' => ['class' => 'table-responsive'],
        'tableOptions' => ['class' => 'table vl-table mb-0'],
        'columns' => [
            ['label' => 'Voluntário', 'format' => 'raw', 'value' => function ($v) {
                return Ui::avatar($v['name']) . ' <span class="ms-2">' . Html::encode($v['name']) . '</span>';
            }],
            ['attribute' => 'email', 'label' => 'Email', 'enableSorting' => false],
            ['attribute' => 'skills', 'label' => 'Competências', 'enableSorting' => false],
            ['label' => 'Estado', 'format' => 'raw', 'value' => function ($v) {
                return Ui::badge($v['status']);
            }],
            ['label' => 'Ações', 'format' => 'raw', 'value' => function () {
                return Html::button('Decidir', ['class' => 'btn btn-light btn-sm', 'data-bs-toggle' => 'modal', 'data-bs-target' => '#decide']);
            }],
        ],
    ]) ?>
</div>

<!-- Janela "Aprovar ou rejeitar" (modal do Bootstrap) -->
<div class="modal fade" id="decide" tabindex="-1" aria-labelledby="decide-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="decide-title">Aprovar ou rejeitar candidatura</h5>
                    <div class="small text-secondary">Confirma a decisão para esta candidatura.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div class="vl-card p-3 d-flex gap-3 align-items-center">
                    <span class="vl-icon"><i class="bi bi-calendar-event"></i></span>
                    <div>
                        <div class="fw-semibold"><?= Html::encode($volunteers[0]['name']) ?></div>
                        <div class="small text-secondary"><?= Html::encode($event['title']) ?> · <?= Html::encode($volunteers[0]['skills']) ?></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <?= Html::a('Rejeitar', ['site/not-yet'], ['class' => 'btn btn-danger', 'data-method' => 'post']) ?>
                <?= Html::a('Aprovar', ['site/not-yet'], ['class' => 'btn btn-primary', 'data-method' => 'post']) ?>
            </div>
        </div>
    </div>
</div>
```

**11.5** Criar `frontend/views/event/_tab_presencas.php`:

```php
<?php

/** @var yii\web\View $this */

use frontend\helpers\Ui;
use frontend\models\SampleData;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

$shiftNames = ArrayHelper::getColumn(SampleData::shifts(), 'name');
?>
<?= Html::beginForm(['site/not-yet'], 'post') ?>
<div class="vl-card">
    <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="mb-0">Presenças</h2>
            <span class="small text-secondary">As horas são registadas pelo coordenador.</span>
        </div>
        <label class="small">Turno
            <?= Html::dropDownList('shift', null, $shiftNames, ['class' => 'form-select']) ?>
        </label>
    </div>
    <div class="p-3">
        <span class="badge text-bg-light me-2 p-2">1 presente</span>
        <span class="badge text-bg-light p-2">4 horas totais</span>
        <?php foreach (SampleData::volunteers() as $i => $v): ?>
            <div class="vl-card p-3 my-3 d-flex flex-wrap align-items-center gap-3">
                <?= Ui::avatar($v['name']) ?>
                <div class="flex-grow-1">
                    <div class="fw-semibold"><?= Html::encode($v['name']) ?></div>
                    <div class="small text-secondary"><?= Html::encode($v['email']) ?></div>
                </div>
                <label><?= Html::checkbox("present[$i]", true, ['class' => 'form-check-input']) ?> Presente</label>
                <label class="small">Horas
                    <?= Html::input('number', "hours[$i]", $v['hours'], ['class' => 'form-control', 'min' => 0, 'step' => 0.5, 'style' => 'width: 7rem']) ?>
                </label>
            </div>
        <?php endforeach ?>
        <div class="text-end"><?= Html::submitButton('Confirmar presenças', ['class' => 'btn btn-primary']) ?></div>
    </div>
</div>
<?= Html::endForm() ?>
```

**11.6** Criar `frontend/views/event/_tab_relatorio.php`:

```php
<?php

/** @var yii\web\View $this */
/** @var array $event */

use frontend\helpers\Ui;
use frontend\models\SampleData;
use yii\data\ArrayDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;
?>
<div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
    <?= Ui::stat('Candidaturas', $event['applications'], 'clipboard') ?>
    <?= Ui::stat('Aprovadas', 38, 'check-circle') ?>
    <?= Ui::stat('Presenças', 35, 'person-check') ?>
    <?= Ui::stat('Horas', '124,5', 'clock') ?>
</div>
<div class="vl-card overflow-hidden mb-3">
    <h2 class="p-3 mb-0">Resumo por turno</h2>
    <?= GridView::widget([
        'dataProvider' => new ArrayDataProvider(['allModels' => SampleData::shifts()]),
        'layout' => '{items}',
        'options' => ['class' => 'table-responsive'],
        'tableOptions' => ['class' => 'table vl-table mb-0'],
        'columns' => [
            ['attribute' => 'name', 'label' => 'Turno', 'enableSorting' => false],
            ['attribute' => 'places', 'label' => 'Vagas', 'enableSorting' => false],
            ['attribute' => 'present', 'label' => 'Presenças', 'enableSorting' => false],
            ['attribute' => 'hours', 'label' => 'Horas', 'enableSorting' => false],
        ],
    ]) ?>
</div>
<div class="text-end"><?= Html::a('Voltar ao evento', ['manage', 'id' => $event['id']], ['class' => 'btn btn-light']) ?></div>
```

**Verificação:** em "Os meus eventos", **Gerir** abre os separadores; em Candidaturas, **Decidir** abre a janela.

---

#### Passo 12: perfil público da empresa

**12.1** Criar `frontend/views/company/view.php`. Reutiliza o cartão de evento do passo 2.

```php
<?php

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $events */

use common\widgets\Alert;
use frontend\helpers\Ui;
use yii\helpers\Html;
use yii\widgets\ListView;

$this->title = 'Associação Horizonte';
$this->params['fullWidth'] = true;
?>
<section class="vl-hero py-5">
    <div class="container d-flex flex-wrap align-items-center gap-4">
        <?= Ui::avatar('Associação Horizonte', 'vl-avatar-lg') ?>
        <div class="flex-grow-1">
            <h1 class="mb-1">Associação Horizonte</h1>
            <span class="small text-success"><i class="bi bi-patch-check"></i> Verificada</span>
        </div>
        <?php if (Yii::$app->session->get('role') === 'company'): ?>
            <?= Html::a('Editar perfil', ['update'], ['class' => 'btn btn-light']) ?>
        <?php endif ?>
    </div>
</section>

<div class="container py-4">
    <?= Alert::widget() ?>
    <div class="d-flex justify-content-between gap-3 border-bottom pb-4 mb-4">
        <div style="max-width: 45rem">
            <h2>Sobre</h2>
            <p class="text-secondary mb-2">A Associação Horizonte promove a inclusão social e o envolvimento da comunidade através de projetos de voluntariado.</p>
            <div class="small text-secondary">
                <span class="me-3"><i class="bi bi-globe"></i> www.horizonte.pt</span>
                <span><i class="bi bi-geo-alt"></i> Leiria</span>
            </div>
        </div>
        <div><?= Html::a('Website', 'https://www.horizonte.pt', ['class' => 'btn btn-light', 'target' => '_blank', 'rel' => 'noopener']) ?></div>
    </div>

    <h2>Eventos publicados</h2>
    <p class="text-secondary">Próximas oportunidades desta organização.</p>
    <?= ListView::widget([
        'dataProvider' => $events,
        'itemView' => '/event/_card',
        'layout' => '<div class="row g-4">{items}</div>',
        'itemOptions' => ['class' => 'col-md-6 col-lg-4'],
    ]) ?>
</div>
```

**12.2** Criar `frontend/views/company/update.php`:

```php
<?php

/** @var yii\web\View $this */
/** @var frontend\models\CompanyForm $model */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Editar perfil público';
?>
<div class="mx-auto" style="max-width: 57rem">
    <h1>Editar perfil público</h1>
    <p class="text-secondary">Atualiza a informação visível para os voluntários.</p>
    <div class="vl-card p-4">
        <?php $form = ActiveForm::begin(); ?>
            <?= $form->field($model, 'name') ?>
            <?= $form->field($model, 'description')->textarea(['rows' => 4, 'placeholder' => 'Descreve a organização']) ?>
            <?= $form->field($model, 'website') ?>
            <?= $form->field($model, 'location') ?>
            <div class="d-flex justify-content-end gap-2">
                <?= Html::a('Cancelar', ['view'], ['class' => 'btn btn-light']) ?>
                <?= Html::submitButton('Guardar alterações', ['class' => 'btn btn-primary']) ?>
            </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>
```

**Verificação:** "Perfil público" mostra o selo, o "Sobre" e os eventos; "Editar perfil" abre o formulário preenchido.

---

#### Fim: guardar o trabalho

```bash
cd ~/repo/VolLink
```
```bash
git add web Docs/diario-pair-programming.md
```
```bash
git commit -m "feat(frontend): add front-office screens with sample data"
```

#### O que fica para o guia seguinte

1. Base de dados, migrations e RBAC.
2. Registo e login verdadeiros, com confirmação de email; apagar "Ver como", `actionViewAs` e `actionNotYet`.
3. Trocar `SampleData` por ActiveRecord e `ActiveDataProvider`.
4. ACF em todos os controllers. **Até lá qualquer pessoa abre qualquer página.**
5. Testes. Os testes do template para login e registo vão falhar com os ecrãs novos; são reescritos nessa altura.

Ficam sem uso, por agora, as views antigas do template (`about`, `contact`, `resetPassword`, `requestPasswordResetToken`, `resendVerificationEmail`).

**Testado pelo assistente:** os passos 1 a 12 aplicados por ordem numa cópia temporária do projeto, com os endereços de cada passo a responder sem erros; os ecrãs principais comparados com os mockups no browser. Os comandos git dos passos 0 e final não foram executados. O projeto real não foi alterado.

## Entrada 13 — 2027-01-01 11:41 — Back-office com AdminLTE e as ferramentas do Yii2

### O que vamos ter no fim

Os 5 ecrãs de `Docs/Mockups/Backoffice/`, com AdminLTE:

| Mockup | Endereço (`http://localhost:8010/index.php?r=...`) | Dados |
|---|---|---|
| Backoffice_login | `site/login` | conta real, na base de dados |
| Backoffice_dashboard | `site/index` | exemplo |
| Backoffice_users | `user/index` | reais, na base de dados |
| Backoffice_empresas | `company/index` | exemplo |
| Backoffice_eventos | `event/index` | exemplo |

Ferramentas do Yii2 que vais exercitar: `migrate`, `migrate/create`, `migrate/history`, `migrate/redo`, `migrate/down`, um comando de consola teu, o **Gii Controller Generator** e o **Gii CRUD Generator** (matéria: Plataformas 03, 06 e 07).

**Como trabalhar:** faz os passos por ordem, verifica no fim de cada um e só depois avança. Quando um bloco tem por cima o caminho de um ficheiro, é o **ficheiro inteiro**: cria-o, ou apaga o que lá está, e escreve. Quando a frase começa por "Em `ficheiro`", mudas **só** o que ela indica.

---

### Passo 0 — Ramo novo e reparar o `vendor`

```bash
cd ~/repo/VolLink
```

```bash
git switch -c feat/backoffice
```

Há um problema no teu projeto: **as pastas `dist` desapareceram de dentro do `web/vendor`** (jQuery e Inputmask, por exemplo). Sem elas, as páginas com jQuery dão o erro `The file or directory to be published does not exist: .../vendor/bower-asset/jquery/dist`. Aconteceu na cópia que usei para testar; o front deve dar o mesmo erro. Não sei o que as apagou (se usaste alguma ferramenta de limpeza de disco, é a suspeita). O `vendor` não está no Git, por isso basta reinstalar:

```bash
cd ~/repo/VolLink/web
```

```bash
cleanserve composer reinstall '*'
```

**Verificar:** `ls vendor/bower-asset/jquery/dist` mostra `jquery.js`.

---

### Passo 1 — Instalar o AdminLTE

```bash
cleanserve composer require hail812/yii2-adminlte3
```

É o pacote que o teu documento de especificação pede (RNF-15). Traz o AdminLTE 3, o Bootstrap 4 e widgets (`Menu`, `InfoBox`, `FlashAlert`). O front continua em Bootstrap 5; são aplicações separadas.

O Composer pode avisar de 2 vulnerabilidades em `egulias/email-validator`. Não vêm do AdminLTE: é uma dependência do envio de email que o projeto já tinha. Antes da entrega, experimenta `cleanserve composer update egulias/email-validator`.

**Verificar:** existe a pasta `web/vendor/hail812/yii2-adminlte3`.

---

### Passo 2 — Base de dados e primeira migration

Vamos usar o MySQL que já tens no Docker, com uma base **nova** chamada `vollink` (não mexe nas outras). Se o contentor estiver parado: `docker start cleanserve-vollink-web-mysql-1`.

```bash
docker exec cleanserve-vollink-web-mysql-1 sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "CREATE DATABASE vollink CHARACTER SET utf8mb4"'
```

Para veres a palavra-passe do root (não a escrevas no diário nem no Git):

```bash
docker exec cleanserve-vollink-web-mysql-1 printenv MYSQL_ROOT_PASSWORD
```

Em `web/common/config/main-local.php`, altera **só** o bloco `db`:

```php
        'db' => [
            'class' => \yii\db\Connection::class,
            'dsn' => 'mysql:host=127.0.0.1;dbname=vollink',
            'username' => 'root',
            'password' => 'A_PALAVRA_PASSE_QUE_VISTE',
            'charset' => 'utf8mb4',
        ],
```

`127.0.0.1` e não `localhost`: com `localhost` o PHP procura um socket local, e o MySQL está no Docker. O ficheiro `main-local.php` não vai para o Git.

Agora aplica as migrations que o template já traz (em `console/migrations/`), respondendo `yes`:

```bash
cleanserve php yii migrate
```

**Verificar:** aparece `2 migrations were applied`. Foram criadas as tabelas `user` e `migration` (esta regista o que já foi aplicado).

---

### Passo 3 — Comando de consola para criar o administrador

Não há registo no back-office e a palavra-passe não deve ir para o Git. Por isso fazemos um comando.

`web/console/controllers/AdminController.php`

```php
<?php

declare(strict_types=1);

namespace console\controllers;

use common\models\User;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Contas de administrador do back-office.
 */
class AdminController extends Controller
{
    /**
     * Cria uma conta de administrador.
     * Uso: php yii admin/create admin@vollink.pt "palavra-passe"
     */
    public function actionCreate(string $email, string $password): int
    {
        if (strlen($password) < 8 || User::find()->where(['email' => $email])->exists()) {
            $this->stderr("Palavra-passe com menos de 8 caracteres ou email já usado.\n");
            return ExitCode::DATAERR;
        }

        $user = new User();
        $user->username = $email; // o login do template procura pelo username
        $user->email = $email;
        $user->status = User::STATUS_ACTIVE;
        $user->setPassword($password);
        $user->generateAuthKey();
        $user->save(false);

        $this->stdout("Conta criada: $email\n");
        return ExitCode::OK;
    }
}
```

Usa o teu email e uma palavra-passe de desenvolvimento com 8 ou mais caracteres (fica no histórico do terminal):

```bash
cleanserve php yii admin/create admin@vollink.pt "ESCOLHE_UMA"
```

**Verificar:** aparece `Conta criada: admin@vollink.pt`.

---

### Passo 4 — Layout AdminLTE e login

`web/backend/assets/AppAsset.php`

```php
<?php

declare(strict_types=1);

namespace backend\assets;

use hail812\adminlte3\assets\AdminLteAsset;
use hail812\adminlte3\assets\FontAwesomeAsset;
use yii\web\AssetBundle;

class AppAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap',
        'css/site.css',
    ];
    public $depends = [
        FontAwesomeAsset::class,
        AdminLteAsset::class,
    ];
}
```

`web/backend/web/css/site.css`

```css
/* Cores do VolLink por cima do AdminLTE */
body { font-family: 'Inter', sans-serif; }
a, .text-teal-vl { color: #0f766e; }
.btn-teal { background: #0f766e; border-color: #0f766e; color: #fff; }
.btn-teal:hover { background: #0b5e58; color: #fff; }
.content-wrapper { background: #f8fafc; }

/* Barra lateral */
.main-sidebar { box-shadow: 1px 0 0 #e2e8f0; }
.main-sidebar .brand-link { border-bottom: 0; }
.sidebar-light-teal .nav-sidebar > .nav-item > .nav-link.active {
    background: #ccfbf1;
    color: #0f766e;
    box-shadow: none;
}
.vl-sidebar-user { position: absolute; bottom: 0; left: 0; right: 0; border-top: 1px solid #e2e8f0; }

/* Etiquetas e avatares */
.vl-avatar {
    display: inline-flex; align-items: center; justify-content: center;
    width: 36px; height: 36px; border-radius: 50%; flex-shrink: 0;
    background: #ccfbf1; color: #0f766e; font-size: 13px; font-weight: 600;
}
.vl-badge { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.vl-green { background: #dcfce7; color: #15803d; }
.vl-amber { background: #fef3c7; color: #b45309; }
.vl-red   { background: #fee2e2; color: #b91c1c; }
.vl-blue  { background: #e0f2fe; color: #0369a1; }
.vl-gray  { background: #f1f5f9; color: #475569; }

/* Cartões de números: ícone à direita, como no mockup */
.vl-stat { flex-direction: row-reverse; }
.vl-stat .info-box-number { font-size: 28px; }
.vl-stat .info-box-icon { width: 44px; height: 44px; font-size: 16px; }

/* Tabelas */
.card .table td { vertical-align: middle; }
.card .summary { padding: 12px 16px; color: #64748b; font-size: 13px; }
.card .pagination { padding: 0 16px; }

/* Painel de detalhe que abre à direita (modal do Bootstrap) */
.vl-drawer .modal-dialog { position: fixed; top: 0; right: 0; width: 480px; max-width: 100%; height: 100%; margin: 0; }
.vl-drawer .modal-content { height: 100%; border: 0; border-radius: 0; }
.vl-drawer .modal-body { overflow-y: auto; }
.vl-detail th { color: #64748b; font-weight: 400; width: 40%; }

/* Login dividido em dois */
.vl-login { display: flex; min-height: 100vh; }
.vl-login-brand {
    flex: 3; display: flex; flex-direction: column; justify-content: space-between;
    padding: 60px; background: #0f766e; color: #fff;
}
.vl-login-brand h1 { font-size: 48px; }
.vl-login-form { flex: 2; display: flex; align-items: center; justify-content: center; padding: 24px; background: #f8fafc; }
.vl-login-form .card { width: 100%; max-width: 440px; }
.vl-tag { border: 1px solid rgba(255, 255, 255, .5); border-radius: 6px; padding: 2px 10px; font-size: 13px; }
@media (max-width: 768px) { .vl-login-brand { display: none; } }
```

Cria a pasta `web/backend/helpers/` e o ficheiro `web/backend/helpers/Ui.php`:

```php
<?php

declare(strict_types=1);

namespace backend\helpers;

use yii\helpers\Html;

// Código que se repete no back-office
class Ui
{
    /** Etiqueta colorida de um estado. */
    public static function badge(string $status): string
    {
        $colors = [
            'Ativo' => 'green', 'Publicado' => 'green', 'APPROVED' => 'green',
            'PENDING' => 'amber',
            'Cancelado' => 'red', 'REJECTED' => 'red', 'SUSPENDED' => 'red',
            'Concluído' => 'blue',
        ];
        return Html::tag('span', '&bull; ' . Html::encode($status), ['class' => 'vl-badge vl-' . ($colors[$status] ?? 'gray')]);
    }

    /** "Ana Silva" -> círculo com "AS" */
    public static function avatar(string $name): string
    {
        $words = explode(' ', $name);
        $initials = mb_substr($words[0], 0, 1) . mb_substr($words[1] ?? '', 0, 1);
        return Html::tag('span', Html::encode(mb_strtoupper($initials)), ['class' => 'vl-avatar mr-2']);
    }

    /** Avatar seguido do nome, para as tabelas. */
    public static function person(string $name): string
    {
        return self::avatar($name) . Html::encode($name);
    }
}
```

`web/backend/views/layouts/main.php` (o menu lateral é o widget `Menu` do AdminLTE)

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use backend\helpers\Ui;
use hail812\adminlte\widgets\FlashAlert;
use hail812\adminlte\widgets\Menu;
use yii\helpers\Html;

AppAsset::register($this);
$this->registerCsrfMetaTags();

$controller = $this->context->id;
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($this->title) ?> · VolLink Back-office</title>
    <?php $this->head() ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<?php $this->beginBody() ?>
<div class="wrapper">

    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <a class="nav-link d-lg-none" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
        <div class="px-2">
            <h1 class="h5 font-weight-bold mb-0"><?= Html::encode($this->title) ?></h1>
            <small class="text-muted"><?= Html::encode($this->params['subtitle'] ?? '') ?></small>
        </div>
        <div class="ml-auto d-flex align-items-center">
            <?= Ui::avatar('Sys Admin') ?>
            <div class="small d-none d-sm-block">
                <div class="font-weight-bold">Sys Admin</div>
                <div class="text-muted">Administrador</div>
            </div>
        </div>
    </nav>

    <aside class="main-sidebar sidebar-light-teal">
        <a href="<?= Yii::$app->homeUrl ?>" class="brand-link">
            <span class="brand-text font-weight-bold text-teal-vl ml-2">VolLink <small class="text-muted">Back-office</small></span>
        </a>
        <div class="sidebar">
            <nav class="mt-2">
                <?= Menu::widget([
                    'items' => [
                        ['label' => 'Dashboard', 'icon' => 'th-large', 'url' => ['/site/index'], 'active' => $controller === 'site'],
                        ['label' => 'Utilizadores', 'icon' => 'users', 'url' => ['/user/index'], 'active' => $controller === 'user'],
                        ['label' => 'Empresas', 'icon' => 'building', 'url' => ['/company/index'], 'active' => $controller === 'company'],
                        ['label' => 'Eventos', 'icon' => 'calendar-alt', 'url' => ['/event/index'], 'active' => $controller === 'event'],
                    ],
                ]) ?>
            </nav>
        </div>
        <div class="vl-sidebar-user d-flex align-items-center p-3">
            <?= Ui::avatar('Sys Admin') ?>
            <div class="small">
                <div class="font-weight-bold">Sys Admin</div>
                <?= Html::a('Sair', ['/site/logout'], ['data-method' => 'post', 'class' => 'text-muted']) ?>
            </div>
        </div>
    </aside>

    <div class="content-wrapper">
        <section class="content pt-3">
            <div class="container-fluid">
                <?= FlashAlert::widget() ?>
                <?= $content ?>
            </div>
        </section>
    </div>

</div>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage();
```

`web/backend/views/layouts/blank.php` (usado pelo login)

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use yii\helpers\Html;

AppAsset::register($this);
$this->registerCsrfMetaTags();
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($this->title) ?> · VolLink</title>
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>
<?= $content ?>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage();
```

Apaga os três ficheiros do layout antigo, que deixam de ser usados:

```bash
rm backend/views/layouts/_head.php backend/views/layouts/_header.php backend/views/layouts/_footer.php
```

`web/backend/views/site/login.php`

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\LoginForm $model */

use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

$this->title = 'Entrar no back-office';

$eye = '<div class="input-group-append"><button type="button" class="btn btn-outline-secondary" id="toggle-password"'
    . ' aria-label="Mostrar palavra-passe"><i class="fas fa-eye"></i></button></div>';

$this->registerJs(<<<JS
$('#toggle-password').on('click', function () {
    const input = $('#loginform-password');
    input.attr('type', input.attr('type') === 'password' ? 'text' : 'password');
});
JS);
?>
<div class="vl-login">
    <div class="vl-login-brand">
        <div class="d-flex align-items-center">
            <span class="h3 font-weight-bold mb-0">VolLink</span>
            <span class="vl-tag ml-3">Back-office</span>
        </div>
        <div>
            <h1 class="font-weight-bold">Gestão de voluntariado</h1>
            <p class="lead">Acesso reservado à equipa de administração.</p>
        </div>
        <small>VolLink · Back-office · <?= date('Y') ?></small>
    </div>

    <div class="vl-login-form">
        <div class="card">
            <div class="card-body p-5">
                <h2 class="h4 font-weight-bold"><?= Html::encode($this->title) ?></h2>
                <p class="text-muted">Use a conta de SysAdmin.</p>

                <?php $form = ActiveForm::begin(['id' => 'login-form']) ?>

                <?= $form->field($model, 'username')->input('email', ['placeholder' => 'admin@vollink.pt', 'autofocus' => true]) ?>

                <?= $form->field($model, 'password', [
                    'template' => '{label}<div class="input-group">{input}' . $eye . '</div>{error}',
                    'errorOptions' => ['class' => 'invalid-feedback d-block'],
                ])->passwordInput(['placeholder' => 'Introduza a palavra-passe']) ?>

                <?= Html::submitButton('Entrar', ['class' => 'btn btn-teal btn-block btn-lg']) ?>

                <?php ActiveForm::end() ?>

                <p class="text-muted text-center small mt-4 mb-0">
                    <i class="fas fa-shield-alt mr-1"></i> Acesso monitorizado.
                </p>
            </div>
        </div>
    </div>
</div>
```

Em `web/common/models/LoginForm.php` faz duas alterações. Acrescenta este método antes de `validatePassword()`:

```php
    public function attributeLabels(): array
    {
        return [
            'username' => 'Email',
            'password' => 'Palavra-passe',
        ];
    }
```

E em `validatePassword()` troca `'Incorrect username or password.'` por `'Email ou palavra-passe incorretos.'`.

O campo continua a chamar-se `username`: o nosso comando gravou o email como username, por isso o login do template funciona sem mais mudanças.

Liga o servidor do back num terminal à parte e deixa-o aberto:

```bash
cd ~/repo/VolLink/web/backend
```

```bash
cleanserve up --port 8010 --http-only
```

**Verificar:** http://localhost:8010 mostra o login dividido em verde e branco. Entra com a conta do passo 3: aparece o menu lateral (o conteúdo do dashboard ainda é o antigo). Os links Utilizadores, Empresas e Eventos dão 404 até os criarmos.

---

### Passo 5 — Dashboard

Os dados de empresas e eventos ainda não têm tabelas, por isso ficam numa classe de exemplo.

`web/backend/models/SampleData.php` (cria a pasta `models`, se não existir)

```php
<?php

declare(strict_types=1);

namespace backend\models;

/**
 * Dados de exemplo das empresas e dos eventos, até existirem as tabelas.
 */
class SampleData
{
    public static function companies(): array
    {
        $rows = [
            [1, 'Associação Horizonte', 'geral@horizonte.pt', '21/06/2025', 'APPROVED', 'www.horizonte.pt', 'Leiria', 'Associação de apoio à comunidade.'],
            [2, 'Câmara Municipal de Leiria', 'voluntariado@cm-leiria.pt', '16/11/2026', 'PENDING', 'www.cm-leiria.pt', 'Leiria', 'Entidade municipal responsável por iniciativas locais de voluntariado.'],
            [3, 'Grupo Sol', 'social@gruposol.pt', '18/11/2026', 'PENDING', 'www.gruposol.pt', 'Marinha Grande', 'Grupo empresarial com programa de responsabilidade social.'],
            [4, 'Refood Leiria', 'leiria@re-food.org', '02/10/2026', 'REJECTED', 'www.re-food.org', 'Leiria', 'Recolha e distribuição de excedentes alimentares.'],
            [5, 'Verde Futuro', 'geral@verdefuturo.pt', '11/09/2026', 'SUSPENDED', 'www.verdefuturo.pt', 'Pombal', 'Associação ambiental.'],
        ];
        $keys = ['id', 'name', 'email', 'date', 'status', 'website', 'location', 'description'];

        return array_map(fn (array $row) => array_combine($keys, $row), $rows);
    }

    public static function events(): array
    {
        $rows = [
            [1, 'Limpeza da praia', 'Associação Horizonte', 'Publicado', '24/11/2026'],
            [2, 'Banco alimentar', 'Câmara Municipal de Leiria', 'Rascunho', '28/11/2026'],
            [3, 'Plantação de árvores', 'Grupo Sol', 'Cancelado', '02/12/2026'],
            [4, 'Apoio a idosos', 'Associação Horizonte', 'Concluído', '10/11/2026'],
            [5, 'Recolha de roupa', 'Refood Leiria', 'Arquivado', '05/10/2026'],
            [6, 'Workshop de CV', 'Câmara Municipal de Leiria', 'Publicado', '12/12/2026'],
        ];
        $keys = ['id', 'title', 'company', 'status', 'date'];

        return array_map(fn (array $row) => array_combine($keys, $row), $rows);
    }
}
```

`web/backend/controllers/SiteController.php`

```php
<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\SampleData;
use common\models\LoginForm;
use Yii;
use yii\data\ArrayDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ErrorAction;
use yii\web\Response;

/**
 * Site controller
 */
class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['login', 'error'],
                        'allow' => true,
                    ],
                    [
                        'actions' => ['logout', 'index', 'not-yet'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                    'not-yet' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
                // quem não fez login não vê o menu do back-office
                'layout' => Yii::$app->user->isGuest ? 'blank' : 'main',
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex(): string
    {
        $pending = array_filter(SampleData::companies(), fn (array $c) => $c['status'] === 'PENDING');

        return $this->render('index', [
            'companies' => new ArrayDataProvider(['allModels' => array_values($pending)]),
            'events' => new ArrayDataProvider(['allModels' => array_slice(SampleData::events(), 0, 3)]),
        ]);
    }

    /**
     * Botões que só vão funcionar com a base de dados.
     */
    public function actionNotYet(): Response
    {
        Yii::$app->session->setFlash('info', 'Disponível depois de criarmos as tabelas.');

        return $this->redirect(Yii::$app->request->referrer ?: ['site/index']);
    }

    /**
     * Login action.
     *
     * @return string|Response
     */
    public function actionLogin(): string|Response
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $this->layout = 'blank';

        $model = new LoginForm();
        $model->rememberMe = false;
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';

        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout(): Response
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }
}
```

O que mudou em relação ao template: os dados do dashboard, a action `not-yet` (para os botões que ainda não fazem nada), o login sem "lembrar-me" e a página de erro sem menu para quem não fez login.

`web/backend/views/site/index.php` (widgets `InfoBox` e `GridView`)

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $companies */
/** @var yii\data\ArrayDataProvider $events */

use backend\helpers\Ui;
use hail812\adminlte\widgets\InfoBox;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = 'Dashboard';
$this->params['subtitle'] = 'Visão geral da plataforma';

// [texto, número, ícone, cor]
$stats = [
    ['Utilizadores', '128', 'fas fa-users', 'teal'],
    ['Empresas pendentes', '6', 'fas fa-clipboard-list', 'warning'],
    ['Eventos publicados', '24', 'fas fa-calendar-check', 'teal'],
    ['Candidaturas', '312', 'fas fa-check-square', 'teal'],
];
?>
<div class="row">
    <?php foreach ($stats as [$text, $number, $icon, $color]) : ?>
        <div class="col-md-6 col-xl-3">
            <?= InfoBox::widget([
                'text' => $text,
                'number' => $number,
                'icon' => $icon,
                'iconTheme' => $color,
                'options' => ['class' => 'info-box vl-stat'],
            ]) ?>
        </div>
    <?php endforeach ?>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center">
        <h3 class="card-title">Empresas pendentes</h3>
        <?= Html::a('Ver todas <i class="fas fa-arrow-right"></i>', ['company/index'], ['class' => 'ml-auto']) ?>
    </div>
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $companies,
            'summary' => '',
            'tableOptions' => ['class' => 'table mb-0'],
            'columns' => [
                ['label' => 'Empresa', 'format' => 'raw', 'value' => fn ($m) => Ui::person($m['name'])],
                ['label' => 'Email', 'value' => 'email'],
                ['label' => 'Data', 'value' => 'date'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn ($m) => Ui::badge($m['status'])],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn ($m) => Html::a('Validar', ['company/index', 'q' => $m['name']], ['class' => 'btn btn-outline-secondary btn-sm']),
                ],
            ],
        ]) ?>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center">
        <h3 class="card-title">Eventos recentes</h3>
        <?= Html::a('Ver todos <i class="fas fa-arrow-right"></i>', ['event/index'], ['class' => 'ml-auto']) ?>
    </div>
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $events,
            'summary' => '',
            'tableOptions' => ['class' => 'table mb-0'],
            'columns' => [
                ['label' => 'Evento', 'value' => 'title'],
                ['label' => 'Empresa', 'value' => 'company'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn ($m) => Ui::badge($m['status'])],
                ['label' => 'Data', 'value' => 'date'],
                ['label' => 'Ação', 'format' => 'raw', 'value' => fn ($m) => Html::a('Ver', ['event/index', 'q' => $m['title']])],
            ],
        ]) ?>
    </div>
</div>
```

**Verificar:** o dashboard mostra os 4 cartões e as 2 tabelas.

---

### Passo 6 — Ligar o template AdminLTE ao Gii

O Gii é o gerador de código do Yii2 e já está ativo em desenvolvimento.

Em `web/backend/config/main-local.php`, troca **só** o bloco `$config['modules']['gii']` por este:

```php
    $config['modules']['gii'] = [
        'class' => \yii\gii\Module::class,
        'generators' => [
            'crud' => [
                'class' => \yii\gii\generators\crud\Generator::class,
                'templates' => [
                    'adminlte' => '@vendor/hail812/yii2-adminlte3/src/gii/generators/crud/default',
                ],
            ],
        ],
    ];
```

> **Acrescentado em 2027-01-01 23:14 — importante: não apagar a chave secreta.**
> O bloco acima substitui o `$config['modules']['gii']` que está **dentro** do `if (YII_ENV_DEV)`.
> Não pode tomar o lugar do `$config = [...]` do topo: é lá que está a `cookieValidationKey`. Sem ela aparece
> `yii\web\Request::cookieValidationKey must be configured with a secret key`.

Para gerar uma chave:

```bash
openssl rand -hex 16
```

O ficheiro `web/backend/config/main-local.php` completo fica assim (a chave verdadeira não vai para o diário nem para o Git):

```php
<?php

declare(strict_types=1);

$config = [
    'components' => [
        'request' => [
            'cookieValidationKey' => 'COLA_AQUI_A_CHAVE',
        ],
    ],
];

if (YII_ENV_DEV) {
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => \yii\gii\Module::class,
        'generators' => [
            'crud' => [
                'class' => \yii\gii\generators\crud\Generator::class,
                'templates' => [
                    'adminlte' => '@vendor/hail812/yii2-adminlte3/src/gii/generators/crud/default',
                ],
            ],
        ],
    ];
}

return $config;
```

**Verificar:** http://localhost:8010/index.php?r=gii abre a página "yii code generator" com 6 geradores (a Ficha 3 pede para os saberes explicar).

---

### Passo 7 — Empresas, com o Controller Generator

1. No Gii, abre **Controller Generator**.
2. **Controller Class:** `backend\controllers\CompanyController`
3. **Action IDs:** `index` (já lá está).
4. Carrega em **Preview**: mostra `controllers/CompanyController.php` e `views/company/index.php`.
5. Carrega em **Generate**.

Abre os dois ficheiros e lê o que foi gerado. Repara: o controlador **não tem controlo de acesso**, qualquer pessoa lhe chegava pelo URL. O Gii é só o início. Substitui o conteúdo dos dois.

`web/backend/controllers/CompanyController.php`

```php
<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\SampleData;
use Yii;
use yii\data\ArrayDataProvider;
use yii\filters\AccessControl;
use yii\web\Controller;

class CompanyController extends Controller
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
        ];
    }

    public function actionIndex(): string
    {
        $q = trim((string) Yii::$app->request->get('q', ''));
        $status = (string) Yii::$app->request->get('status', '');

        $companies = array_filter(SampleData::companies(), function (array $c) use ($q, $status) {
            return ($q === '' || mb_stripos($c['name'] . ' ' . $c['email'], $q) !== false)
                && ($status === '' || $c['status'] === $status);
        });

        return $this->render('index', [
            'dataProvider' => new ArrayDataProvider([
                'allModels' => array_values($companies),
                'pagination' => ['pageSize' => 10],
            ]),
            'q' => $q,
            'status' => $status,
        ]);
    }
}
```

Cria o painel que abre à direita. É um `modal` do Bootstrap posicionado de lado, partilhado pelos três ecrãs.

`web/backend/views/layouts/_drawer.php`

```php
<?php

declare(strict_types=1);

/** Painel de detalhe que abre à direita. */
/** @var string $id */
/** @var string $header HTML do cabeçalho */
/** @var string $body HTML do conteúdo */
/** @var string $footer HTML dos botões */
?>
<div class="modal fade vl-drawer" id="<?= $id ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <?= $header ?>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">&times;</button>
            </div>
            <div class="modal-body"><?= $body ?></div>
            <div class="modal-footer"><?= $footer ?></div>
        </div>
    </div>
</div>
```

`web/backend/views/company/index.php` (`GridView` na lista, `DetailView` no painel)

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */
/** @var string $q */
/** @var string $status */

use backend\helpers\Ui;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Empresas';
$this->params['subtitle'] = 'Validar organizações e consultar contas';

$states = ['PENDING' => 'PENDING', 'APPROVED' => 'APPROVED', 'REJECTED' => 'REJECTED', 'SUSPENDED' => 'SUSPENDED'];
?>
<div class="card">
    <div class="card-body">
        <?= Html::beginForm(['company/index'], 'get', ['class' => 'form-row']) ?>
        <div class="col-md-8">
            <?= Html::textInput('q', $q, ['class' => 'form-control', 'placeholder' => 'Pesquisar empresa ou email']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::dropDownList('status', $status, $states, ['class' => 'form-control', 'prompt' => 'Todos']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-teal btn-block']) ?>
        </div>
        <?= Html::endForm() ?>
    </div>
</div>

<div class="card">
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'layout' => "{items}\n{summary}\n{pager}",
            'summary' => 'A mostrar {begin}–{end} de {totalCount}',
            'emptyText' => 'Nenhuma empresa encontrada.',
            'tableOptions' => ['class' => 'table table-hover mb-0'],
            'pager' => ['class' => LinkPager::class],
            'columns' => [
                ['label' => 'Empresa', 'format' => 'raw', 'value' => fn ($m) => Ui::person($m['name'])],
                ['label' => 'Email', 'value' => 'email'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn ($m) => Ui::badge($m['status'])],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn ($m) => Html::button('Ver', [
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data' => ['toggle' => 'modal', 'target' => '#company-' . $m['id']],
                    ]),
                ],
            ],
        ]) ?>
    </div>
</div>

<?php foreach ($dataProvider->getModels() as $company) : ?>
    <?= $this->render('//layouts/_drawer', [
        'id' => 'company-' . $company['id'],
        'header' => Ui::avatar($company['name'])
            . '<div class="mr-auto ml-2"><h5 class="mb-1">' . Html::encode($company['name']) . '</h5>'
            . Ui::badge($company['status'])
            . '<div class="small text-muted">' . Html::encode($company['email']) . '</div></div>',
        'body' => '<h6 class="font-weight-bold">Informação da empresa</h6>'
            . '<p class="text-muted">' . Html::encode($company['description']) . '</p>'
            . DetailView::widget([
                'model' => $company,
                'options' => ['class' => 'table vl-detail'],
                'attributes' => [
                    ['label' => 'Website', 'format' => 'raw', 'value' => Html::a(Html::encode($company['website']), 'https://' . $company['website'], ['target' => '_blank', 'rel' => 'noopener'])],
                    ['label' => 'Localização', 'value' => $company['location']],
                    ['label' => 'Data de registo', 'value' => $company['date']],
                    ['label' => 'Estado', 'format' => 'raw', 'value' => Ui::badge($company['status'])],
                ],
            ]),
        'footer' => Html::a('Rejeitar', ['site/not-yet'], ['class' => 'btn btn-danger', 'data' => ['method' => 'post']])
            . Html::a('Validar', ['site/not-yet'], ['class' => 'btn btn-teal', 'data' => ['method' => 'post']]),
    ]) ?>
<?php endforeach ?>
```

**Verificar:** `company/index` mostra 5 empresas; "Ver" abre o painel; "Validar" mostra o aviso azul; a pesquisa e o filtro funcionam.

---

### Passo 8 — Eventos, também com o Controller Generator

Repete o passo 7 com **Controller Class** `backend\controllers\EventController`. Depois substitui o conteúdo.

`web/backend/controllers/EventController.php`

```php
<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\SampleData;
use Yii;
use yii\data\ArrayDataProvider;
use yii\filters\AccessControl;
use yii\web\Controller;

class EventController extends Controller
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
        ];
    }

    public function actionIndex(): string
    {
        $q = trim((string) Yii::$app->request->get('q', ''));
        $status = (string) Yii::$app->request->get('status', '');

        $events = array_filter(SampleData::events(), function (array $e) use ($q, $status) {
            return ($q === '' || mb_stripos($e['title'], $q) !== false)
                && ($status === '' || $e['status'] === $status);
        });

        return $this->render('index', [
            'dataProvider' => new ArrayDataProvider([
                'allModels' => array_values($events),
                'pagination' => ['pageSize' => 10],
            ]),
            'q' => $q,
            'status' => $status,
        ]);
    }
}
```

`web/backend/views/event/index.php`

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */
/** @var string $q */
/** @var string $status */

use backend\helpers\Ui;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Eventos';
$this->params['subtitle'] = 'Consultar e moderar eventos da plataforma';

$names = ['Publicado', 'Rascunho', 'Cancelado', 'Concluído', 'Arquivado'];
$states = array_combine($names, $names);
?>
<div class="card">
    <div class="card-body">
        <?= Html::beginForm(['event/index'], 'get', ['class' => 'form-row']) ?>
        <div class="col-md-8">
            <?= Html::textInput('q', $q, ['class' => 'form-control', 'placeholder' => 'Pesquisar evento']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::dropDownList('status', $status, $states, ['class' => 'form-control', 'prompt' => 'Todos']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-teal btn-block']) ?>
        </div>
        <?= Html::endForm() ?>
    </div>
</div>

<div class="card">
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'layout' => "{items}\n{summary}\n{pager}",
            'summary' => 'A mostrar {begin}–{end} de {totalCount}',
            'emptyText' => 'Nenhum evento encontrado.',
            'tableOptions' => ['class' => 'table table-hover mb-0'],
            'pager' => ['class' => LinkPager::class],
            'columns' => [
                ['label' => 'Evento', 'value' => 'title'],
                ['label' => 'Empresa', 'value' => 'company'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn ($m) => Ui::badge($m['status'])],
                ['label' => 'Data', 'value' => 'date'],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn ($m) => Html::button('Ver', [
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data' => ['toggle' => 'modal', 'target' => '#event-' . $m['id']],
                    ]),
                ],
            ],
        ]) ?>
    </div>
</div>

<?php foreach ($dataProvider->getModels() as $event) : ?>
    <?= $this->render('//layouts/_drawer', [
        'id' => 'event-' . $event['id'],
        'header' => '<div class="mr-auto"><h5 class="mb-0">' . Html::encode($event['title']) . ' ' . Ui::badge($event['status']) . '</h5>'
            . '<small class="text-muted">' . Html::encode($event['company']) . '</small></div>',
        'body' => '<h6 class="font-weight-bold">Descrição</h6>'
            . '<p class="text-muted">Atividade de voluntariado aberta à comunidade, organizada por '
            . Html::encode($event['company']) . '.</p>'
            . DetailView::widget([
                'model' => $event,
                'options' => ['class' => 'table vl-detail'],
                'attributes' => [
                    ['label' => 'Categoria', 'value' => 'Apoio comunitário'],
                    ['label' => 'Localização', 'value' => 'Leiria'],
                    ['label' => 'Início', 'value' => $event['date'] . ', 09:00'],
                    ['label' => 'Fim', 'value' => $event['date'] . ', 13:00'],
                    ['label' => 'Prazo de candidatura', 'value' => '22/11/2026'],
                    ['label' => 'Capacidade', 'value' => '50 voluntários'],
                    ['label' => 'Candidaturas', 'value' => '42'],
                ],
            ])
            . '<h6 class="font-weight-bold">Turnos</h6>'
            . '<div class="border rounded p-3 d-flex justify-content-between align-items-center">'
            . '<div><strong>Turno da manhã</strong><div class="small text-muted">09:00 — 13:00</div></div>'
            . '<span class="small text-muted">24 vagas</span></div>',
        'footer' => Html::a('Arquivar evento', ['site/not-yet'], ['class' => 'btn btn-outline-secondary', 'data' => ['method' => 'post']])
            . Html::a('Cancelar evento', ['site/not-yet'], ['class' => 'btn btn-danger', 'data' => ['method' => 'post']]),
    ]) ?>
<?php endforeach ?>
```

**Verificar:** `event/index` mostra 6 eventos e o painel com detalhes e turno.

---

### Passo 9 — Uma migration tua: utilizadores de exemplo

Para a lista de utilizadores não ter só o administrador. É o exercício da Ficha 3, alíneas h) e i): carregar dados com `batchInsert()` e reverter apagando **só** o que se inseriu.

Noutro terminal:

```bash
cd ~/repo/VolLink/web
```

```bash
cleanserve php yii migrate/create seed_demo_users
```

Abre o ficheiro criado em `console/migrations/` (o nome começa pela data e hora). **Não mudes o nome da classe.** Substitui tudo o que está **dentro** das chavetas da classe (os métodos `safeUp` e `safeDown` gerados) por isto:

```php
    // [nome, email, estado]  10 = ativo, 9 = inativo
    private const USERS = [
        ['Ana Silva', 'ana.silva@email.pt', 10],
        ['João Pereira', 'joao.pereira@email.pt', 9],
        ['Maria Costa', 'maria@horizonte.pt', 10],
        ['Pedro Santos', 'pedro@gruposol.pt', 9],
        ['Rita Nunes', 'rita@refoodleiria.pt', 10],
        ['Carlos Mendes', 'carlos.mendes@email.pt', 9],
    ];

    public function safeUp()
    {
        $security = Yii::$app->security;
        $rows = [];

        foreach (self::USERS as [$name, $email, $status]) {
            // palavra-passe aleatória: estas contas servem só para ver a lista
            $hash = $security->generatePasswordHash($security->generateRandomString());
            $rows[] = [$name, $security->generateRandomString(), $hash, $email, $status, time(), time()];
        }

        $this->batchInsert('{{%user}}', ['username', 'auth_key', 'password_hash', 'email', 'status', 'created_at', 'updated_at'], $rows);
    }

    public function safeDown()
    {
        // apaga só o que esta migration inseriu
        $this->delete('{{%user}}', ['email' => array_column(self::USERS, 1)]);
    }
```

Agora experimenta o ciclo, um comando de cada vez:

```bash
cleanserve php yii migrate
```

```bash
cleanserve php yii migrate/history
```

```bash
cleanserve php yii migrate/redo 1
```

```bash
cleanserve php yii migrate/down 1
```

```bash
cleanserve php yii migrate
```

Nunca faças `down` ou `redo` com mais do que 1 aqui: a migration anterior mexe na tabela `user` e a primeira apaga-a.

**Verificar:** o `history` mostra 3 migrations; no fim há 7 utilizadores (podes confirmar no passo seguinte).

---

### Passo 10 — Utilizadores, com o CRUD Generator

No Gii, abre **CRUD Generator** e preenche:

| Campo | Valor |
|---|---|
| Model Class | `common\models\User` |
| Search Model Class | `backend\models\UserSearch` |
| Controller Class | `backend\controllers\UserController` |
| Code Template | `adminlte` (carrega no campo amarelo para o poderes mudar) |

Deixa o resto como está, carrega em **Preview** e depois em **Generate**. São criados 8 ficheiros. O modelo `User` não é tocado.

Agora abre `user/index`. **Vai dar erro**, e é de propósito que te deixo vê-lo:

> Declaration of backend\models\UserSearch::rules() must be compatible with common\models\User::rules(): array

O template novo declara o tipo de retorno (`: array`) e o Gii gera o método sem ele. Além disso, o código gerado deixa pesquisar por `password_hash` e `auth_key` e não tem controlo de acesso. Vamos corrigir tudo.

`web/backend/models/UserSearch.php`

```php
<?php

declare(strict_types=1);

namespace backend\models;

use common\models\User;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Pesquisa e filtro da lista de utilizadores.
 */
class UserSearch extends User
{
    /** Texto da caixa de pesquisa (nome ou email). */
    public ?string $q = null;

    public function rules(): array
    {
        return [
            ['q', 'string'],
            ['status', 'integer'],
        ];
    }

    public function scenarios(): array
    {
        return Model::scenarios();
    }

    public function search(array $params): ActiveDataProvider
    {
        // os eliminados (soft delete) nunca aparecem
        $query = User::find()->where(['!=', 'status', User::STATUS_DELETED]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 10],
        ]);

        $this->load($params, '');

        if (!$this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere(['status' => $this->status]);
        $query->andFilterWhere(['or', ['like', 'username', $this->q], ['like', 'email', $this->q]]);

        return $dataProvider;
    }
}
```

`web/backend/controllers/UserController.php`

```php
<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\UserSearch;
use common\models\User;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class UserController extends Controller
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
                'actions' => [
                    'toggle' => ['POST'],
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $searchModel = new UserSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /** Ativa ou desativa uma conta. */
    public function actionToggle(int $id): Response
    {
        $user = $this->findModel($id);

        if ($user->id === Yii::$app->user->id) {
            Yii::$app->session->setFlash('error', 'Não podes desativar a tua própria conta.');
        } else {
            $user->status = $user->status === User::STATUS_ACTIVE ? User::STATUS_INACTIVE : User::STATUS_ACTIVE;
            $user->save(false);
            Yii::$app->session->setFlash('success', 'Estado alterado.');
        }

        return $this->redirect(['index']);
    }

    public function actionDelete(int $id): Response
    {
        $user = $this->findModel($id);

        if ($user->id === Yii::$app->user->id) {
            Yii::$app->session->setFlash('error', 'Não podes eliminar a tua própria conta.');
        } else {
            $user->delete(); // soft delete, ver common/models/User.php
            Yii::$app->session->setFlash('success', 'Utilizador eliminado.');
        }

        return $this->redirect(['index']);
    }

    protected function findModel(int $id): User
    {
        $model = User::find()
            ->where(['id' => $id])
            ->andWhere(['!=', 'status', User::STATUS_DELETED])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException('Utilizador não encontrado.');
        }

        return $model;
    }
}
```

**Soft delete** (pedido no enunciado, Fase 1).

Em `web/common/models/User.php`, acrescenta este método antes de `findIdentity()`:

```php
    /**
     * Soft delete: a linha fica na base de dados, marcada como eliminada.
     */
    public function delete(): bool
    {
        $this->status = self::STATUS_DELETED;

        return $this->save(false);
    }
```

`web/backend/views/user/index.php`

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\UserSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

use backend\helpers\Ui;
use common\models\User;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Utilizadores';
$this->params['subtitle'] = 'Gerir contas de voluntários e empresas';

$states = [User::STATUS_ACTIVE => 'Ativo', User::STATUS_INACTIVE => 'Inativo'];
$badge = fn (User $user) => Ui::badge($states[$user->status] ?? 'Eliminado');
?>
<div class="card">
    <div class="card-body">
        <?= Html::beginForm(['user/index'], 'get', ['class' => 'form-row']) ?>
        <div class="col-md-8">
            <?= Html::textInput('q', $searchModel->q, ['class' => 'form-control', 'placeholder' => 'Pesquisar por nome ou email']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::dropDownList('status', $searchModel->status, $states, ['class' => 'form-control', 'prompt' => 'Todos']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-teal btn-block']) ?>
        </div>
        <?= Html::endForm() ?>
    </div>
</div>

<div class="card">
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'layout' => "{items}\n{summary}\n{pager}",
            'summary' => 'A mostrar {begin}–{end} de {totalCount}',
            'emptyText' => 'Nenhum utilizador encontrado.',
            'tableOptions' => ['class' => 'table table-hover mb-0'],
            'pager' => ['class' => LinkPager::class],
            'columns' => [
                ['label' => 'Nome', 'format' => 'raw', 'value' => fn (User $user) => Ui::person($user->username)],
                'email:email:Email',
                // o tipo (voluntário/empresa) vem com a tabela de perfil
                ['label' => 'Tipo', 'value' => fn () => '—'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => $badge],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn (User $user) => Html::button('Ver', [
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data' => ['toggle' => 'modal', 'target' => '#user-' . $user->id],
                    ]),
                ],
            ],
        ]) ?>
    </div>
</div>

<?php foreach ($dataProvider->getModels() as $user) : ?>
    <?= $this->render('//layouts/_drawer', [
        'id' => 'user-' . $user->id,
        'header' => Ui::avatar($user->username)
            . '<div class="mr-auto ml-2"><h5 class="mb-0">' . Html::encode($user->username) . ' ' . $badge($user) . '</h5>'
            . '<small class="text-muted">' . Html::encode($user->email) . '</small></div>',
        'body' => DetailView::widget([
            'model' => $user,
            'options' => ['class' => 'table vl-detail'],
            'attributes' => [
                ['label' => 'Tipo', 'value' => '—'],
                ['label' => 'Data de registo', 'value' => date('d/m/Y', $user->created_at)],
                ['label' => 'Último login', 'value' => '—'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => $badge($user)],
            ],
        ]),
        'footer' => Html::a('Eliminar', ['delete', 'id' => $user->id], [
                'class' => 'btn btn-link text-danger mr-auto',
                'data' => ['method' => 'post', 'confirm' => 'Eliminar este utilizador?'],
            ])
            . Html::a($user->status === User::STATUS_ACTIVE ? 'Desativar' : 'Ativar', ['toggle', 'id' => $user->id], [
                'class' => 'btn btn-outline-secondary',
                'data' => ['method' => 'post'],
            ])
            . Html::a('Suspender', ['site/not-yet'], ['class' => 'btn btn-danger', 'data' => ['method' => 'post']]),
    ]) ?>
<?php endforeach ?>
```

Os mockups não têm ecrãs de criar, editar ou ver utilizador, e o formulário gerado não funcionaria com a tabela `user`. Apaga essas vistas:

```bash
rm backend/views/user/_form.php backend/views/user/_search.php backend/views/user/create.php backend/views/user/update.php backend/views/user/view.php
```

**Verificar:** 7 utilizadores; pesquisa por "carlos"; filtro "Inativo"; "Ver" abre o painel; "Desativar" muda o estado; "Eliminar" tira-o da lista. Na base de dados a linha continua lá, com `status = 0`.

---

### Passo 11 — Verificação final e commit

- [ ] Sair, e tentar abrir `user/index`: volta ao login.
- [ ] Os 5 ecrãs comparados com os mockups.
- [ ] O front continua a abrir (`web/frontend`, porta 8000).

```bash
cd ~/repo/VolLink
```

```bash
git status
```

Confirma que **não** aparece nenhum `main-local.php` nem a pasta `vendor`. Depois:

```bash
git add web Docs/diario-pair-programming.md
```

```bash
git commit -m "feat(backend): add AdminLTE back-office with users list and soft delete"
```

---

### Diferenças em relação aos mockups

- O dashboard mostra 2 empresas pendentes e não 3: nos mockups a Associação Horizonte aparece pendente no dashboard e aprovada na lista.
- "Suspenso" e "Pendente" aparecem como "Inativo": a tabela `user` só tem ativo, inativo e eliminado. As colunas "Tipo" e "Último login" ficam com "—".
- Acrescentei o botão "Filtrar", o botão "Ver" para abrir o painel e "Eliminar" (por causa do soft delete).

### Para o teu colega

Depois de receber o código, o Diogo tem de fazer no computador dele: `composer install`, criar a base, editar o `main-local.php`, `yii migrate`, `yii admin/create` e a alteração do Gii (passo 6).

### O que ainda falta (próximos guias)

- **RBAC:** agora qualquer conta ativa entra no back-office. Só o teu administrador tem palavra-passe conhecida, mas tem de ficar fechado com `accessBackoffice`.
- Tabela de perfil (tipo de conta, aprovação, suspensão) e, com ela, criar e editar utilizadores (RF-BO-01).
- Tabelas de empresas e eventos; Validar, Rejeitar, Suspender, Arquivar e Cancelar a sério.
- Testes: o `LoginCest` do back-office espera o menu antigo e vai falhar até o reescrevermos.

---

## Entrada 14 — 2027-01-01 21:58 — Erro no `yii admin/create` (linhas cortadas)

**Sintoma:** `cleanserve php yii admin/create ...` terminava com um stack trace em `BaseYii::autoload`.

**Causa:** em `web/console/controllers/AdminController.php` as duas linhas mais compridas ficaram cortadas ao copiar
(a do `if` acabava em `->e` e a do `stderr` a meio da frase). O PHP dava `Parse error ... line 23`.

**Correção:** substituir essas duas linhas por:

```php
        if (strlen($password) < 8 || User::find()->where(['email' => $email])->exists()) {
            $this->stderr("Palavra-passe com menos de 8 caracteres ou email já usado.\n");
```

**Verificar:** `cleanserve php -l console/controllers/AdminController.php` responde `No syntax errors detected`.
Serve para qualquer ficheiro PHP antes de o experimentar.

---

## Entrada 15 — 2027-01-01 22:01 — Erro `strict_types declaration must be the very first statement`

**Causa:** em `web/console/controllers/AdminController.php` ficou um espaço antes do `<?php` (veio com a cópia).
O que está antes do `<?php` conta como texto a enviar, e o `declare(strict_types=1)` tem de ser a primeira instrução.

**Correção:** na linha 1, apagar o espaço, para o ficheiro começar exatamente em `<?php`.
(As outras linhas também têm um espaço a mais à esquerda; não dá erro, mas convém reindentar no editor.)

**Verificar:** `cleanserve php -l console/controllers/AdminController.php` responde `No syntax errors detected`.
Antes de voltar a correr o `admin/create`, o contentor MySQL tem de estar ligado
(`docker start cleanserve-vollink-web-mysql-1`).

---

## Entrada 16 — 2027-01-01 22:03 — O espaço continuava lá e faltava o `return`

**Correção do espaço** (a correr em `web/`; tira um espaço do início de cada linha):

```bash
sed -i 's/^ //' console/controllers/AdminController.php
```

**Segundo problema:** dentro do `if` desapareceu a linha `return ExitCode::DATAERR;`. Sem ela, o comando escreve o erro
mas cria a conta na mesma. Fica depois do `stderr`, antes do `}`:

```php
            return ExitCode::DATAERR;
```

---

## Entrada 17 — 2027-01-02 09:29 — CRUD completo de utilizadores no back-office

### O que vamos fazer e porquê

O enunciado (Fase 1) pede **gestão de utilizadores no back-office: CRUD completo com Soft Delete**. A especificação acrescenta o RF-BO-01, RF-BO-03 e RF-BO-05.

| Operação | Onde | Requisito |
|---|---|---|
| **C**riar | botão *Novo utilizador* | RF-BO-01 |
| **R**ead (ler) | lista, pesquisa, filtro e painel *Ver* | RF-BO-05 (estado e último login) |
| **U**pdate (editar) | botão *Editar* | RF-BO-01 |
| **D**elete | botão *Eliminar*: a linha fica na base de dados com `status = 0` | Soft Delete |
| Desativar, ativar, suspender | botões do painel | RF-BO-03 e RF-BO-05 |

Precisamos de uma tabela nova, `user_details` (está no modelo de dados da especificação), porque o nome, o tipo de conta, a suspensão e o último login não cabem na tabela `user`.

Fica **de fora** deste guia: empresas e eventos (são moderação, vêm depois) e o **RBAC**. Atenção: enquanto não houver RBAC, **qualquer conta ativa entra no back-office**. O enunciado pede que isso seja impedido, por isso é o guia seguinte.

### Como copiar sem estragar

Abre este diário **no editor** e copia daí, não do terminal nem da conversa (foi assim que apareceram espaços antes do `<?php` e linhas cortadas). Quando o guia diz *ficheiro completo*, apaga tudo o que o ficheiro tiver e cola o bloco.

Depois de cada passo, em `web/`, confirma a sintaxe de tudo o que mudaste (tem de dizer `No syntax errors detected` em cada ficheiro):

```bash
git ls-files -m -o --exclude-standard '*.php' | xargs -n1 cleanserve php -l
```

Todos os comandos deste guia correm-se em `web/`, e o MySQL tem de estar ligado (`docker start cleanserve-web-mysql-1`).

> **Nome do contentor:** o teu projeto usa o `cleanserve-web-mysql-1`, criado pelo CleanServe na pasta `web/` (é onde está a base `vollink`). O `cleanserve-vollink-web-mysql-1` referido nas entradas anteriores é um contentor antigo e está parado: não o ligues.

---

### Passo 0 — Arrumar o que ficou torto

Há três coisas no teu código atual que não são como no guia anterior:

1. `backend/views/event/index.php` ficou com o código das **empresas** (é o erro `Undefined array key "name"`).
2. `backend/web/css/site.css` ficou com **linhas cortadas**, e por isso parte do estilo não se aplica.
3. No `AdminController`, o `return ExitCode::DATAERR;` ficou no fim em vez de dentro do `if` (fica resolvido no Passo 5).

`web/backend/views/event/index.php` (ficheiro completo)

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */
/** @var string $q */
/** @var string $status */

use backend\helpers\Ui;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Eventos';
$this->params['subtitle'] = 'Consultar e moderar eventos da plataforma';

$names = ['Publicado', 'Rascunho', 'Cancelado', 'Concluído', 'Arquivado'];
$states = array_combine($names, $names);
?>
<div class="card">
    <div class="card-body">
        <?= Html::beginForm(['event/index'], 'get', ['class' => 'form-row']) ?>
        <div class="col-md-8">
            <?= Html::textInput('q', $q, ['class' => 'form-control', 'placeholder' => 'Pesquisar evento']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::dropDownList('status', $status, $states, ['class' => 'form-control', 'prompt' => 'Todos']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-teal btn-block']) ?>
        </div>
        <?= Html::endForm() ?>
    </div>
</div>

<div class="card">
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'layout' => "{items}\n{summary}\n{pager}",
            'summary' => 'A mostrar {begin}–{end} de {totalCount}',
            'emptyText' => 'Nenhum evento encontrado.',
            'tableOptions' => ['class' => 'table table-hover mb-0'],
            'pager' => ['class' => LinkPager::class],
            'columns' => [
                ['label' => 'Evento', 'value' => 'title'],
                ['label' => 'Empresa', 'value' => 'company'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn ($m) => Ui::badge($m['status'])],
                ['label' => 'Data', 'value' => 'date'],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn ($m) => Html::button('Ver', [
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data' => ['toggle' => 'modal', 'target' => '#event-' . $m['id']],
                    ]),
                ],
            ],
        ]) ?>
    </div>
</div>

<?php foreach ($dataProvider->getModels() as $event) : ?>
    <?= $this->render('//layouts/_drawer', [
        'id' => 'event-' . $event['id'],
        'header' => '<div class="mr-auto"><h5 class="mb-0">' . Html::encode($event['title']) . ' ' . Ui::badge($event['status']) . '</h5>'
            . '<small class="text-muted">' . Html::encode($event['company']) . '</small></div>',
        'body' => '<h6 class="font-weight-bold">Descrição</h6>'
            . '<p class="text-muted">Atividade de voluntariado aberta à comunidade, organizada por '
            . Html::encode($event['company']) . '.</p>'
            . DetailView::widget([
                'model' => $event,
                'options' => ['class' => 'table vl-detail'],
                'attributes' => [
                    ['label' => 'Categoria', 'value' => 'Apoio comunitário'],
                    ['label' => 'Localização', 'value' => 'Leiria'],
                    ['label' => 'Início', 'value' => $event['date'] . ', 09:00'],
                    ['label' => 'Fim', 'value' => $event['date'] . ', 13:00'],
                    ['label' => 'Prazo de candidatura', 'value' => '22/11/2026'],
                    ['label' => 'Capacidade', 'value' => '50 voluntários'],
                    ['label' => 'Candidaturas', 'value' => '42'],
                ],
            ])
            . '<h6 class="font-weight-bold">Turnos</h6>'
            . '<div class="border rounded p-3 d-flex justify-content-between align-items-center">'
            . '<div><strong>Turno da manhã</strong><div class="small text-muted">09:00 — 13:00</div></div>'
            . '<span class="small text-muted">24 vagas</span></div>',
        'footer' => Html::a('Arquivar evento', ['site/not-yet'], ['class' => 'btn btn-outline-secondary', 'data' => ['method' => 'post']])
            . Html::a('Cancelar evento', ['site/not-yet'], ['class' => 'btn btn-danger', 'data' => ['method' => 'post']]),
    ]) ?>
<?php endforeach ?>
```

`web/backend/web/css/site.css` (ficheiro completo)

```css
/* Cores do VolLink por cima do AdminLTE */
body { font-family: 'Inter', sans-serif; }
a, .text-teal-vl { color: #0f766e; }
.btn-teal { background: #0f766e; border-color: #0f766e; color: #fff; }
.btn-teal:hover { background: #0b5e58; color: #fff; }
.content-wrapper { background: #f8fafc; }

/* Barra lateral */
.main-sidebar { box-shadow: 1px 0 0 #e2e8f0; }
.main-sidebar .brand-link { border-bottom: 0; }
.sidebar-light-teal .nav-sidebar > .nav-item > .nav-link.active {
    background: #ccfbf1;
    color: #0f766e;
    box-shadow: none;
}
.vl-sidebar-user { position: absolute; bottom: 0; left: 0; right: 0; border-top: 1px solid #e2e8f0; }

/* Etiquetas e avatares */
.vl-avatar {
    display: inline-flex; align-items: center; justify-content: center;
    width: 36px; height: 36px; border-radius: 50%; flex-shrink: 0;
    background: #ccfbf1; color: #0f766e; font-size: 13px; font-weight: 600;
}
.vl-badge { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.vl-green { background: #dcfce7; color: #15803d; }
.vl-amber { background: #fef3c7; color: #b45309; }
.vl-red   { background: #fee2e2; color: #b91c1c; }
.vl-blue  { background: #e0f2fe; color: #0369a1; }
.vl-gray  { background: #f1f5f9; color: #475569; }

/* Cartões de números: ícone à direita, como no mockup */
.vl-stat { flex-direction: row-reverse; }
.vl-stat .info-box-number { font-size: 28px; }
.vl-stat .info-box-icon { width: 44px; height: 44px; font-size: 16px; }

/* Tabelas */
.card .table td { vertical-align: middle; }
.card .summary { padding: 12px 16px; color: #64748b; font-size: 13px; }
.card .pagination { padding: 0 16px; }

/* Painel de detalhe que abre à direita (modal do Bootstrap) */
.vl-drawer .modal-dialog { position: fixed; top: 0; right: 0; width: 480px; max-width: 100%; height: 100%; margin: 0; }
.vl-drawer .modal-content { height: 100%; border: 0; border-radius: 0; }
.vl-drawer .modal-body { overflow-y: auto; }
.vl-detail th { color: #64748b; font-weight: 400; width: 40%; }

/* Login dividido em dois */
.vl-login { display: flex; min-height: 100vh; }
.vl-login-brand {
    flex: 3; display: flex; flex-direction: column; justify-content: space-between;
    padding: 60px; background: #0f766e; color: #fff;
}
.vl-login-brand h1 { font-size: 48px; }
.vl-login-form { flex: 2; display: flex; align-items: center; justify-content: center; padding: 24px; background: #f8fafc; }
.vl-login-form .card { width: 100%; max-width: 440px; }
.vl-tag { border: 1px solid rgba(255, 255, 255, .5); border-radius: 6px; padding: 2px 10px; font-size: 13px; }
@media (max-width: 768px) { .vl-login-brand { display: none; } }
```

Há ainda um ficheiro vazio criado por engano. Apaga-o:

```bash
git rm backend/views/layouts/main.ph
```

**Verificar:** http://localhost:8010/index.php?r=event/index mostra os eventos, e o painel *Ver* abre à direita.

Guarda este estado e abre um ramo novo:

```bash
git add -A . ../Docs/diario-pair-programming.md
```

```bash
git commit -m "fix(backend): events list and back-office styles"
```

```bash
git switch -c feat/users-crud
```

---

### Passo 1 — Tabela `user_details` (migration)

Cria o ficheiro da migration com a ferramenta do Yii (responde `yes`):

```bash
cleanserve php yii migrate/create create_user_details_table
```

Abre o ficheiro novo em `console/migrations/` (`m..._create_user_details_table.php`). Apaga tudo o que está **entre as chavetas da classe** e cola isto:

```php
    public function safeUp()
    {
        $this->createTable('{{%user_details}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull()->unique(),
            'name' => $this->string(100)->notNull(),
            'account_type' => $this->string(15)->notNull()->defaultValue('VOLUNTEER'),
            'birth_date' => $this->date(),
            'skills' => $this->string(255),
            'description' => $this->string(500),
            'website' => $this->string(255),
            'location' => $this->string(150),
            'email_verified' => $this->boolean()->notNull()->defaultValue(false),
            'account_status' => $this->string(15)->notNull()->defaultValue('PENDING'),
            'rejection_reason' => $this->string(255),
            'suspended_until' => $this->dateTime(),
            'suspension_reason' => $this->string(255),
            'last_login_at' => $this->dateTime(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->addForeignKey('fk-user_details-user_id', '{{%user_details}}', 'user_id', '{{%user}}', 'id', 'CASCADE');

        // um perfil para cada conta que já existe
        $companies = ['maria@horizonte.pt', 'pedro@gruposol.pt', 'rita@refoodleiria.pt'];
        $users = (new \yii\db\Query())->from('{{%user}}')->all($this->db);

        foreach ($users as $user) {
            $isAdmin = $user['username'] === $user['email']; // criado com yii admin/create
            $type = in_array($user['email'], $companies, true) ? 'COMPANY' : 'VOLUNTEER';
            $row = [
                'user_id' => $user['id'],
                'name' => $isAdmin ? 'Sys Admin' : $user['username'],
                'account_type' => $isAdmin ? 'ADMIN' : $type,
                'account_status' => 'APPROVED',
                'created_at' => time(),
                'updated_at' => time(),
            ];

            if ($user['email'] === 'pedro@gruposol.pt') {
                $row['account_status'] = 'PENDING';
            }

            if ($user['email'] === 'joao.pereira@email.pt') {
                $row['account_status'] = 'SUSPENDED';
                $row['suspended_until'] = date('Y-m-d H:i:s', strtotime('+30 days'));
                $row['suspension_reason'] = 'Conta de demonstração suspensa.';
            }

            $this->insert('{{%user_details}}', $row);
        }
    }

    public function safeDown()
    {
        $this->dropTable('{{%user_details}}');
    }
```

- `safeUp` cria a tabela, liga-a à `user` (chave estrangeira) e cria um perfil para cada conta que já existe.
- `safeDown` desfaz: apaga a tabela.
- Uma conta em que o username é igual ao email foi criada com `yii admin/create`, por isso fica como Administrador.

```bash
cleanserve php yii migrate
```

**Verificar:** `1 migration was applied`.

---

### Passo 2 — Fuso horário

`web/common/config/main.php` (ficheiro completo; só se acrescenta a linha `timeZone`)

```php
<?php

declare(strict_types=1);

return [
    'name' => 'VolLink', // App name
    'language' => 'pt-PT', // Yii2 language
    'timeZone' => 'Europe/Lisbon',
    'bootstrap' => [
        \common\bootstrap\MailerBootstrap::class,
    ],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'vendorPath' => dirname(dirname(__DIR__)) . '/vendor',
    'components' => [
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
    ],
];
```

Sem isto, as horas do último login e da suspensão ficavam em UTC.

---

### Passo 3 — Modelo `UserDetails`, com o Gii

1. Abre http://localhost:8010/index.php?r=gii/default/view&id=model
2. **Table Name:** `user_details`
3. **Model Class Name:** o campo enche-se sozinho com um monte de `<script>...`. É um defeito do CleanServe (junta o código do *hot reload* às respostas que o Gii pede em segundo plano). Apaga tudo e escreve `UserDetails`.
4. **Namespace:** `common\models`
5. **Preview** e depois **Generate**.

Abre o `web/common/models/UserDetails.php` que o Gii criou, vê o que ele gerou (propriedades, `rules()`, relação `getUser()`) e substitui-o por esta versão (ficheiro completo):

```php
<?php

declare(strict_types=1);

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Perfil do utilizador (relação 1:1 com user).
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $account_type
 * @property string $account_status
 * @property string|null $suspended_until
 * @property string|null $suspension_reason
 * @property string|null $last_login_at
 */
class UserDetails extends ActiveRecord
{
    public const TYPE_VOLUNTEER = 'VOLUNTEER';
    public const TYPE_COMPANY = 'COMPANY';
    public const TYPE_ADMIN = 'ADMIN';

    public const STATUS_PENDING = 'PENDING';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_SUSPENDED = 'SUSPENDED';

    public static function tableName(): string
    {
        return '{{%user_details}}';
    }

    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function rules(): array
    {
        return [
            [['user_id', 'name'], 'required'],
            ['name', 'string', 'max' => 100],
            ['account_type', 'in', 'range' => array_keys(self::typeLabels())],
            ['account_status', 'in', 'range' => [
                self::STATUS_PENDING,
                self::STATUS_APPROVED,
                self::STATUS_REJECTED,
                self::STATUS_SUSPENDED,
            ]],
            ['suspension_reason', 'string', 'max' => 255],
        ];
    }

    public static function typeLabels(): array
    {
        return [
            self::TYPE_VOLUNTEER => 'Voluntário',
            self::TYPE_COMPANY => 'Empresa',
            self::TYPE_ADMIN => 'Administrador',
        ];
    }

    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /** Reativa as contas cuja suspensão já acabou. */
    public static function endExpiredSuspensions(): void
    {
        $ids = self::find()
            ->select('user_id')
            ->where(['account_status' => self::STATUS_SUSPENDED])
            ->andWhere(['<=', 'suspended_until', date('Y-m-d H:i:s')])
            ->column();

        if ($ids === []) {
            return;
        }

        // só passa de inativo para ativo: uma conta eliminada continua eliminada
        User::updateAll(['status' => User::STATUS_ACTIVE], ['id' => $ids, 'status' => User::STATUS_INACTIVE]);
        self::updateAll(
            ['account_status' => self::STATUS_APPROVED, 'suspended_until' => null, 'suspension_reason' => null],
            ['user_id' => $ids],
        );
    }
}
```

- As constantes evitam escrever `'SUSPENDED'` à mão em vários sítios.
- `endExpiredSuspensions()` reativa as contas cuja suspensão já passou.

---

### Passo 4 — Ligar o `User` ao perfil e registar o login

Em `web/common/models/User.php`, cola este bloco **antes da última chaveta `}`** do ficheiro (não apagues nada):

```php
    public function getDetails(): \yii\db\ActiveQuery
    {
        return $this->hasOne(UserDetails::class, ['user_id' => 'id']);
    }

    /** Nome do perfil; sem perfil, o username. */
    public function getName(): string
    {
        return $this->details?->name ?? $this->username;
    }

    /** Estado para mostrar no back-office. */
    public function getStateLabel(): string
    {
        if ($this->status === self::STATUS_ACTIVE) {
            return 'Ativo';
        }

        return match ($this->details?->account_status) {
            UserDetails::STATUS_SUSPENDED => 'Suspenso',
            UserDetails::STATUS_PENDING => 'Pendente',
            UserDetails::STATUS_REJECTED => 'Rejeitado',
            default => 'Inativo',
        };
    }
```

`web/common/models/LoginForm.php` (ficheiro completo)

```php
<?php

declare(strict_types=1);

namespace common\models;

use Yii;
use yii\base\Model;

/**
 * Login form
 */
class LoginForm extends Model
{
    public string $username = '';
    public string $password = '';
    public bool $rememberMe = true;
    private User|null $_user = null;

    public function rules(): array
    {
        return [
            [['username', 'password'], 'required'],
            ['rememberMe', 'boolean'],
            ['password', 'validatePassword'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'username' => 'Email',
            'password' => 'Palavra-passe',
        ];
    }

    public function validatePassword(string $attribute, array|null $params): void
    {
        if (!$this->hasErrors()) {
            $user = $this->getUser();

            if (!$user || !$user->validatePassword($this->password)) {
                $this->addError($attribute, 'Email ou palavra-passe incorretos.');
            }
        }
    }

    public function login(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $user = $this->getUser();

        if (!Yii::$app->user->login($user, $this->rememberMe ? 3600 * 24 * 30 : 0)) {
            return false;
        }

        UserDetails::updateAll(['last_login_at' => date('Y-m-d H:i:s')], ['user_id' => $user->id]);

        return true;
    }

    protected function getUser(): User|null
    {
        if ($this->_user === null) {
            UserDetails::endExpiredSuspensions();
            $this->_user = User::findByUsername($this->username);
        }

        return $this->_user;
    }
}
```

Muda duas coisas: antes de procurar o utilizador, levanta as suspensões que já acabaram; depois de entrar, grava a data em `last_login_at`.

---

### Passo 5 — O comando que cria administradores

`web/console/controllers/AdminController.php` (ficheiro completo)

```php
<?php

declare(strict_types=1);

namespace console\controllers;

use common\models\User;
use common\models\UserDetails;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Contas de administrador do back-office.
 */
class AdminController extends Controller
{
    /**
     * Cria uma conta de administrador.
     * Uso: php yii admin/create admin@vollink.pt "palavra-passe"
     */
    public function actionCreate(string $email, string $password): int
    {
        if (strlen($password) < 8 || User::find()->where(['email' => $email])->exists()) {
            $this->stderr("Palavra-passe com menos de 8 caracteres ou email já usado.\n");
            return ExitCode::DATAERR;
        }

        $user = new User();
        $user->username = $email; // o login do template procura pelo username
        $user->email = $email;
        $user->status = User::STATUS_ACTIVE;
        $user->setPassword($password);
        $user->generateAuthKey();
        $user->save(false);

        $details = new UserDetails();
        $details->user_id = $user->id;
        $details->name = 'Sys Admin';
        $details->account_type = UserDetails::TYPE_ADMIN;
        $details->account_status = UserDetails::STATUS_APPROVED;
        $details->save(false);

        $this->stdout("Conta criada: $email\n");
        return ExitCode::OK;
    }
}
```

Agora cria também o perfil, e o `return` voltou para dentro do `if`.

---

### Passo 6 — Formulários e pesquisa do back-office

`web/backend/helpers/Ui.php` (ficheiro completo; há cores para Pendente, Suspenso e Rejeitado)

```php
<?php

declare(strict_types=1);

namespace backend\helpers;

use yii\helpers\Html;

// Código que se repete no back-office
class Ui
{
    /** Etiqueta colorida de um estado. */
    public static function badge(string $status): string
    {
        $colors = [
            'Ativo' => 'green', 'Publicado' => 'green', 'APPROVED' => 'green',
            'Pendente' => 'amber', 'PENDING' => 'amber',
            'Suspenso' => 'red', 'Rejeitado' => 'red',
            'Cancelado' => 'red', 'REJECTED' => 'red', 'SUSPENDED' => 'red',
            'Concluído' => 'blue',
        ];
        return Html::tag('span', '&bull; ' . Html::encode($status), ['class' => 'vl-badge vl-' . ($colors[$status] ?? 'gray')]);
    }

    /** "Ana Silva" -> círculo com "AS" */
    public static function avatar(string $name): string
    {
        $words = explode(' ', $name);
        $initials = mb_substr($words[0], 0, 1) . mb_substr($words[1] ?? '', 0, 1);
        return Html::tag('span', Html::encode(mb_strtoupper($initials)), ['class' => 'vl-avatar mr-2']);
    }

    /** Avatar seguido do nome, para as tabelas. */
    public static function person(string $name): string
    {
        return self::avatar($name) . Html::encode($name);
    }
}
```

Cria `web/backend/models/UserForm.php`: é o formulário de **criar e editar**. Só aceita os quatro campos que vês, por isso ninguém consegue mudar o `status` ou a `auth_key` por um pedido forjado.

```php
<?php

declare(strict_types=1);

namespace backend\models;

use common\models\User;
use common\models\UserDetails;
use Yii;
use yii\base\Model;

/**
 * Formulário de criar e editar utilizadores (tabelas user e user_details).
 */
class UserForm extends Model
{
    public string $name = '';
    public string $email = '';
    public string $account_type = UserDetails::TYPE_VOLUNTEER;
    public string $password = '';

    private User $user;

    public function __construct(?User $user = null, array $config = [])
    {
        $this->user = $user ?? new User();

        if (!$this->user->isNewRecord) {
            $this->name = $this->user->name;
            $this->email = $this->user->email;
            $this->account_type = $this->user->details?->account_type ?? UserDetails::TYPE_VOLUNTEER;
        }

        parent::__construct($config);
    }

    public function rules(): array
    {
        return [
            [['name', 'email'], 'trim'],
            [['name', 'email', 'account_type'], 'required'],
            ['name', 'string', 'max' => 100],
            ['email', 'email'],
            ['email', 'string', 'max' => 255],
            ['email', 'validateEmail'],
            ['account_type', 'in', 'range' => array_keys(UserDetails::typeLabels())],
            // só é obrigatória ao criar; ao editar, vazia mantém a atual
            ['password', 'required', 'when' => fn () => $this->user->isNewRecord, 'enableClientValidation' => false],
            ['password', 'string', 'min' => Yii::$app->params['user.passwordMinLength']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'name' => 'Nome',
            'email' => 'Email',
            'account_type' => 'Tipo de conta',
            'password' => 'Palavra-passe',
        ];
    }

    /** O email não pode ser de outra conta (o login usa o username). */
    public function validateEmail(string $attribute): void
    {
        $query = User::find()->where(['or', ['email' => $this->email], ['username' => $this->email]]);

        if (!$this->user->isNewRecord) {
            $query->andWhere(['!=', 'id', $this->user->id]);
        }

        if ($query->exists()) {
            $this->addError($attribute, 'Este email já está registado.');
        }
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        // duas tabelas: ou grava as duas ou nenhuma
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $user = $this->user;

            if ($user->isNewRecord) {
                $user->status = User::STATUS_ACTIVE;
                $user->username = $this->email;
            } elseif ($user->username === $user->email) {
                $user->username = $this->email;
            }

            $user->email = $this->email;

            if ($this->password !== '') {
                $user->setPassword($this->password);

                // termina o "lembrar-me" da conta, menos se for a tua
                if ($user->id !== Yii::$app->user->id) {
                    $user->generateAuthKey();
                }
            }

            $user->save(false);

            $details = $user->details ?? new UserDetails([
                'user_id' => $user->id,
                'account_status' => UserDetails::STATUS_APPROVED,
            ]);
            $details->name = $this->name;
            $details->account_type = $this->account_type;
            $details->save(false);

            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }

        return true;
    }
}
```

Cria `web/backend/models/SuspendForm.php`:

```php
<?php

declare(strict_types=1);

namespace backend\models;

use common\models\User;
use common\models\UserDetails;
use Yii;
use yii\base\Model;

/**
 * Suspensão de um utilizador, com motivo e duração (RF-BO-03).
 */
class SuspendForm extends Model
{
    public string $reason = '';
    public string $days = '7';

    public function rules(): array
    {
        return [
            ['reason', 'trim'],
            [['reason', 'days'], 'required'],
            ['reason', 'string', 'max' => 255],
            ['days', 'integer', 'min' => 1, 'max' => 365],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'reason' => 'Motivo',
            'days' => 'Duração (dias)',
        ];
    }

    public function apply(User $user): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            $user->status = User::STATUS_INACTIVE; // deixa de conseguir entrar
            $user->save(false);

            $details = $user->details ?? new UserDetails(['user_id' => $user->id, 'name' => $user->username]);
            $details->account_status = UserDetails::STATUS_SUSPENDED;
            $details->suspension_reason = $this->reason;
            $details->suspended_until = date('Y-m-d H:i:s', strtotime("+{$this->days} days"));
            $details->save(false);

            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }

        return true;
    }
}
```

`web/backend/models/UserSearch.php` (ficheiro completo)

```php
<?php

declare(strict_types=1);

namespace backend\models;

use common\models\User;
use common\models\UserDetails;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * Pesquisa e filtro da lista de utilizadores.
 */
class UserSearch extends User
{
    /** Texto da caixa de pesquisa (nome ou email). */
    public ?string $q = null;

    /** Estado escolhido na lista. */
    public ?string $state = null;

    public function rules(): array
    {
        return [
            [['q', 'state'], 'string'],
        ];
    }

    public function scenarios(): array
    {
        return Model::scenarios();
    }

    public static function states(): array
    {
        return [
            'active' => 'Ativo',
            'inactive' => 'Inativo',
            'suspended' => 'Suspenso',
            'pending' => 'Pendente',
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        UserDetails::endExpiredSuspensions();

        // os eliminados (soft delete) nunca aparecem
        $query = User::find()
            ->joinWith('details')
            ->where(['!=', 'user.status', User::STATUS_DELETED])
            ->orderBy(['user.id' => SORT_ASC]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 10],
            'sort' => false,
        ]);

        $this->load($params, '');

        if (!$this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere([
            'or',
            ['like', 'user_details.name', $this->q],
            ['like', 'user.email', $this->q],
        ]);

        $special = [UserDetails::STATUS_SUSPENDED, UserDetails::STATUS_PENDING];

        switch ($this->state) {
            case 'active':
                $query->andWhere(['user.status' => User::STATUS_ACTIVE]);
                break;
            case 'suspended':
                $query->andWhere([
                    'user.status' => User::STATUS_INACTIVE,
                    'user_details.account_status' => UserDetails::STATUS_SUSPENDED,
                ]);
                break;
            case 'pending':
                $query->andWhere([
                    'user.status' => User::STATUS_INACTIVE,
                    'user_details.account_status' => UserDetails::STATUS_PENDING,
                ]);
                break;
            case 'inactive':
                $query->andWhere(['user.status' => User::STATUS_INACTIVE])
                    ->andWhere(['or',
                        ['user_details.account_status' => null],
                        ['not in', 'user_details.account_status', $special],
                    ]);
                break;
        }

        return $dataProvider;
    }
}
```

---

### Passo 7 — Controller

`web/backend/controllers/UserController.php` (ficheiro completo)

```php
<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\SuspendForm;
use backend\models\UserForm;
use backend\models\UserSearch;
use common\models\User;
use common\models\UserDetails;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class UserController extends Controller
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
                'actions' => [
                    'toggle' => ['POST'],
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $searchModel = new UserSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionCreate(): string|Response
    {
        $model = new UserForm();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Utilizador criado.');
            return $this->redirect(['index']);
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionUpdate(int $id): string|Response
    {
        $model = new UserForm($this->findModel($id));

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Utilizador atualizado.');
            return $this->redirect(['index']);
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionSuspend(int $id): string|Response
    {
        $user = $this->findModel($id);

        if ($this->isSelf($user)) {
            return $this->redirect(['index']);
        }

        $model = new SuspendForm();

        if ($model->load(Yii::$app->request->post()) && $model->apply($user)) {
            Yii::$app->session->setFlash('success', 'Utilizador suspenso.');
            return $this->redirect(['index']);
        }

        return $this->render('suspend', ['model' => $model, 'user' => $user]);
    }

    /** Ativa ou desativa uma conta. */
    public function actionToggle(int $id): Response
    {
        $user = $this->findModel($id);

        if ($this->isSelf($user)) {
            return $this->redirect(['index']);
        }

        if ($user->status === User::STATUS_ACTIVE) {
            $user->status = User::STATUS_INACTIVE;
        } else {
            $user->status = User::STATUS_ACTIVE;
            // ativar também levanta a suspensão ou o estado pendente
            UserDetails::updateAll(
                ['account_status' => UserDetails::STATUS_APPROVED, 'suspended_until' => null, 'suspension_reason' => null],
                ['user_id' => $user->id],
            );
        }

        $user->save(false);
        Yii::$app->session->setFlash('success', 'Estado alterado.');

        return $this->redirect(['index']);
    }

    public function actionDelete(int $id): Response
    {
        $user = $this->findModel($id);

        if (!$this->isSelf($user)) {
            $user->delete(); // soft delete, ver common/models/User.php
            Yii::$app->session->setFlash('success', 'Utilizador eliminado.');
        }

        return $this->redirect(['index']);
    }

    /** Impede que mexas no estado da tua própria conta. */
    private function isSelf(User $user): bool
    {
        if ($user->id !== Yii::$app->user->id) {
            return false;
        }

        Yii::$app->session->setFlash('error', 'Não podes fazer isso à tua própria conta.');

        return true;
    }

    protected function findModel(int $id): User
    {
        $model = User::find()
            ->where(['id' => $id])
            ->andWhere(['!=', 'status', User::STATUS_DELETED])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException('Utilizador não encontrado.');
        }

        return $model;
    }
}
```

- `create`, `update` e `suspend` mostram o formulário e, quando é enviado, gravam.
- `toggle` e `delete` só aceitam **POST** (`VerbFilter`).
- `isSelf` impede que te desatives, suspendas ou elimines a ti.

---

### Passo 8 — Vistas

`web/backend/views/user/index.php` (ficheiro completo)

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\UserSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

use backend\helpers\Ui;
use backend\models\UserSearch;
use common\models\User;
use common\models\UserDetails;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Utilizadores';
$this->params['subtitle'] = 'Gerir contas de voluntários e empresas';

$type = fn (User $user) => UserDetails::typeLabels()[$user->details?->account_type] ?? '—';
$when = fn (?string $value) => $value === null ? '—' : date('d/m/Y H:i', strtotime($value));
?>
<div class="card">
    <div class="card-body">
        <?= Html::beginForm(['user/index'], 'get', ['class' => 'form-row']) ?>
        <div class="col-md-6">
            <?= Html::textInput('q', $searchModel->q, ['class' => 'form-control', 'placeholder' => 'Pesquisar por nome ou email']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::dropDownList('state', $searchModel->state, UserSearch::states(), ['class' => 'form-control', 'prompt' => 'Todos']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-teal btn-block']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::a('Novo utilizador', ['create'], ['class' => 'btn btn-outline-secondary btn-block']) ?>
        </div>
        <?= Html::endForm() ?>
    </div>
</div>

<div class="card">
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'layout' => "{items}\n{summary}\n{pager}",
            'summary' => 'A mostrar {begin}–{end} de {totalCount}',
            'emptyText' => 'Nenhum utilizador encontrado.',
            'tableOptions' => ['class' => 'table table-hover mb-0'],
            'pager' => ['class' => LinkPager::class],
            'columns' => [
                ['label' => 'Nome', 'format' => 'raw', 'value' => fn (User $user) => Ui::person($user->name)],
                ['label' => 'Email', 'value' => 'email'],
                ['label' => 'Tipo', 'value' => $type],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn (User $user) => Ui::badge($user->stateLabel)],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn (User $user) => Html::button('Ver', [
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data' => ['toggle' => 'modal', 'target' => '#user-' . $user->id],
                    ]),
                ],
            ],
        ]) ?>
    </div>
</div>

<?php foreach ($dataProvider->getModels() as $user) : ?>
    <?php
    $suspended = $user->stateLabel === 'Suspenso';
    $footer = Html::a('Editar', ['update', 'id' => $user->id], ['class' => 'btn btn-outline-secondary']);

    if ($user->id !== Yii::$app->user->id) {
        $footer = Html::a('Eliminar', ['delete', 'id' => $user->id], [
                'class' => 'btn btn-link text-danger mr-auto',
                'data' => ['method' => 'post', 'confirm' => 'Eliminar este utilizador?'],
            ])
            . $footer
            . Html::a($user->status === User::STATUS_ACTIVE ? 'Desativar' : 'Ativar', ['toggle', 'id' => $user->id], [
                'class' => 'btn btn-outline-secondary',
                'data' => ['method' => 'post'],
            ])
            . ($suspended ? '' : Html::a('Suspender', ['suspend', 'id' => $user->id], ['class' => 'btn btn-danger']));
    }
    ?>
    <?= $this->render('//layouts/_drawer', [
        'id' => 'user-' . $user->id,
        'header' => Ui::avatar($user->name)
            . '<div class="mr-auto ml-2"><h5 class="mb-0">' . Html::encode($user->name) . ' ' . Ui::badge($user->stateLabel) . '</h5>'
            . '<small class="text-muted">' . Html::encode($user->email) . '</small></div>',
        'body' => DetailView::widget([
            'model' => $user,
            'options' => ['class' => 'table vl-detail'],
            'attributes' => [
                ['label' => 'Tipo', 'value' => $type($user)],
                ['label' => 'Data de registo', 'value' => date('d/m/Y', $user->created_at)],
                ['label' => 'Último login', 'value' => $when($user->details?->last_login_at)],
                ['label' => 'Estado', 'format' => 'raw', 'value' => Ui::badge($user->stateLabel)],
                ['label' => 'Motivo', 'value' => $user->details?->suspension_reason, 'visible' => $suspended],
                ['label' => 'Suspenso até', 'value' => $when($user->details?->suspended_until), 'visible' => $suspended],
            ],
        ]),
        'footer' => $footer,
    ]) ?>
<?php endforeach ?>
```

Cria `web/backend/views/user/_form.php` (o formulário partilhado por criar e editar):

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\UserForm $model */
/** @var string $hint ajuda do campo da palavra-passe */

use common\models\UserDetails;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

?>
<div class="card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>

        <?= $form->field($model, 'name')->textInput(['maxlength' => 100]) ?>
        <?= $form->field($model, 'email')->input('email') ?>
        <?= $form->field($model, 'account_type')->dropDownList(UserDetails::typeLabels()) ?>
        <?= $form->field($model, 'password')->passwordInput(['value' => ''])->hint($hint) ?>

        <?= Html::submitButton('Guardar', ['class' => 'btn btn-teal']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-link']) ?>

        <?php ActiveForm::end(); ?>
    </div>
</div>
```

Cria `web/backend/views/user/create.php`:

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\UserForm $model */

$this->title = 'Novo utilizador';
$this->params['subtitle'] = 'Criar uma conta';
?>
<?= $this->render('_form', ['model' => $model, 'hint' => 'Pelo menos 8 caracteres.']) ?>
```

Cria `web/backend/views/user/update.php`:

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\UserForm $model */

$this->title = 'Editar utilizador';
$this->params['subtitle'] = $model->email;
?>
<?= $this->render('_form', ['model' => $model, 'hint' => 'Deixa vazio para manter a atual.']) ?>
```

Cria `web/backend/views/user/suspend.php`:

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\SuspendForm $model */
/** @var common\models\User $user */

use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

$this->title = 'Suspender utilizador';
$this->params['subtitle'] = $user->name . ' (' . $user->email . ')';
?>
<div class="card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>

        <?= $form->field($model, 'reason')->textarea(['rows' => 3, 'maxlength' => 255]) ?>
        <?= $form->field($model, 'days')->input('number', ['min' => 1, 'max' => 365]) ?>

        <?= Html::submitButton('Suspender', ['class' => 'btn btn-danger']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-link']) ?>

        <?php ActiveForm::end(); ?>
    </div>
</div>
```

---

### Passo 9 — Testar no browser

Em http://localhost:8010, abre **Utilizadores**:

1. A lista mostra o **Tipo**; o João Pereira aparece *Suspenso* e o Pedro Santos *Pendente*.
2. **Novo utilizador:** nome `Teste`, email `teste@email.pt`, palavra-passe com 8 ou mais caracteres. Aparece *Ativo*.
3. Tenta criar outro com o mesmo email: tem de dizer *Este email já está registado*.
4. **Ver → Editar:** muda o nome e guarda, deixando a palavra-passe vazia.
5. **Ver → Suspender:** escreve um motivo e 3 dias. Numa janela privada, tenta entrar com `teste@email.pt`: tem de ser recusado.
6. **Ver → Ativar** e volta a tentar: agora entra. No painel dele já aparece o **Último login**.
7. **Ver → Eliminar:** desaparece da lista, mas a linha continua na base de dados:

```bash
docker exec cleanserve-web-mysql-1 sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "SELECT id, email, status FROM vollink.user"'
```

Tem de aparecer `teste@email.pt` com `status` 0.

No painel da **tua** conta só há o botão *Editar*.

---

### Passo 10 — Guardar

```bash
git add -A . ../Docs/diario-pair-programming.md
```

```bash
git commit -m "feat(backend): complete users CRUD with soft delete and suspension"
```

### Notas

- Um email de uma conta eliminada continua ocupado (a linha existe).
- *Ativar* uma conta pendente também a aprova.
- O *Novo utilizador*, o *Editar* e o *Eliminar* não estão nos mockups, mas o CRUD completo exige-os.
- Quando fizermos os testes, a base de dados de testes também vai precisar desta migration.
- **A seguir:** RBAC (`accessBackoffice`), depois a validação de empresas e a moderação de eventos com dados reais.

---

## Entrada 18 — 2027-01-02 09:55 — Empresas, eventos e dashboard com dados reais

### O que falta e porquê

O que ainda respondia *Disponível depois de criarmos as tabelas* eram quatro botões, e as páginas deles usavam dados de exemplo:

| Onde | Botão | Requisito | Depois deste guia |
|---|---|---|---|
| Empresas | **Validar** | RF-BO-06 | aprova a conta e envia email |
| Empresas | **Rejeitar** | RF-BO-06 | pede o motivo, rejeita e envia email |
| Eventos | **Cancelar evento** | RF-BO-02 | `PUBLISHED` → `CANCELLED` |
| Eventos | **Arquivar evento** | RF-BO-02 | passa a `ARCHIVED` |
| Dashboard | números e listas | RF-BO-04 | contados na base de dados |

Não há *Criar* nem *Editar* eventos no back-office: a especificação só dá a criação de eventos às empresas (no front-office); o SysAdmin **modera**. As empresas são contas, e essas já se criam, editam e eliminam em **Utilizadores**.

### Antes de começar

Em `web/`, guarda o diário e abre um ramo novo:

```bash
git add ../Docs/diario-pair-programming.md
```

```bash
git commit -m "docs: add moderation guide to the diary"
```

```bash
git switch -c feat/moderation
```

Como da outra vez: copia o código **do diário aberto no editor**; *ficheiro completo* quer dizer apagar tudo e colar; o MySQL é o `cleanserve-web-mysql-1`. Para verificar a sintaxe do que mudaste:

```bash
git ls-files -m -o --exclude-standard '*.php' | xargs -n1 cleanserve php -l
```

---

### Passo 1 — Tabelas `event`, `shift` e `application`

Duas migrations: uma cria as tabelas, a outra mete dados de demonstração. Cria-as **por esta ordem**:

```bash
cleanserve php yii migrate/create create_event_tables
```

```bash
cleanserve php yii migrate/create seed_demo_events
```

No ficheiro `m..._create_event_tables.php`, apaga o que está **entre as chavetas da classe** e cola:

```php
    public function safeUp()
    {
        $this->createTable('{{%event}}', [
            'id' => $this->primaryKey(),
            'creator_id' => $this->integer()->notNull(),
            'title' => $this->string(150)->notNull(),
            'description' => $this->text()->notNull(),
            'category' => $this->string(50)->notNull(),
            'location' => $this->string(150)->notNull(),
            'required_skills' => $this->string(255),
            'start_time' => $this->dateTime()->notNull(),
            'end_time' => $this->dateTime()->notNull(),
            'application_deadline' => $this->dateTime()->notNull(),
            'capacity' => $this->integer()->notNull(),
            'status' => $this->string(15)->notNull()->defaultValue('DRAFT'),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->addForeignKey('fk-event-creator_id', '{{%event}}', 'creator_id', '{{%user}}', 'id', 'RESTRICT');

        $this->createTable('{{%shift}}', [
            'id' => $this->primaryKey(),
            'event_id' => $this->integer()->notNull(),
            'name' => $this->string(50),
            'start_time' => $this->dateTime()->notNull(),
            'end_time' => $this->dateTime()->notNull(),
            'capacity' => $this->integer()->notNull()->defaultValue(1),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->addForeignKey('fk-shift-event_id', '{{%shift}}', 'event_id', '{{%event}}', 'id', 'CASCADE');

        $this->createTable('{{%application}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'event_id' => $this->integer()->notNull(),
            'shift_id' => $this->integer()->notNull(),
            'submitted_at' => $this->dateTime()->notNull(),
            'status' => $this->string(15)->notNull()->defaultValue('PENDING'),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->addForeignKey('fk-application-user_id', '{{%application}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-application-event_id', '{{%application}}', 'event_id', '{{%event}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-application-shift_id', '{{%application}}', 'shift_id', '{{%shift}}', 'id', 'CASCADE');
        $this->createIndex('uq-application-user-shift', '{{%application}}', ['user_id', 'shift_id'], true);
    }

    public function safeDown()
    {
        // pela ordem inversa, por causa das chaves estrangeiras
        $this->dropTable('{{%application}}');
        $this->dropTable('{{%shift}}');
        $this->dropTable('{{%event}}');
    }
```

No ficheiro `m..._seed_demo_events.php`, faz o mesmo com:

```php
    // email => [nome, user.status, account_status, data de registo, localização, website, descrição]
    private const COMPANIES = [
        'maria@horizonte.pt' => ['Associação Horizonte', 10, 'APPROVED', '2025-06-21', 'Leiria', 'www.horizonte.pt', 'Associação de apoio à comunidade.'],
        'voluntariado@cm-leiria.pt' => ['Câmara Municipal de Leiria', 9, 'PENDING', '2026-11-16', 'Leiria', 'www.cm-leiria.pt', 'Entidade municipal responsável por iniciativas locais de voluntariado.'],
        'pedro@gruposol.pt' => ['Grupo Sol', 9, 'PENDING', '2026-11-18', 'Marinha Grande', 'www.gruposol.pt', 'Grupo empresarial com programa de responsabilidade social.'],
        'rita@refoodleiria.pt' => ['Refood Leiria', 9, 'REJECTED', '2026-10-02', 'Leiria', 'www.re-food.org', 'Recolha e distribuição de excedentes alimentares.'],
        'geral@verdefuturo.pt' => ['Verde Futuro', 9, 'SUSPENDED', '2026-09-11', 'Pombal', 'www.verdefuturo.pt', 'Associação ambiental.'],
    ];

    // [email da empresa, título, estado, dia, categoria]
    private const EVENTS = [
        ['maria@horizonte.pt', 'Limpeza da praia', 'PUBLISHED', '2026-11-24', 'Apoio comunitário'],
        ['voluntariado@cm-leiria.pt', 'Banco alimentar', 'DRAFT', '2026-11-28', 'Apoio social'],
        ['pedro@gruposol.pt', 'Plantação de árvores', 'CANCELLED', '2026-12-02', 'Ambiente'],
        ['maria@horizonte.pt', 'Apoio a idosos', 'COMPLETED', '2026-11-10', 'Apoio social'],
        ['rita@refoodleiria.pt', 'Recolha de roupa', 'ARCHIVED', '2026-10-05', 'Apoio social'],
        ['voluntariado@cm-leiria.pt', 'Workshop de CV', 'PUBLISHED', '2026-12-12', 'Formação'],
    ];

    // contas que esta migration cria (as outras já existiam)
    private const NEW_ACCOUNTS = ['voluntariado@cm-leiria.pt', 'geral@verdefuturo.pt'];

    public function safeUp()
    {
        $ids = [];
        foreach (self::COMPANIES as $email => $company) {
            $ids[$email] = $this->saveCompany($email, $company);
        }

        $shifts = [];
        foreach (self::EVENTS as [$email, $title, $status, $day, $category]) {
            $company = self::COMPANIES[$email];
            $this->insert('{{%event}}', [
                'creator_id' => $ids[$email],
                'title' => $title,
                'description' => "Atividade de voluntariado aberta à comunidade, organizada por {$company[0]}.",
                'category' => $category,
                'location' => $company[4],
                'start_time' => "$day 09:00:00",
                'end_time' => "$day 13:00:00",
                'application_deadline' => date('Y-m-d 23:59:00', strtotime("$day -2 days")),
                'capacity' => 50,
                'status' => $status,
                'created_at' => time(),
                'updated_at' => time(),
            ]);
            $eventId = (int) $this->db->getLastInsertID();

            $this->insert('{{%shift}}', [
                'event_id' => $eventId,
                'name' => 'Turno da manhã',
                'start_time' => "$day 09:00:00",
                'end_time' => "$day 13:00:00",
                'capacity' => 24,
                'created_at' => time(),
                'updated_at' => time(),
            ]);
            $shifts[$title] = [$eventId, (int) $this->db->getLastInsertID()];
        }

        $this->seedApplications($shifts);
    }

    public function safeDown()
    {
        $ids = (new \yii\db\Query())->select('id')->from('{{%user}}')
            ->where(['email' => array_keys(self::COMPANIES)])->column($this->db);

        // os turnos e as candidaturas desaparecem com o evento (CASCADE)
        $this->delete('{{%event}}', ['creator_id' => $ids]);
        $this->delete('{{%user}}', ['email' => self::NEW_ACCOUNTS]);
    }

    /** Cria ou atualiza a conta e o perfil de uma empresa; devolve o id. */
    private function saveCompany(string $email, array $company): int
    {
        [$name, $status, $accountStatus, $registered, $location, $website, $description] = $company;

        $id = (new \yii\db\Query())->select('id')->from('{{%user}}')->where(['email' => $email])->scalar($this->db);

        if ($id === false) {
            $security = Yii::$app->security;
            $this->insert('{{%user}}', [
                'username' => $name,
                'auth_key' => $security->generateRandomString(),
                'password_hash' => $security->generatePasswordHash($security->generateRandomString()),
                'email' => $email,
                'status' => $status,
                'created_at' => strtotime($registered),
                'updated_at' => time(),
            ]);
            $id = $this->db->getLastInsertID();
        } else {
            $this->update('{{%user}}', ['status' => $status, 'created_at' => strtotime($registered)], ['id' => $id]);
        }

        $profile = [
            'name' => $name,
            'account_type' => 'COMPANY',
            'account_status' => $accountStatus,
            'location' => $location,
            'website' => $website,
            'description' => $description,
            'rejection_reason' => $accountStatus === 'REJECTED' ? 'Dados da organização por confirmar.' : null,
            'suspended_until' => $accountStatus === 'SUSPENDED' ? date('Y-m-d H:i:s', strtotime('+1 year')) : null,
            'suspension_reason' => $accountStatus === 'SUSPENDED' ? 'Conta de demonstração suspensa.' : null,
            'updated_at' => time(),
        ];

        $exists = (new \yii\db\Query())->from('{{%user_details}}')->where(['user_id' => $id])->exists($this->db);
        if ($exists) {
            $this->update('{{%user_details}}', $profile, ['user_id' => $id]);
        } else {
            $this->insert('{{%user_details}}', $profile + ['user_id' => $id, 'created_at' => time()]);
        }

        return (int) $id;
    }

    /** Algumas candidaturas de voluntários de demonstração, para haver contagens. */
    private function seedApplications(array $shifts): void
    {
        $volunteers = (new \yii\db\Query())->select('id')->from('{{%user}}')
            ->where(['email' => ['ana.silva@email.pt', 'joao.pereira@email.pt', 'carlos.mendes@email.pt']])
            ->column($this->db);

        foreach (['Limpeza da praia', 'Workshop de CV'] as $title) {
            [$eventId, $shiftId] = $shifts[$title];

            foreach ($volunteers as $userId) {
                $this->insert('{{%application}}', [
                    'user_id' => $userId,
                    'event_id' => $eventId,
                    'shift_id' => $shiftId,
                    'submitted_at' => date('Y-m-d H:i:s'),
                    'status' => 'PENDING',
                    'created_at' => time(),
                    'updated_at' => time(),
                ]);
            }
        }
    }
```

Esta segunda migration dá nomes de organização às três empresas de demonstração (Maria Costa passa a *Associação Horizonte*, Pedro Santos a *Grupo Sol*, Rita Nunes a *Refood Leiria*), cria mais duas, seis eventos com um turno cada e algumas candidaturas.

```bash
cleanserve php yii migrate
```

**Verificar:** `2 migrations were applied`.

---

### Passo 2 — Modelos, com o Gii na consola

O Gii também funciona na linha de comandos (e assim não apanhas o defeito do `<script>` no browser):

```bash
cleanserve php yii gii/model --tableName=event --modelClass=Event --ns='common\models' --interactive=0
```

```bash
cleanserve php yii gii/model --tableName=shift --modelClass=Shift --ns='common\models' --interactive=0
```

```bash
cleanserve php yii gii/model --tableName=application --modelClass=Application --ns='common\models' --interactive=0
```

`Shift.php` e `Application.php` ficam **como o Gii os gerou** (abre-os e vê as `rules()` e as relações que saíram das chaves estrangeiras).

`web/common/models/Event.php` (ficheiro completo: junta as constantes de estado e as regras de moderação)

```php
<?php

declare(strict_types=1);

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Evento de voluntariado.
 *
 * @property int $id
 * @property int $creator_id
 * @property string $title
 * @property string $description
 * @property string $category
 * @property string $location
 * @property string $start_time
 * @property string $end_time
 * @property string $application_deadline
 * @property int $capacity
 * @property string $status
 *
 * @property User $creator
 * @property Shift[] $shifts
 * @property Application[] $applications
 */
class Event extends ActiveRecord
{
    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_PUBLISHED = 'PUBLISHED';
    public const STATUS_CANCELLED = 'CANCELLED';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_ARCHIVED = 'ARCHIVED';

    public static function tableName(): string
    {
        return '{{%event}}';
    }

    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function rules(): array
    {
        return [
            [['creator_id', 'title', 'description', 'category', 'location', 'start_time', 'end_time', 'application_deadline', 'capacity'], 'required'],
            ['title', 'string', 'max' => 150],
            ['category', 'string', 'max' => 50],
            ['location', 'string', 'max' => 150],
            ['capacity', 'integer', 'min' => 1],
            ['status', 'in', 'range' => array_keys(self::statusLabels())],
            ['end_time', 'compare', 'compareAttribute' => 'start_time', 'operator' => '>'],
            ['application_deadline', 'compare', 'compareAttribute' => 'start_time', 'operator' => '<='],
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_DRAFT => 'Rascunho',
            self::STATUS_PUBLISHED => 'Publicado',
            self::STATUS_CANCELLED => 'Cancelado',
            self::STATUS_COMPLETED => 'Concluído',
            self::STATUS_ARCHIVED => 'Arquivado',
        ];
    }

    public function getStatusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    /** Só se cancela um evento publicado. */
    public function canCancel(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /** Arquiva-se o que já esteve público. */
    public function canArchive(): bool
    {
        return in_array($this->status, [self::STATUS_PUBLISHED, self::STATUS_CANCELLED, self::STATUS_COMPLETED], true);
    }

    public function getCreator(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'creator_id']);
    }

    public function getShifts(): ActiveQuery
    {
        return $this->hasMany(Shift::class, ['event_id' => 'id']);
    }

    public function getApplications(): ActiveQuery
    {
        return $this->hasMany(Application::class, ['event_id' => 'id']);
    }
}
```

---

### Passo 3 — Empresas: validar e rejeitar

Cria `web/backend/models/RejectForm.php`:

```php
<?php

declare(strict_types=1);

namespace backend\models;

use common\models\User;
use common\models\UserDetails;
use Yii;
use yii\base\Model;

/**
 * Rejeição de uma conta de empresa, com o motivo (RF-BO-06).
 */
class RejectForm extends Model
{
    public string $reason = '';

    public function rules(): array
    {
        return [
            ['reason', 'trim'],
            ['reason', 'required'],
            ['reason', 'string', 'max' => 255],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'reason' => 'Motivo da rejeição',
        ];
    }

    public function apply(User $user): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            $user->status = User::STATUS_INACTIVE;
            $user->save(false);

            $user->details->account_status = UserDetails::STATUS_REJECTED;
            $user->details->rejection_reason = $this->reason;
            $user->details->save(false);

            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }

        return true;
    }
}
```

`web/backend/controllers/CompanyController.php` (ficheiro completo)

```php
<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\RejectForm;
use common\models\User;
use common\models\UserDetails;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class CompanyController extends Controller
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
                'actions' => [
                    'approve' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $q = trim((string) Yii::$app->request->get('q', ''));
        $status = (string) Yii::$app->request->get('status', '');

        $query = $this->companies()
            ->andFilterWhere(['or', ['like', 'user_details.name', $q], ['like', 'user.email', $q]])
            ->andFilterWhere(['user_details.account_status' => $status])
            ->orderBy(['user_details.name' => SORT_ASC]);

        return $this->render('index', [
            'dataProvider' => new ActiveDataProvider([
                'query' => $query,
                'pagination' => ['pageSize' => 10],
                'sort' => false,
            ]),
            'q' => $q,
            'status' => $status,
        ]);
    }

    /** Valida uma conta de empresa pendente (ou antes rejeitada). */
    public function actionApprove(int $id): Response
    {
        $user = $this->findModel($id);
        $allowed = [UserDetails::STATUS_PENDING, UserDetails::STATUS_REJECTED];

        if (!in_array($user->details->account_status, $allowed, true)) {
            Yii::$app->session->setFlash('error', 'Esta empresa não está à espera de validação.');
            return $this->redirect(['index']);
        }

        $user->status = User::STATUS_ACTIVE;
        $user->save(false);

        $user->details->account_status = UserDetails::STATUS_APPROVED;
        $user->details->rejection_reason = null;
        $user->details->save(false);

        $this->notify($user, 'A tua conta foi aprovada', 'A conta da tua organização no VolLink foi aprovada.');
        Yii::$app->session->setFlash('success', 'Empresa validada.');

        return $this->redirect(['index']);
    }

    public function actionReject(int $id): string|Response
    {
        $user = $this->findModel($id);

        if ($user->details->account_status !== UserDetails::STATUS_PENDING) {
            Yii::$app->session->setFlash('error', 'Só se rejeitam empresas pendentes.');
            return $this->redirect(['index']);
        }

        $model = new RejectForm();

        if ($model->load(Yii::$app->request->post()) && $model->apply($user)) {
            $this->notify($user, 'A tua conta foi rejeitada', 'Motivo: ' . $model->reason);
            Yii::$app->session->setFlash('success', 'Empresa rejeitada.');
            return $this->redirect(['index']);
        }

        return $this->render('reject', ['model' => $model, 'user' => $user]);
    }

    /** Em desenvolvimento o email fica guardado em backend/runtime/mail. */
    private function notify(User $user, string $subject, string $body): void
    {
        Yii::$app->mailer->compose()
            ->setFrom([Yii::$app->params['senderEmail'] => 'VolLink'])
            ->setTo($user->email)
            ->setSubject($subject)
            ->setTextBody($body)
            ->send();
    }

    /** Contas de empresa que não foram eliminadas. */
    private function companies(): \yii\db\ActiveQuery
    {
        return User::find()
            ->joinWith('details')
            ->where(['user_details.account_type' => UserDetails::TYPE_COMPANY])
            ->andWhere(['!=', 'user.status', User::STATUS_DELETED]);
    }

    protected function findModel(int $id): User
    {
        $model = $this->companies()->andWhere(['user.id' => $id])->one();

        if ($model === null) {
            throw new NotFoundHttpException('Empresa não encontrada.');
        }

        return $model;
    }
}
```

`web/backend/views/company/index.php` (ficheiro completo)

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var string $q */
/** @var string $status */

use backend\helpers\Ui;
use common\models\User;
use common\models\UserDetails;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Empresas';
$this->params['subtitle'] = 'Validar organizações e consultar contas';

$states = ['PENDING' => 'PENDING', 'APPROVED' => 'APPROVED', 'REJECTED' => 'REJECTED', 'SUSPENDED' => 'SUSPENDED'];

$website = function (?string $url): string {
    if ($url === null || $url === '') {
        return '—';
    }
    $href = preg_match('#^https?://#i', $url) ? $url : 'https://' . $url;

    return Html::a(Html::encode($url), $href, ['target' => '_blank', 'rel' => 'noopener']);
};
?>
<div class="card">
    <div class="card-body">
        <?= Html::beginForm(['company/index'], 'get', ['class' => 'form-row']) ?>
        <div class="col-md-8">
            <?= Html::textInput('q', $q, ['class' => 'form-control', 'placeholder' => 'Pesquisar empresa ou email']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::dropDownList('status', $status, $states, ['class' => 'form-control', 'prompt' => 'Todos']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-teal btn-block']) ?>
        </div>
        <?= Html::endForm() ?>
    </div>
</div>

<div class="card">
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'layout' => "{items}\n{summary}\n{pager}",
            'summary' => 'A mostrar {begin}–{end} de {totalCount}',
            'emptyText' => 'Nenhuma empresa encontrada.',
            'tableOptions' => ['class' => 'table table-hover mb-0'],
            'pager' => ['class' => LinkPager::class],
            'columns' => [
                ['label' => 'Empresa', 'format' => 'raw', 'value' => fn (User $user) => Ui::person($user->name)],
                ['label' => 'Email', 'value' => 'email'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn (User $user) => Ui::badge($user->details->account_status)],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn (User $user) => Html::button('Ver', [
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data' => ['toggle' => 'modal', 'target' => '#company-' . $user->id],
                    ]),
                ],
            ],
        ]) ?>
    </div>
</div>

<?php foreach ($dataProvider->getModels() as $user) : ?>
    <?php
    $details = $user->details;
    $footer = '';

    if ($details->account_status === UserDetails::STATUS_PENDING) {
        $footer .= Html::a('Rejeitar', ['reject', 'id' => $user->id], ['class' => 'btn btn-danger']);
    }

    if (in_array($details->account_status, [UserDetails::STATUS_PENDING, UserDetails::STATUS_REJECTED], true)) {
        $footer .= Html::a('Validar', ['approve', 'id' => $user->id], [
            'class' => 'btn btn-teal',
            'data' => ['method' => 'post'],
        ]);
    }
    ?>
    <?= $this->render('//layouts/_drawer', [
        'id' => 'company-' . $user->id,
        'header' => Ui::avatar($user->name)
            . '<div class="mr-auto ml-2"><h5 class="mb-1">' . Html::encode($user->name) . '</h5>'
            . Ui::badge($details->account_status)
            . '<div class="small text-muted">' . Html::encode($user->email) . '</div></div>',
        'body' => '<h6 class="font-weight-bold">Informação da empresa</h6>'
            . '<p class="text-muted">' . Html::encode($details->description) . '</p>'
            . DetailView::widget([
                'model' => $user,
                'options' => ['class' => 'table vl-detail'],
                'attributes' => [
                    ['label' => 'Website', 'format' => 'raw', 'value' => $website($details->website)],
                    ['label' => 'Localização', 'value' => $details->location ?: '—'],
                    ['label' => 'Data de registo', 'value' => date('d/m/Y', $user->created_at)],
                    ['label' => 'Estado', 'format' => 'raw', 'value' => Ui::badge($details->account_status)],
                    [
                        'label' => 'Motivo',
                        'value' => $details->rejection_reason,
                        'visible' => $details->account_status === UserDetails::STATUS_REJECTED,
                    ],
                ],
            ]),
        'footer' => $footer,
    ]) ?>
<?php endforeach ?>
```

Cria `web/backend/views/company/reject.php`:

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\RejectForm $model */
/** @var common\models\User $user */

use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

$this->title = 'Rejeitar empresa';
$this->params['subtitle'] = $user->name . ' (' . $user->email . ')';
?>
<div class="card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>

        <?= $form->field($model, 'reason')->textarea(['rows' => 3, 'maxlength' => 255]) ?>

        <?= Html::submitButton('Rejeitar', ['class' => 'btn btn-danger']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-link']) ?>

        <?php ActiveForm::end(); ?>
    </div>
</div>
```

Uma empresa não é uma tabela à parte: é um `user` com `account_type = COMPANY` no perfil.

---

### Passo 4 — Eventos: cancelar e arquivar

`web/backend/controllers/EventController.php` (ficheiro completo)

```php
<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Event;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class EventController extends Controller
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
                'actions' => [
                    'cancel' => ['POST'],
                    'archive' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $q = trim((string) Yii::$app->request->get('q', ''));
        $status = (string) Yii::$app->request->get('status', '');

        $query = Event::find()
            ->with(['creator.details', 'shifts', 'applications']) // evita uma consulta por linha
            ->andFilterWhere(['like', 'title', $q])
            ->andFilterWhere(['status' => $status])
            ->orderBy(['id' => SORT_ASC]);

        return $this->render('index', [
            'dataProvider' => new ActiveDataProvider([
                'query' => $query,
                'pagination' => ['pageSize' => 10],
                'sort' => false,
            ]),
            'q' => $q,
            'status' => $status,
        ]);
    }

    /** Moderação: cancela um evento publicado (RF-BO-02). */
    public function actionCancel(int $id): Response
    {
        $event = $this->findModel($id);

        if (!$event->canCancel()) {
            Yii::$app->session->setFlash('error', 'Só se cancelam eventos publicados.');
        } else {
            $event->status = Event::STATUS_CANCELLED;
            $event->save(false);
            Yii::$app->session->setFlash('success', 'Evento cancelado.');
        }

        return $this->redirect(['index']);
    }

    public function actionArchive(int $id): Response
    {
        $event = $this->findModel($id);

        if (!$event->canArchive()) {
            Yii::$app->session->setFlash('error', 'Este evento não pode ser arquivado.');
        } else {
            $event->status = Event::STATUS_ARCHIVED;
            $event->save(false);
            Yii::$app->session->setFlash('success', 'Evento arquivado.');
        }

        return $this->redirect(['index']);
    }

    protected function findModel(int $id): Event
    {
        $model = Event::findOne($id);

        if ($model === null) {
            throw new NotFoundHttpException('Evento não encontrado.');
        }

        return $model;
    }
}
```

`web/backend/views/event/index.php` (ficheiro completo)

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var string $q */
/** @var string $status */

use backend\helpers\Ui;
use common\models\Event;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Eventos';
$this->params['subtitle'] = 'Consultar e moderar eventos da plataforma';

$when = fn (string $value) => date('d/m/Y, H:i', strtotime($value));
?>
<div class="card">
    <div class="card-body">
        <?= Html::beginForm(['event/index'], 'get', ['class' => 'form-row']) ?>
        <div class="col-md-8">
            <?= Html::textInput('q', $q, ['class' => 'form-control', 'placeholder' => 'Pesquisar evento']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::dropDownList('status', $status, Event::statusLabels(), ['class' => 'form-control', 'prompt' => 'Todos']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-teal btn-block']) ?>
        </div>
        <?= Html::endForm() ?>
    </div>
</div>

<div class="card">
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'layout' => "{items}\n{summary}\n{pager}",
            'summary' => 'A mostrar {begin}–{end} de {totalCount}',
            'emptyText' => 'Nenhum evento encontrado.',
            'tableOptions' => ['class' => 'table table-hover mb-0'],
            'pager' => ['class' => LinkPager::class],
            'columns' => [
                ['label' => 'Evento', 'value' => 'title'],
                ['label' => 'Empresa', 'value' => fn (Event $event) => $event->creator->name],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn (Event $event) => Ui::badge($event->statusLabel)],
                ['label' => 'Data', 'value' => fn (Event $event) => date('d/m/Y', strtotime($event->start_time))],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn (Event $event) => Html::button('Ver', [
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data' => ['toggle' => 'modal', 'target' => '#event-' . $event->id],
                    ]),
                ],
            ],
        ]) ?>
    </div>
</div>

<?php foreach ($dataProvider->getModels() as $event) : ?>
    <?php
    $shifts = '';
    foreach ($event->shifts as $shift) {
        $shifts .= '<div class="border rounded p-3 mb-2 d-flex justify-content-between align-items-center">'
            . '<div><strong>' . Html::encode($shift->name ?: 'Turno') . '</strong><div class="small text-muted">'
            . date('H:i', strtotime($shift->start_time)) . ' — ' . date('H:i', strtotime($shift->end_time))
            . '</div></div><span class="small text-muted">' . (int) $shift->capacity . ' vagas</span></div>';
    }

    $footer = '';
    if ($event->canArchive()) {
        $footer .= Html::a('Arquivar evento', ['archive', 'id' => $event->id], [
            'class' => 'btn btn-outline-secondary',
            'data' => ['method' => 'post', 'confirm' => 'Arquivar este evento?'],
        ]);
    }
    if ($event->canCancel()) {
        $footer .= Html::a('Cancelar evento', ['cancel', 'id' => $event->id], [
            'class' => 'btn btn-danger',
            'data' => ['method' => 'post', 'confirm' => 'Cancelar este evento?'],
        ]);
    }
    ?>
    <?= $this->render('//layouts/_drawer', [
        'id' => 'event-' . $event->id,
        'header' => '<div class="mr-auto"><h5 class="mb-0">' . Html::encode($event->title) . ' ' . Ui::badge($event->statusLabel) . '</h5>'
            . '<small class="text-muted">' . Html::encode($event->creator->name) . '</small></div>',
        'body' => '<h6 class="font-weight-bold">Descrição</h6>'
            . '<p class="text-muted">' . Html::encode($event->description) . '</p>'
            . DetailView::widget([
                'model' => $event,
                'options' => ['class' => 'table vl-detail'],
                'attributes' => [
                    ['label' => 'Categoria', 'value' => $event->category],
                    ['label' => 'Localização', 'value' => $event->location],
                    ['label' => 'Início', 'value' => $when($event->start_time)],
                    ['label' => 'Fim', 'value' => $when($event->end_time)],
                    ['label' => 'Prazo de candidatura', 'value' => date('d/m/Y', strtotime($event->application_deadline))],
                    ['label' => 'Capacidade', 'value' => $event->capacity . ' voluntários'],
                    ['label' => 'Candidaturas', 'value' => count($event->applications)],
                ],
            ])
            . '<h6 class="font-weight-bold">Turnos</h6>' . ($shifts ?: '<p class="text-muted">Sem turnos.</p>'),
        'footer' => $footer,
    ]) ?>
<?php endforeach ?>
```

Os botões só aparecem quando a mudança de estado é permitida, e o controller volta a confirmar no servidor.

---

### Passo 5 — Dashboard

`web/backend/controllers/SiteController.php` (ficheiro completo: sai o `actionNotYet`)

```php
<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Application;
use common\models\Event;
use common\models\LoginForm;
use common\models\User;
use common\models\UserDetails;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ErrorAction;
use yii\web\Response;

/**
 * Site controller
 */
class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['login', 'error'],
                        'allow' => true,
                    ],
                    [
                        'actions' => ['logout', 'index'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
                // quem não fez login não vê o menu do back-office
                'layout' => Yii::$app->user->isGuest ? 'blank' : 'main',
            ],
        ];
    }

    /**
     * Dashboard: estatísticas básicas (RF-BO-04).
     */
    public function actionIndex(): string
    {
        $pending = User::find()
            ->joinWith('details')
            ->where([
                'user_details.account_type' => UserDetails::TYPE_COMPANY,
                'user_details.account_status' => UserDetails::STATUS_PENDING,
            ])
            ->andWhere(['!=', 'user.status', User::STATUS_DELETED])
            ->orderBy(['user.created_at' => SORT_ASC]);

        return $this->render('index', [
            'totals' => [
                'users' => User::find()->where(['!=', 'status', User::STATUS_DELETED])->count(),
                'pending' => (clone $pending)->count(),
                'events' => Event::find()->where(['status' => Event::STATUS_PUBLISHED])->count(),
                'applications' => Application::find()->count(),
            ],
            'companies' => new ActiveDataProvider([
                'query' => $pending->limit(5),
                'pagination' => false,
                'sort' => false,
            ]),
            'events' => new ActiveDataProvider([
                'query' => Event::find()->with('creator.details')->orderBy(['id' => SORT_DESC])->limit(3),
                'pagination' => false,
                'sort' => false,
            ]),
        ]);
    }

    /**
     * Login action.
     *
     * @return string|Response
     */
    public function actionLogin(): string|Response
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $this->layout = 'blank';

        $model = new LoginForm();
        $model->rememberMe = false;
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';

        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout(): Response
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }
}
```

`web/backend/views/site/index.php` (ficheiro completo)

```php
<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var array<string, int|string> $totals */
/** @var yii\data\ActiveDataProvider $companies */
/** @var yii\data\ActiveDataProvider $events */

use backend\helpers\Ui;
use common\models\Event;
use common\models\User;
use hail812\adminlte\widgets\InfoBox;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = 'Dashboard';
$this->params['subtitle'] = 'Visão geral da plataforma';

// [texto, número, ícone, cor]
$stats = [
    ['Utilizadores', $totals['users'], 'fas fa-users', 'teal'],
    ['Empresas pendentes', $totals['pending'], 'fas fa-clipboard-list', 'warning'],
    ['Eventos publicados', $totals['events'], 'fas fa-calendar-check', 'teal'],
    ['Candidaturas', $totals['applications'], 'fas fa-check-square', 'teal'],
];
?>
<div class="row">
    <?php foreach ($stats as [$text, $number, $icon, $color]) : ?>
        <div class="col-md-6 col-xl-3">
            <?= InfoBox::widget([
                'text' => $text,
                'number' => (string) $number,
                'icon' => $icon,
                'iconTheme' => $color,
                'options' => ['class' => 'info-box vl-stat'],
            ]) ?>
        </div>
    <?php endforeach ?>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center">
        <h3 class="card-title">Empresas pendentes</h3>
        <?= Html::a('Ver todas <i class="fas fa-arrow-right"></i>', ['company/index'], ['class' => 'ml-auto']) ?>
    </div>
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $companies,
            'summary' => '',
            'tableOptions' => ['class' => 'table mb-0'],
            'columns' => [
                ['label' => 'Empresa', 'format' => 'raw', 'value' => fn (User $user) => Ui::person($user->name)],
                ['label' => 'Email', 'value' => 'email'],
                ['label' => 'Data', 'value' => fn (User $user) => date('d/m/Y', $user->created_at)],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn (User $user) => Ui::badge($user->details->account_status)],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn (User $user) => Html::a('Validar', ['company/index', 'q' => $user->email], ['class' => 'btn btn-outline-secondary btn-sm']),
                ],
            ],
        ]) ?>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center">
        <h3 class="card-title">Eventos recentes</h3>
        <?= Html::a('Ver todos <i class="fas fa-arrow-right"></i>', ['event/index'], ['class' => 'ml-auto']) ?>
    </div>
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $events,
            'summary' => '',
            'tableOptions' => ['class' => 'table mb-0'],
            'columns' => [
                ['label' => 'Evento', 'value' => 'title'],
                ['label' => 'Empresa', 'value' => fn (Event $event) => $event->creator->name],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn (Event $event) => Ui::badge($event->statusLabel)],
                ['label' => 'Data', 'value' => fn (Event $event) => date('d/m/Y', strtotime($event->start_time))],
                ['label' => 'Ação', 'format' => 'raw', 'value' => fn (Event $event) => Html::a('Ver', ['event/index', 'q' => $event->title])],
            ],
        ]) ?>
    </div>
</div>
```

---

### Passo 6 — Apagar os dados de exemplo

```bash
git rm backend/models/SampleData.php
```

Confirma que já nada os usa (não deve escrever nada):

```bash
git grep -n "SampleData\|not-yet" -- backend
```

---

### Passo 7 — Testar no browser

1. **Dashboard:** 2 empresas pendentes, 2 eventos publicados; os números batem com as listas.
2. **Empresas → Câmara Municipal de Leiria → Ver → Validar:** passa a `APPROVED`.
3. **Empresas → Grupo Sol → Ver → Rejeitar:** escreve um motivo; no painel aparece o motivo.
4. Os dois emails ficaram guardados em `backend/runtime/mail/` (em desenvolvimento não são enviados).
5. **Eventos → Limpeza da praia → Ver → Cancelar evento:** passa a *Cancelado* e o botão desaparece.
6. No mesmo evento, **Arquivar evento:** passa a *Arquivado*.
7. **Banco alimentar** (rascunho) não tem botões: o SysAdmin não mexe em rascunhos.

---

### Passo 8 — Guardar

```bash
git add -A . ../Docs/diario-pair-programming.md
```

```bash
git commit -m "feat(backend): company validation, event moderation and real dashboard"
```

### Notas

- O dashboard mostra em *Eventos recentes* os três criados por último, por isso não são os mesmos do mockup.
- As candidaturas são poucas (as de demonstração), não os 312 do mockup.
- As **horas** do RF-BO-04 precisam da tabela `attendance`, que só faz sentido quando houver presenças.
- Continua a faltar o **RBAC**: qualquer conta ativa entra no back-office. É o próximo guia.

---

## Entrada 19 — 2027-01-02 10:14 — `Class "backend\models\SampleData" not found`

**Causa:** dois blocos da Entrada 18 foram colados no ficheiro errado.

- o código do `SiteController` ficou em `backend/controllers/CompanyController.php`;
- o código da vista de **eventos** ficou em `backend/views/company/index.php`.

Por isso o `SiteController.php` continuava a usar o `SampleData`, que já tinha sido apagado no Passo 6.

**Correção** (em `web/`, **primeiro** levar o código para o sítio certo):

```bash
cp backend/controllers/CompanyController.php backend/controllers/SiteController.php
```

```bash
cp backend/views/company/index.php backend/views/event/index.php
```

Depois colar o que falta, do Passo 3 da Entrada 18: `CompanyController.php` e `views/company/index.php`.

Apagar também duas cópias antigas com a extensão mal escrita (`.ph`):

```bash
git rm backend/views/company/index.ph backend/assets/AppAsset.ph
```

**Verificar:** `git grep -n "SampleData\|not-yet" -- backend` não escreve nada.

**Se quiseres evitar a colagem:** estes dois comandos (em `web/`) tiram o código diretamente das linhas do diário, sem copiar à mão:

```bash
sed -n '6572,6704p' ../Docs/diario-pair-programming.md > backend/controllers/CompanyController.php
```

```bash
sed -n '6710,6824p' ../Docs/diario-pair-programming.md > backend/views/company/index.php
```
