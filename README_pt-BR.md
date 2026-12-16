# José Rafael Camejo — Blog Pessoal & Portfólio

🌐 **Idiomas:** [English](./README.md) | **Português (Brasil)** | [Español](./README_es.md)

Portfólio pessoal, blog multilíngue (`PT`, `EN`, `ES`) e painel administrativo completo construídos com **API REST em CodeIgniter 4** e frontend em **Vue 3 + Vite**, orquestrados com **Docker Compose**.

---

## Funcionalidades

### Backend (`blog_api/` — CodeIgniter 4 + PHP 8 + MySQL 8 + Redis)
- **API RESTful (`/api/v1`)** para posts, categorias, subcategorias, tags, mídia (imagens e vídeos), comentários aninhados e mensagens de contato.
- **Autenticação por Bearer Token (estilo Sanctum)** usando a tabela `personal_access_tokens`, com controle de administrador (`is_admin`) e gestão de perfil/senha (`PUT /auth/profile`, `PUT /auth/password`).
- **Desafio Matemático Assinado (`GET /api/v1/captcha`)**: soma validada com HMAC-SHA256 exigida nos formulários de contato e de comentários.
- **Moderação Inteligente de Comentários**:
  - O 1º e o 2º comentário de um mesmo e-mail entram como `pending` até serem aprovados pelo administrador.
  - Após **2 comentários aprovados**, os próximos comentários do mesmo e-mail são publicados automaticamente (`status: approved`).
- **Proteção contra Spam no Contato (30 minutos)**: bloqueia envios repetidos pelo mesmo IP (via Redis/cache) ou mesmo e-mail por **30 minutos** (`HTTP 429 Too Many Requests`).
- **Respostas por E-mail**: respostas enviadas pelo painel administrativo são disparadas via SMTP (capturadas localmente no MailHog).
- **Módulo Privado de NFS-e Nacional (Indaiatuba/SP — IBGE `3520509`)**:
  - Reserva atômica de numeração `(ambiente, serie, numero_dps)` no MySQL (`nfse_emissoes`) antes de assinar e transmitir, garantindo reenvio idempotente sem queimar numeração em caso de timeout ou HTTP 5xx.
  - Geração de XML `<DPS>` compacto (`DOMDocument`, `http://www.sped.fazenda.gov.br/nfse`, `Id` de 45 caracteres, fuso `-03:00`) e assinatura XMLDSig (`enveloped` + `EXC_C14N` + `RSA-SHA256` via `robrichards/xmlseclibs`).
  - Cliente cURL com mTLS (`SefinClient`) para Sefin Nacional (`POST /nfse`, cancelamento `e101101` em `POST /nfse/{chaveAcesso}/eventos`) e consulta de parâmetros municipais de Indaiatuba (`3520509`) no ADN.
  - **CRUD de Clientes / Tomadores** (`nfse_clientes`, `/api/v1/admin/nfse/clientes`) vinculado opcionalmente às emissões, além da interface `NfseDanfseRendererInterface` pronta para plugar geração de PDF (`dompdf`/`mpdf`).
- **Coleção Postman**: documentação pronta para importação em `blog_api/docs/blog_api.postman_collection.json`.

### Frontend (`blog_frontend/` — Vue 3 + Vite + Vue Router)
- **Design Editorial Minimalista** (`Plus Jakarta Sans` + `JetBrains Mono`) com **Dark / Light Mode** salvo em `localStorage`.
- **Interface Multilíngue**: troca instantânea entre `PT / EN / ES`.
- **Landing Page**: Hero, Sobre Mim (com card `profile.json`), Stack & Habilidades, seção de **IA, Agent Skills & MCP**, Últimos Artigos do Blog e Formulário de Contato com contagem regressiva ao vivo de 30 minutos.
- **Blog**: busca, filtros por categoria e tag, paginação, renderização segura de Markdown (`marked` + `DOMPurify`) e comentários aninhados com resposta.
- **Dashboard Administrativo (`/admin`)**:
  - Visão Geral com KPIs e aprovação rápida de comentários
  - CRUD de Posts com **Editor Markdown** integrado (barra de formatação + modos Escrever / Dividido / Prévia)
  - Gestão de Categorias, Subcategorias e Tags (com seletor de cor hex)
  - Biblioteca de Mídia (upload multipart de imagens e vídeos com cópia rápida de URL)
  - Moderação de Comentários (`aprovar`, `rejeitar`, `excluir`)
  - Caixa de Mensagens de Contato com envio de resposta por e-mail
  - **NFS-e Indaiatuba (`/admin/nfse`)**: formulário de emissão de DPS com busca/autocompletar de clientes salvos, **CRUD de Clientes (Tomadores)**, consulta de parâmetros de Indaiatuba (`3520509`), reenvio idempotente, cancelamento com confirmação (`e101101`) e inspetor de XML assinado / retorno JSON
  - **Minha Conta (`/admin/account`)** para alterar nome, e-mail e senha

---

## Estrutura do Projeto

