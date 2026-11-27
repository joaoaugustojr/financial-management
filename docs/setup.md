# Guia de setup (fase 0)

Passo a passo feito **à mão** para iniciar o projeto. Serve de checklist para não esquecer o básico e de roteiro para os próximos projetos. Marque cada caixa ao concluir e anote em **Observações** o que fugiu do esperado.

Decisões por trás: [decisions.md](decisions.md). Plano: [plan.md](plan.md).

## 1. Pré-requisitos na máquina

- [ ] **Docker** rodando: `docker ps` responde sem erro.
- [ ] **PHP + Composer** no host (só para rodar o instalador; o app roda no container): `php -v`, `composer -V`.
- [ ] **Instalador do Laravel atualizado.** Versões antigas (5.x) só conhecem Breeze/Jetstream e não oferecem os starter kits:
    ```bash
    composer global update laravel/installer
    laravel --version
    laravel new --help    # deve listar as opções de starter kit (Vue)
    ```
- [ ] **Node 24** (`node -v`), para o Vite rodar no host se for preciso.
- [ ] **Git:** `git --version`. A máquina está na 2.25. Funciona, mas algumas ferramentas (ex.: lint-staged 16+) pedem ≥ 2.32.

**Por que no host e não no container:** o instalador só cria os arquivos. Banco, PHP do app, migrations e testes rodam sempre no Sail.

## 2. Repositório no GitHub

- [ ] Criar o repositório `financial-management` **vazio** (sem README, sem .gitignore, sem licença: tudo vem do projeto).
- [ ] Decidir: público já, ou privado até revisar os docs (veja _Pendente_ em decisions.md).

## 3. Criar o app (numa pasta temporária)

O instalador exige uma pasta vazia, e esta já tem `docs/` e `.claude/`. Por isso o app nasce ao lado e é movido para cá.

- [ ] Na pasta **acima** deste projeto:

    ```bash
    laravel new financial-management-tmp --vue --pest --boost --no-node --database=pgsql
    ```

    | Opção                       | Por quê                                                                                                                                    |
    | --------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ |
    | `--vue`                     | Inertia + Vue + TS + shadcn-vue                                                                                                            |
    | sem `--workos`              | login por sessão (Fortify), sem serviço externo                                                                                            |
    | sem `--teams`               | o tenant é a nossa tabela `accounts` (um usuário por conta). Times, convites e troca de time não são necessários agora                     |
    | sem `--no-authentication`   | o login do kit é mantido                                                                                                                   |
    | `--pest`                    | padrão da casa                                                                                                                             |
    | `--no-node` (e sem `--npm`) | o front usa binários nativos (vite-plus/oxlint) que pedem glibc ≥ 2.34, e o WSL (Ubuntu 20.04) tem 2.31. O npm roda no container (passo 5) |
    | `--boost`                   | diretrizes + MCP para o agente                                                                                                             |
    | `--database=pgsql`          | já deixa o `.env` em Postgres                                                                                                              |

    Se perguntar **"instalar as dependências do npm?"**, responda **não**. Em **"Which authentication features"**, marque só **Two-factor authentication** e **Password confirmation** (sem cadastro público e sem verificação de e-mail). Se perguntar **"rodar as migrations?"**, responda **não**: o PHP do host não tem `pdo_pgsql` nem `pdo_sqlite`, e as migrations rodam no container (passo 5). Se o Boost fizer perguntas, escolha **Claude Code** como agente e aceite as diretrizes e o MCP.

- [ ] Mover para esta pasta **sem sobrescrever** `docs/` e `.claude/`:
    ```bash
    rsync -a --ignore-existing financial-management-tmp/ financial-management/
    rm -rf financial-management-tmp
    ```
- [ ] Conferir: `ls -a financial-management` mostra `app/`, `artisan`, `docs/`, `.claude/skills/` com as nossas 4 skills (e as do Boost, se vieram).

## 4. Configurar o básico (`.env` e `config/`)

- [ ] `.env`:
    ```dotenv
    APP_NAME="Financial Management"
    APP_URL=http://localhost:8081
    APP_LOCALE=pt_BR
    APP_FALLBACK_LOCALE=pt_BR
    APP_FAKER_LOCALE=pt_BR
    ```
- [ ] Fuso: em `config/app.php`, `'timezone' => 'America/Sao_Paulo'`.
- [ ] Conferir que `.env` está no `.gitignore` (vem por padrão) e que `.env.example` **não** tem nenhum valor real.

## 5. Sail com PostgreSQL

- [ ] Instalar o Sail só com Postgres (sem Redis, sem Mailpit por enquanto):
    ```bash
    php artisan sail:install --with=pgsql
    ```
    Isso cria o `compose.yaml` e troca o `.env` para `DB_CONNECTION=pgsql`, `DB_HOST=pgsql`.
- [ ] **Portas próprias**, para não brigar com outros projetos rodando (outro Sail usa 80, 5432 e 5173). No `.env`:
    ```dotenv
    APP_PORT=8081
    FORWARD_DB_PORT=5433
    VITE_PORT=5174
    WWWUSER=1000
    WWWGROUP=1000
    ```
    (`id -u` e `id -g` confirmam os números.)
