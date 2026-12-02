# Guia do projeto — InfotecSoft Treinamentos (leia antes de mexer)

> Para IAs e desenvolvedores. Idioma do portal, mensagens e comentários: **português (Brasil)**. Nomes de código (classes, métodos, colunas): inglês.
> Portal no ar em **https://infotecsoft.zenim.me** (Hostinger). **https://zenim.me** = página de venda do produto Zenim (`landing/index.html`); links antigos de zenim.me redirecionam para o portal. Pasta no PC: `C:\InfotecSoft-Treinamentos`.

## O que é
Portal de videoaulas dos sistemas que a InfotecSoft atende. Sistemas atuais: Fusion Web, Fusion Desktop, E-Trade, Avante, Balanças e Conhecimento fiscal (sistemas novos são criados pelo próprio portal). Os vídeos ficam no **YouTube** e tocam dentro do portal; envio de arquivo de vídeo só para conteúdo que não pode ir ao YouTube (o espaço da hospedagem é limitado).

Funcionalidades: cadastro por CNPJ de empresa cadastrada + aprovação; acesso por sistema/módulo (ou sistema "aberto para todos"); permissões separadas por recurso (ver abaixo) e **super usuário**; reset de senha para `12345678` com troca obrigatória (vence em 48 h); sistemas, módulos, vídeos e provas editáveis pelo site; **pontuação** (+10 vídeo assistido até 80% e com metade da duração decorrida, +30 prova aprovada na 1ª vez, +5 vídeo novo postado por qualquer usuário); ranking/relatório com CSV; progresso por usuário ("Continue de onde parou", "Meu progresso", "Progresso da equipe"); notificações de vídeo novo (lidas por vídeo); sugestões; últimos acessos; aviso de versão nova; tema claro/escuro; proteção anti-cópia.

## Estrutura
```
app/Core/         MVC próprio: Route, Request, DB (+QueryBuilder), Auth, CSRF, RateLimiter, Gate (MAP permissão→coluna)
app/Config/       Database.php (PDO; faz SET time_zone = fuso do PHP — o MySQL da Hostinger está em UTC)
app/Controllers/  Auth, State, User, Module, System, Lesson, Media, Progress (pontos/notificações), Quiz, Report, Suggestion, Company, App
app/Services/     regras: AuthService, UserService, LessonService (busca data do YouTube), StateService (monta /api/state), AccessLog
app/Repositories/ acesso a dados (UserRepository::moduleIds inclui sistemas abertos para todos)
app/Helpers/      api.php (json_out/json_fail/require_login), security.php
app/Views/app.html  FRONT-END COMPILADO (minificado + ofuscado). NÃO editar à mão: edite frontend/src e compile.
routes/web.php    todas as rotas /api/*
database/migrations/NNN_nome.sql  migrações numeradas (registradas na tabela de migrações)
database/scripts/ migrate.php, seed.php, run_all.php, set_admin_password.php (CLI, senha por stdin)
tests/api_test.php  ~190 testes de API (precisa de banco de teste); tests/smoke.php roda no servidor
landing/index.html  página de venda do Zenim (estática; servida por public_html/index.php quando o host é zenim.me)
app/Core/Migrator.php  aplica migrações; Migrator::autoRun() roda as pendentes na 1ª visita após um deploy por Git
frontend/         FONTE das telas (vai no Git — o repositório deve ser PRIVADO; o servidor nunca a expõe)
  src/            head.html, body.html, robot.html, styles.css, features.css, mobile.css, theme.css, polish.css,
                  protect.js (anti-cópia/devtools), app.js (SPA inteira), fx.js, mobile.js, theme.js, logos .png
  build.py        junta tudo em dist/infotecsoft-treinamentos.html
  tools/minify.js minifica + ofusca → dist/app.min.html (`cd frontend/tools && npm ci` na 1ª vez)
  compilar-frontend.bat  build + minify + copia para app/Views/app.html
deploy/servidor.local.json  dados do servidor (host, porta, usuário, pastas, banco). Só no PC, no .gitignore.
publicar-hostinger.bat/.ps1  APOSENTADO depois da mudança para o deploy por Git (ver Publicação)
```

