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
│   │   ├── Libraries/        # TokenAuth & MathChallenge
│   │   └── Models/           # Domain models
│   └── docs/                 # Postman collection v2.1
├── blog_frontend/            # Vue 3 + Vite SPA (Public + Admin Dashboard)
├── docker/                   # Nginx configuration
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