- [ ] Alias do Sail, **só se a máquina ainda não tiver** (`type sail` responde se já existe):
    ```bash
    echo "alias sail='sh \$([ -f sail ] && echo sail || echo vendor/bin/sail)'" >> ~/.bashrc
    ```
    O Sail roda tudo no container **como o usuário `sail`**, então os arquivos criados ficam no seu usuário.
- [ ] Subir e migrar:
    ```bash
    sail up -d
    sail artisan migrate
    ```
- [ ] Front no container, com **pnpm** (o glibc do host é antigo demais para as ferramentas do front):
    ```bash
    rm -rf node_modules package-lock.json   # o kit vem com npm
    sail pnpm install
    sail pnpm run check:fix
    sail pnpm run dev
    ```
    Abrir http://localhost:8081 e ver a tela inicial do kit.

## 6. Conferir que tudo passa

- [ ] `sail test`: os testes do kit passam.
- [ ] `sail pint --test`: formatação OK.
- [ ] `sail pnpm run check` (lint + formatação do front, via vite-plus) e `sail pnpm run types:check`.

## 7. Primeiro commit

- [ ] Revisar o que vai entrar: `git status` não pode mostrar `.env`, `.mcp.json`, `vendor/`, `node_modules/`, `package-lock.json` nem nenhum arquivo com dados reais.
- [ ] O `.gitignore` do kit ignorava `.claude/`, `AGENTS.md`, `CLAUDE.md` e `boost.json`. Eles são versionados aqui. Só `.mcp.json` e `.claude/settings.local.json` ficam de fora, porque são da máquina.
- [ ] Dois commits: primeiro os docs e as skills, depois o app. O git 2.25 não tem `git init -b`, então o branch é renomeado depois.
    ```bash
    git init
    git checkout -b main
    git add docs .claude
    git commit -m "docs: add product decisions, development plan and setup guide"
    git add .
    git commit -m "chore: scaffold laravel vue starter kit"
    git remote add origin git@github.com:<usuário>/financial-management.git
    git push -u origin main
    ```

## 8. Depois, juntos

Feito em par com o agente (está no plan.md):

- [x] `CLAUDE.md` (aponta para docs, skills e `@AGENTS.md`).
- [x] Boost com Sail (`boost.json`: `sail: true`, `cloud: false`), sem a skill de Laravel Cloud. MCP (`.mcp.json`) rodando por `vendor/bin/sail artisan boost:mcp`.
- [x] `.claude/settings.json` (versionado): o agente roda sem pedir permissão os comandos de leitura e verificação (testes, Pint, PHPStan, lint, `make:*`, `route:list`, git de leitura). Pede confirmação para os destrutivos ou que saem da máquina (`migrate:fresh`, `db:wipe`, `down -v`, `git commit`, `git push`). O Pint roda sozinho depois de cada edição, pelo PHP do host, que funciona mesmo com os containers parados. Permissões pessoais ficam no `.claude/settings.local.json`, que é ignorado.
- [x] Skill oficial do shadcn-vue: `npx skills add unovue/shadcn-vue -s shadcn-vue -a claude-code --copy -y`, travada no `skills-lock.json`. A CLI do shadcn-vue roda no container: `sail pnpm dlx shadcn-vue@latest add <componente>`.
- [x] Remover cadastro público, verificação de e-mail e passkeys do Fortify, e criar o usuário inicial pelo `.env` (`INITIAL_USER_*` + `sail artisan db:seed`).
- [x] Mensagens em pt-BR sem pacote extra: `lang/pt_BR/{validation,auth,passwords,pagination}.php`, os nomes dos campos (`attributes`) e o `lang/pt_BR.json` para as mensagens soltas do kit. O `lang/en` não fica no projeto (o Laravel já traz o inglês). Teste garantindo as mensagens em português.

## Observações

_Anote aqui o que mudou em relação ao guia (versões, perguntas novas do instalador, erros e como resolveu)._

- 2026-11-26: instalador atualizado de 5.11.2 para 5.25.3. A 5.11 só oferecia Breeze/Jetstream.
- 2026-11-27: o instalador pedia para se atualizar (5.33) e falhava com `sh: laravel: not found`. Eram duas causas:
    - O `~/.bashrc` tinha `PATH="~/.config/composer/..."`. Com aspas, o `~` não é expandido e o `sh` não acha o comando. A correção foi usar `$HOME` e abrir um terminal novo.
    - A atualização travava no `laravel/prompts`. A correção foi `composer global update laravel/installer -W`.
- 2026-11-27: repositório criado no GitHub.
- 2026-11-27: a primeira tentativa com `--npm` falhou no fim. O kit roda o lint do front (vite-plus/tsgolint), que exige glibc 2.32–2.34, e o host tem 2.31. Por isso as escolhas de autenticação não foram aplicadas. A correção foi apagar a pasta temporária e refazer com **`--no-node`** (instalador 5.33+). Só tirar o `--npm` não basta, porque os hooks do kit rodam o npm mesmo assim. O npm fica para o container. **Recomendado depois:** atualizar o WSL para Ubuntu 24.04, para as ferramentas do front também rodarem no host (editor, lint).