## Comandos
| O que | Como |
|---|---|
| Compilar as telas | `frontend\compilar-frontend.bat` (ou `python build.py` + `node tools/minify.js dist/infotecsoft-treinamentos.html dist/app.min.html` e copiar para `app/Views/app.html`) |
| Publicar | `git push` na branch `main` do GitHub → a Hostinger publica sozinha nos dois sites (ver Publicação) |
| Trocar senha do admin no servidor | `definir-senha-admin.bat` (a pessoa digita a senha; nunca automatizar) |
| Rodar local | Laragon com MySQL ligado → `atualizar-banco.bat` → `iniciar-servidor.bat` → http://localhost:8001 |
| Testes de API | `php tests/api_test.php http://127.0.0.1:PORTA` (banco de teste; admin local com senha `123`, limpe `storage/security/rate_limits.json` antes) |

## Publicação (deploy por Git na Hostinger)
- Repositório GitHub `Seusite-On/InfotecSoft-Treinamentos` (privado), branch `main`, ligado pelo hPanel → Avançado → Git (OAuth do GitHub, auto-deploy ligado) em DOIS sites, ambos com "Install path" vazio (o repositório inteiro vai para `public_html`):
  - `infotecsoft.zenim.me` → o portal. `.env` e `storage/` (vídeos enviados, miniaturas, limites) ficam FORA da pasta pública: `domains/infotecsoft.zenim.me/.env` e `domains/infotecsoft.zenim.me/storage/`. O bootstrap procura o `.env` na pasta do projeto e depois na de cima; `STORAGE_PATH` no `.env` muda a pasta de dados.
  - `zenim.me` → página de venda, site SEPARADO: `domains/zenim.me/public_html` recebe só `landing/site/index.php`, `landing/site/.htaccess`, `landing/index.html` (renomeado para `landing.html`) e `landing/entrar.html`. `/` mostra a página; `/entrar` é a área do cliente (digita o endereço do portal da empresa; lista `PORTAIS` no script — acrescentar cada cliente novo); qualquer outro caminho vai (301/308) para `https://infotecsoft.zenim.me` + o mesmo caminho; o script da página manda `zenim.me/#/...` para o portal. O projeto antigo continua em `domains/zenim.me/` (fora da pasta pública) só como backup; a pasta pública antiga está em `domains/zenim.me/backup-public_html`.
- **Se o deploy automático da Hostinger não disparar** (aconteceu na 1ª configuração): publicar pelo Gerenciador de Arquivos (File Browser da Hostinger) — no navegador logado no hPanel, pegar o link de `/api/wh-api/api/hapi/v1/accounts/u846229461/file-browser-link`, abrir, e enviar cada arquivo do commit com `POST <base>/api/resources/domains/infotecsoft.zenim.me/public_html/<caminho>?override=true` (header `X-Auth` = `localStorage.jwt`), baixando de `raw.githubusercontent.com/Seusite-On/InfotecSoft-Treinamentos/<sha>/<caminho>`.
- O `.htaccess` da raiz manda tudo para `public_html/`, então nada fora dela (código, `frontend/`, `tests/`) é servido.
- **Migrações rodam sozinhas** na primeira visita depois do deploy (`Migrator::autoRun`, com trava; marcação em `storage/security/schema_version.txt`; falha vai para o log e tenta de novo). `AUTO_MIGRATE=0` no `.env` desliga.
- Fluxo de uma mudança: editar → compilar o front (se mexeu) → `php tests/api_test.php` local → commit → push. Conferir `https://infotecsoft.zenim.me/api/version` (muda a cada versão do front).
- Não usar mais o `publicar-hostinger.bat`: ele publica no formato antigo dentro de `domains/zenim.me` e desfaz a página de venda.

