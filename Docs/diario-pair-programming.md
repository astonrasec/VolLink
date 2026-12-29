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
