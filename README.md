# José Rafael Camejo — Personal Blog & Portfolio

🌐 **Languages:** **English** | [Português (Brasil)](./README_pt-BR.md) | [Español](./README_es.md)

Full-stack personal portfolio, multilingual blog (`PT`, `EN`, `ES`), and admin dashboard built with a **CodeIgniter 4 REST API** and a **Vue 3 + Vite** frontend, orchestrated with **Docker Compose**.

---

## Features

### Backend (`blog_api/` — CodeIgniter 4 + PHP 8 + MySQL 8 + Redis)
- **RESTful API (`/api/v1`)** for posts, categories, subcategories, tags, media (images & videos), threaded comments, and contact messages.
- **Sanctum-style Bearer Token Authentication** backed by `personal_access_tokens`, with admin role checks (`is_admin`) and profile/password management (`PUT /auth/profile`, `PUT /auth/password`).
- **Signed Math Challenge (`GET /api/v1/captcha`)**: stateless HMAC-SHA256 addition check required on both the contact form and comment form.
- **Smart Comment Moderation**:
  - 1st and 2nd comments from a given email are saved as `pending` until approved by an admin.
  - Once an email has **2 approved comments**, future comments are automatically published (`status: approved`).
- **Contact Form Anti-Spam Cooldown**: enforces a **30-minute** wait per IP (Redis/cache) and per email (`HTTP 429 Too Many Requests`).
- **Email Replies**: replying to contact messages from the admin panel sends emails via SMTP (captured locally by MailHog).
- **Private National NFS-e Module (Indaiatuba/SP — IBGE `3520509`)**:
  - Atomic sequence reservation `(ambiente, serie, numero_dps)` in MySQL (`nfse_emissoes`) before signing/transmission, ensuring idempotent retries without burning DPS numbers on timeouts or HTTP 5xx.
  - Compact `<DPS>` XML generation (`DOMDocument`, `http://www.sped.fazenda.gov.br/nfse`, 45-char `Id`, `-03:00` timezone) and XMLDSig signing (`enveloped` + `EXC_C14N` + `RSA-SHA256` via `robrichards/xmlseclibs`).
  - mTLS cURL client (`SefinClient`) for Sefin Nacional (`POST /nfse`, `POST /nfse/{chaveAcesso}/eventos` for `e101101` cancellation) and ADN municipal parameter queries (`3520509`).
  - Saved **Clients / Recipients CRUD** (`nfse_clientes`, `/api/v1/admin/nfse/clientes`) linked optionally to emissions, plus `NfseDanfseRendererInterface` hook for future PDF generation.
- **Postman Collection**: ready-to-import documentation at `blog_api/docs/blog_api.postman_collection.json`.

### Frontend (`blog_frontend/` — Vue 3 + Vite + Vue Router)
- **Editorial Minimalist Design** (`Plus Jakarta Sans` + `JetBrains Mono`) with **Dark / Light Mode** toggle persisted in `localStorage`.
- **Multilingual UI**: instant `PT / EN / ES` language switcher.
- **Landing Page**: Hero, About (with `profile.json` card), Tech Stack & Skills, **AI, Agent Skills & MCP** showcase, Latest Blog Posts, and Contact Form with live 30-minute countdown cooldown.
- **Blog**: search, category/tag filters, pagination, safe Markdown rendering (`marked` + `DOMPurify`), and threaded comments with reply support.
- **Admin Dashboard (`/admin`)**:
  - Overview with live KPIs and quick comment moderation
  - Posts CRUD with built-in **Markdown Editor** (toolbar + Write / Split / Preview modes)
  - Categories, Subcategories, and Tags (with hex color picker)
  - Media Library (multipart upload for images and videos with copy-URL action)
  - Comment Moderation (`approve`, `reject`, `delete`)
  - Contact Messages Inbox with email replies
  - **NFS-e Indaiatuba (`/admin/nfse`)**: DPS issuance form with saved-client autocomplete search, **Clients (Recipients) CRUD**, Indaiatuba (`3520509`) parameter lookup, idempotent resend, cancellation confirmation modal (`e101101`), and signed XML / Sefin JSON inspector
  - Account Management (`/admin/account`) to update name, email, and password

---

## Project Structure