## Zenim multiempresa (app.zenim.me) — teste grátis self-service
- Mesmo código, ligado com `MULTI_TENANT=1` no `site.env` do site `app.zenim.me` (`domains/app.zenim.me/site.env`, lido ANTES do `.env` e com prioridade; o `.env` é cópia do portal) (o portal da InfotecSoft NÃO tem essa linha e funciona como sempre).
- Endereço: `app.zenim.me/<empresa>/...`. `App\Core\Tenant::boot()` (bootstrap) lê o 1º pedaço do caminho, busca em `zenim_tenants` (tabela central, sem prefixo) e tira o pedaço do `REQUEST_URI` — as rotas continuam `/api/...`.
- **Isolamento**: cada empresa tem as próprias tabelas no MESMO banco, com prefixo `t<id>_` (t3_users, t3_lessons...). `App\Core\TenantPDO` reescreve os nomes das tabelas de `TenantPDO::TABLES` (e das chaves `fk_...`) em todo SQL. **Tabela nova numa migração → acrescentar em `TenantPDO::TABLES`.** Sem empresa definida o prefixo é `zz_sem_empresa_` (nunca toca nas tabelas da InfotecSoft, que ficam sem prefixo no mesmo banco).
- Sessão: cookie com nome por empresa + `$_SESSION['tenant']` conferido a cada requisição. Arquivos: `storage/tenants/<id>/`.
- Front: `AppController::forTenant()` injeta `window.ZBASE`/`ZTENANT`, um "shim" que manda `fetch`/XHR de `/api` e `/media` para `/<empresa>/...`, troca a marca InfotecSoft pelo nome da empresa (logo vira texto) e mostra a faixa "Teste grátis: faltam X dias · Contratar". No `app.js`, a marca vem de `BRAND`.
- Páginas centrais (`CentralController`, views em `app/Views/zenim/`): `/cadastro` (cria empresa + tabelas vazias + admin; 5 cadastros/dia por IP), `/painel` (dono: lista, "Pagou mês/ano", "+7 dias", bloquear). Senha do painel criada no 1º acesso com o `ZENIM_SETUP_CODE` do `.env`; fica só o hash em `storage/zenim_owner.json`.
- Teste: 15 dias (`Tenant::TRIAL_DAYS`). Vencido ou bloqueado → página "Teste grátis encerrado" (HTML) / 402 (API). Dados nunca são apagados.
- Testes: `tests/multiempresa/*.py` contra um servidor local com `MULTI_TENANT=1` na porta 8101.

## Permissões (regra: TODO recurso novo ganha a sua permissão)
Códigos em `Gate::MAP` (coluna em `user_permissions`) e na lista `ADM_PERMS`/`USR_PERMS` do `frontend/src/app.js`:
- Pessoas: `aprovacoes`, `usuarios`, `acessos` (últimos acessos)
- Conteúdo: `sistemas`, `modulos`, `videos`, `provas`
- Acompanhamento: `relatorios`, `equipe` (progresso da equipe), `sugestoes` (gerenciar)
- Recursos de usuário comum (`Gate::USER_FEATURES`, ligados por padrão, não tornam a pessoa "equipe"): `postar`, `sugerir`, `anotar` (anotações pessoais por aula)
Ao criar um recurso: nova coluna na migração (com a cópia de quem já tinha o acesso), entrada no `Gate::MAP`, `require_login('codigo')` no controller, entrada em `ADM_PERMS` (com o grupo) ou `USR_PERMS`, `can('codigo')` no menu/tela/rota, e teste em `tests/api_test.php`.
Só o administrador principal altera permissões; super usuário tem todas.

## Regras importantes (aprendidas)
- **Migrações**: arquivos `.sql` separados por `;` — **nunca** use `;` dentro de comentários ou textos. Use `INSERT IGNORE`/`NOT EXISTS` para serem seguras de rodar de novo. Para achar módulos use `system_id` + `name` (os IDs mudam entre local e produção).
- **Datas**: grave horários com `now()` do PHP. O banco usa o fuso do PHP pela conexão; nada pode ficar "no futuro".
- **Vídeos do YouTube**: a data de publicação é buscada da página do vídeo (`"uploadDate"`). Em migração, preencha `published_at`, `duration`, `video_source='youtube'`, `youtube_id`, `origin='admin'`, `video_updated_at`.
- **Acesso**: aluno só recebe vídeo dos módulos liberados (ou de sistema `is_public=1`). Equipe com `videos`/`modulos` vê tudo.
- **Pontos**: total = `lesson_views.points` + `quiz_attempts.points` + `lessons.post_points` (autor). Conclusão é atômica (`UPDATE ... WHERE completed_at IS NULL`); prova usa `GET_LOCK`.
- **Limites (RateLimiter, arquivo JSON com flock)**: várias pessoas na mesma rede → limites por IP são folgados (cadastro 100/h, login com erro 60/15 min).
- **CSP**: scripts só de self + youtube.com/s.ytimg.com. Iframe do YouTube via IFrame API (host youtube-nocookie).
- **Segurança**: nunca digitar/colar senhas, chaves ou tokens por automação; nunca commitar `.env`, `deploy/servidor.local.json` ou chaves. Não testar `admin/123` no site real (só funciona em localhost).
- Depois de mudar o front: compilar → testar → push. Os usuários com o portal aberto recebem o aviso "O portal foi atualizado".