```text
.
├── blog_api/                 # API REST em CodeIgniter 4
│   ├── app/
│   │   ├── Controllers/Api/  # Controllers públicos, Auth e Admin
│   │   ├── Database/         # Migrations e BlogSeeder
│   │   ├── Filters/          # TokenAuthFilter e AdminFilter
│   │   ├── Libraries/        # TokenAuth, MathChallenge e Nfse/ (DpsBuilder, XmlSigner, SefinClient, NfseService)
│   │   └── Models/           # Models do domínio (Blog, Users, NfseEmissaoModel, NfseClienteModel)
│   └── docs/                 # Coleção Postman v2.1
├── blog_frontend/            # SPA Vue 3 + Vite (Site Público + Admin)
├── docker/                   # Configuração do Nginx e pasta local certs/ (ignorada no Git)
├── Dockerfile.php            # Imagem PHP-FPM
└── docker-compose.yml        # Orquestração completa dos containers
```

---

## Pré-requisitos

- [Docker](https://www.docker.com/) e Docker Compose

---

## Início Rápido (Docker)

1. **Suba todos os serviços:**
   ```bash
   docker compose up -d
   ```

2. **Execute as migrations e o seeder inicial:**
   ```bash
   docker compose exec app php spark migrate --all
   docker compose exec app php spark db:seed BlogSeeder
   ```

3. **Acesse os serviços:**

| Serviço | URL / Endereço | Observações |
| :--- | :--- | :--- |
| **Frontend (Vue + Vite)** | `http://localhost:5173` | Hot-reload ativo; proxy de `/api` e `/uploads` para o Nginx |
| **Painel Admin** | `http://localhost:5173/admin` | Login com usuário administrador |
| **API (Nginx + PHP-FPM)** | `http://localhost:8080/api/v1` | URL base da API REST |
| **MailHog (E-mails)** | `http://localhost:8025` | Captura os e-mails de resposta enviados pelo painel |
| **Redis Commander** | `http://localhost:8081` | Interface web para inspecionar o Redis |
| **MySQL 8.0** | `127.0.0.1:33061` | Banco: `ci4_db`, Usuário: `user`, Senha: `password` |

### Credenciais padrão do Seed
- **E-mail:** `admin@blog.local`
- **Senha:** `password`

> **Atenção em produção:** troque imediatamente o e-mail e a senha em `/admin/account` após rodar o seed (ou edite `blog_api/app/Database/Seeds/BlogSeeder.php` antes de executar).

---

## Documentação da API (Postman)

Importe `blog_api/docs/blog_api.postman_collection.json` no Postman:
- A variável `{{base_url}}` já aponta para `http://localhost:8080/api/v1`.
- Ao executar **Auth > Login**, o Bearer token é salvo automaticamente em `{{token}}` para todas as rotas de **Admin**.

---

## Módulo NFS-e Nacional (Indaiatuba/SP — IBGE `3520509`)

A tela `/admin/nfse` e todos os endpoints `/api/v1/admin/nfse/*` são protegidos por `TokenAuthFilter` + `AdminFilter` (`is_admin = 1`).

1. **Configure o `.env`** (copie a partir de `.env.example`; nunca versione `.env` nem certificados):
   ```bash
   cp .env.example .env
   ```
   Defina `NFSE_ENV` (`homologacao` padrão ou `producao`), `NFSE_CNPJ`, `NFSE_IM` (opcional), `NFSE_SERIE`, `NFSE_OP_SIMP_NAC`, `NFSE_REG_ESP_TRIB` e `NFSE_SCHEMA_VERSION` (`1.01` ou `1.02`).

2. **Extraia o certificado A1 ICP-Brasil em PEM fora de `public/`** (`docker/certs/` está no `.gitignore` e é montada em modo somente leitura em `/var/www/certs`):
   ```bash
   openssl pkcs12 -in seu_certificado.pfx -clcerts -nokeys -out docker/certs/nfse_cert.pem
   openssl pkcs12 -in seu_certificado.pfx -nocerts -nodes -out docker/certs/nfse_key.pem
   chmod 600 docker/certs/nfse_key.pem
   ```

3. **Recrie o container `app` para carregar `.env` e certificados:**
   ```bash
   docker compose up -d app
   ```

### Principais Endpoints Administrativos
- `GET /api/v1/admin/nfse` · `GET /api/v1/admin/nfse/:id` · `POST /api/v1/admin/nfse`
- `POST /api/v1/admin/nfse/:id/reenviar` (reenvio idempotente reutilizando o mesmo `dps_id`)
- `POST /api/v1/admin/nfse/:id/cancelar` (registra evento de cancelamento `e101101`)
- `GET /api/v1/admin/nfse/parametros/:cTribNac` (consulta parametrização de Indaiatuba `3520509` no ADN)
- `GET|POST /api/v1/admin/nfse/clientes` · `GET|PUT|PATCH|DELETE /api/v1/admin/nfse/clientes/:id`

---

## Comandos Úteis

```bash
# Ver logs do frontend (Vite)
docker compose logs -f frontend

# Gerar build de produção do frontend
docker compose exec frontend npm run build

# Rodar ou reverter migrations
docker compose exec app php spark migrate
docker compose exec app php spark migrate:rollback

# Limpar cache do CodeIgniter
docker compose exec app php spark cache:clear
```

---

## Licença

Licença MIT — veja [LICENSE](./LICENSE).