```text
.
├── blog_api/                 # CodeIgniter 4 REST API
│   ├── app/
│   │   ├── Controllers/Api/  # Public, Auth & Admin API controllers
│   │   ├── Database/         # Migrations & BlogSeeder
│   │   ├── Filters/          # TokenAuthFilter & AdminFilter
│   │   ├── Libraries/        # TokenAuth, MathChallenge & Nfse/ (DpsBuilder, XmlSigner, SefinClient, NfseService)
│   │   └── Models/           # Domain models (Blog, Users, NfseEmissaoModel, NfseClienteModel)
│   └── docs/                 # Postman collection v2.1
├── blog_frontend/            # Vue 3 + Vite SPA (Public + Admin Dashboard)
├── docker/                   # Nginx configuration & local gitignored certs/ directory
├── Dockerfile.php            # PHP-FPM container image
└── docker-compose.yml        # Full stack orchestration
```

---

## Prerequisites

- [Docker](https://www.docker.com/) & Docker Compose

---

## Quick Start (Docker)

1. **Start all services:**
   ```bash
   docker compose up -d
   ```

2. **Run database migrations and seed initial data:**
   ```bash
   docker compose exec app php spark migrate --all
   docker compose exec app php spark db:seed BlogSeeder
   ```

3. **Access the services:**

| Service | URL / Address | Notes |
| :--- | :--- | :--- |
| **Frontend (Vue + Vite)** | `http://localhost:5173` | Hot-reload enabled; proxies `/api` and `/uploads` to Nginx |
| **Admin Dashboard** | `http://localhost:5173/admin` | Login with seeded admin credentials |
| **API (Nginx + PHP-FPM)** | `http://localhost:8080/api/v1` | REST API base URL |
| **MailHog (Email UI)** | `http://localhost:8025` | Captures outgoing contact reply emails |
| **Redis Commander** | `http://localhost:8081` | Redis inspection UI |
| **MySQL 8.0** | `127.0.0.1:33061` | DB: `ci4_db`, User: `user`, Password: `password` |

### Default Seeded Admin Credentials
- **Email:** `admin@blog.local`
- **Password:** `password`

> **Production Note:** Change the admin email and password immediately after seeding via `/admin/account` (or edit `blog_api/app/Database/Seeds/BlogSeeder.php` before running the seeder).

---

## API Documentation (Postman)

Import `blog_api/docs/blog_api.postman_collection.json` into Postman:
- `{{base_url}}` defaults to `http://localhost:8080/api/v1`.
- Running **Auth > Login** automatically saves the Bearer token into `{{token}}` for all Admin requests.

---

## National NFS-e Module (Indaiatuba/SP — IBGE `3520509`)

The `/admin/nfse` panel and `/api/v1/admin/nfse/*` endpoints are protected by `TokenAuthFilter` + `AdminFilter` (`is_admin = 1`).

1. **Configure `.env`** (copy from `.env.example`, never commit `.env` or certificates):
   ```bash
   cp .env.example .env
   ```
   Set `NFSE_ENV` (`homologacao` default or `producao`), `NFSE_CNPJ`, `NFSE_IM` (optional), `NFSE_SERIE`, `NFSE_OP_SIMP_NAC`, `NFSE_REG_ESP_TRIB`, and `NFSE_SCHEMA_VERSION` (`1.01` or `1.02`).

2. **Place ICP-Brasil A1 PEM certificates outside `public/`** (`docker/certs/` is gitignored and mounted read-only at `/var/www/certs`):
   ```bash
   openssl pkcs12 -in your_cert.pfx -clcerts -nokeys -out docker/certs/nfse_cert.pem
   openssl pkcs12 -in your_cert.pfx -nocerts -nodes -out docker/certs/nfse_key.pem
   chmod 600 docker/certs/nfse_key.pem
   ```

3. **Recreate `app` to load `.env` and mounted certificates:**
   ```bash
   docker compose up -d app
   ```

### Main Admin Endpoints
- `GET /api/v1/admin/nfse` · `GET /api/v1/admin/nfse/:id` · `POST /api/v1/admin/nfse`
- `POST /api/v1/admin/nfse/:id/reenviar` (idempotent retry reusing the same `dps_id`)
- `POST /api/v1/admin/nfse/:id/cancelar` (registers event `e101101`)
- `GET /api/v1/admin/nfse/parametros/:cTribNac` (queries Indaiatuba `3520509` parameters on ADN)
- `GET|POST /api/v1/admin/nfse/clientes` · `GET|PUT|PATCH|DELETE /api/v1/admin/nfse/clientes/:id`

---

## Useful Commands

```bash
# View frontend Vite logs
docker compose logs -f frontend

# Build frontend for production
docker compose exec frontend npm run build

# Run migrations / rollback
docker compose exec app php spark migrate
docker compose exec app php spark migrate:rollback

# Clear CI4 cache
docker compose exec app php spark cache:clear
```

---

## License

MIT License — see [LICENSE](./LICENSE).
