# José Rafael Camejo — Blog Personal y Portafolio

🌐 **Idiomas:** [English](./README.md) | [Português (Brasil)](./README_pt-BR.md) | **Español**

Portafolio personal, blog multilingüe (`PT`, `EN`, `ES`) y panel de administración completo construidos con una **API REST en CodeIgniter 4** y frontend en **Vue 3 + Vite**, orquestados con **Docker Compose**.

---

## Funcionalidades

### Backend (`blog_api/` — CodeIgniter 4 + PHP 8 + MySQL 8 + Redis)
- **API RESTful (`/api/v1`)** para artículos, categorías, subcategorías, etiquetas, archivos multimedia (imágenes y videos), comentarios anidados y mensajes de contacto.
- **Autenticación con Bearer Token (estilo Sanctum)** respaldada por `personal_access_tokens`, con validación de rol administrador (`is_admin`) y gestión de perfil/contraseña (`PUT /auth/profile`, `PUT /auth/password`).
- **Verificación Matemática Firmada (`GET /api/v1/captcha`)**: suma validada mediante HMAC-SHA256 obligatoria en los formularios de contacto y comentarios.
- **Moderación Inteligente de Comentarios**:
  - El 1.º y el 2.º comentario de un mismo correo se guardan como `pending` hasta ser aprobados por un administrador.
  - Cuando un correo ya cuenta con **2 comentarios aprobados**, los comentarios siguientes se publican automáticamente (`status: approved`).
- **Control Antispam en Contacto (30 minutos)**: bloquea envíos repetidos desde la misma IP (vía Redis/caché) o el mismo correo durante **30 minutos** (`HTTP 429 Too Many Requests`).
- **Respuestas por Correo**: al responder mensajes desde el panel administrativo se envía un correo vía SMTP (capturado localmente en MailHog).
- **Módulo Privado de NFS-e Nacional (Indaiatuba/SP — IBGE `3520509`)**:
  - Reserva atómica de numeración `(ambiente, serie, numero_dps)` en MySQL (`nfse_emissoes`) antes de firmar y transmitir, permitiendo reenvíos idempotentes sin quemar numeración ante timeouts o HTTP 5xx.
  - Generación de XML `<DPS>` compacto (`DOMDocument`, `http://www.sped.fazenda.gov.br/nfse`, `Id` de 45 caracteres, zona `-03:00`) y firma XMLDSig (`enveloped` + `EXC_C14N` + `RSA-SHA256` con `robrichards/xmlseclibs`).
  - Cliente cURL con mTLS (`SefinClient`) para Sefin Nacional (`POST /nfse`, cancelación `e101101` en `POST /nfse/{chaveAcesso}/eventos`) y consulta de parámetros municipales de Indaiatuba (`3520509`) en ADN.
  - **CRUD de Clientes / Tomadores** (`nfse_clientes`, `/api/v1/admin/nfse/clientes`) vinculado opcionalmente a cada emisión, además de la interfaz `NfseDanfseRendererInterface` lista para acoplar generación de PDF (`dompdf`/`mpdf`).
- **Colección Postman**: documentación lista para importar en `blog_api/docs/blog_api.postman_collection.json`.

### Frontend (`blog_frontend/` — Vue 3 + Vite + Vue Router)
- **Diseño Editorial Minimalista** (`Plus Jakarta Sans` + `JetBrains Mono`) con **Modo Claro / Oscuro** guardado en `localStorage`.
- **Interfaz Multilingüe**: cambio instantáneo entre `PT / EN / ES`.
- **Landing Page**: Hero, Acerca de Mí (con tarjeta `profile.json`), Stack y Habilidades, sección de **IA, Agent Skills y MCP**, Últimos Artículos del Blog y Formulario de Contacto con cuenta regresiva en vivo de 30 minutos.
- **Blog**: búsqueda, filtros por categoría y etiqueta, paginación, renderizado seguro de Markdown (`marked` + `DOMPurify`) y comentarios anidados con respuestas.
- **Panel de Administración (`/admin`)**:
  - Vista General con KPIs y moderación rápida de comentarios
  - CRUD de Artículos con **Editor Markdown** integrado (barra de herramientas + modos Escribir / Dividido / Vista Previa)
  - Gestión de Categorías, Subcategorías y Etiquetas (con selector de color hex)
  - Biblioteca Multimedia (carga multipart de imágenes y videos con copia rápida de URL)
  - Moderación de Comentarios (`aprobar`, `rechazar`, `eliminar`)
  - Bandeja de Mensajes de Contacto con respuesta por correo electrónico
  - **NFS-e Indaiatuba (`/admin/nfse`)**: formulario de emisión de DPS con buscador/autocompletado de clientes guardados, **CRUD de Clientes (Tomadores)**, consulta de parámetros municipales (`3520509`), reenvio idempotente, cancelación con confirmación (`e101101`) e inspector de XML firmado / retorno JSON
  - **Mi Cuenta (`/admin/account`)** para cambiar nombre, correo y contraseña

---

## Estructura del Proyecto

```text
.
├── blog_api/                 # API REST en CodeIgniter 4
│   ├── app/
│   │   ├── Controllers/Api/  # Controladores públicos, Auth y Admin
│   │   ├── Database/         # Migraciones y BlogSeeder
│   │   ├── Filters/          # TokenAuthFilter y AdminFilter
│   │   ├── Libraries/        # TokenAuth, MathChallenge y Nfse/ (DpsBuilder, XmlSigner, SefinClient, NfseService)
│   │   └── Models/           # Modelos del dominio (Blog, Users, NfseEmissaoModel, NfseClienteModel)
│   └── docs/                 # Colección Postman v2.1
├── blog_frontend/            # SPA Vue 3 + Vite (Sitio Público + Admin)
├── docker/                   # Configuración de Nginx y carpeta local certs/ (ignorada en Git)
├── Dockerfile.php            # Imagen PHP-FPM
└── docker-compose.yml        # Orquestación completa de contenedores
```

---

## Requisitos Previos

- [Docker](https://www.docker.com/) y Docker Compose

---

## Inicio Rápido (Docker)

1. **Levanta todos los servicios:**
   ```bash
   docker compose up -d
   ```

2. **Ejecuta las migraciones y el seeder inicial:**
   ```bash
   docker compose exec app php spark migrate --all
   docker compose exec app php spark db:seed BlogSeeder
   ```

3. **Accede a los servicios:**

| Servicio | URL / Dirección | Notas |
| :--- | :--- | :--- |
| **Frontend (Vue + Vite)** | `http://localhost:5173` | Hot-reload activo; proxy de `/api` y `/uploads` hacia Nginx |
| **Panel Admin** | `http://localhost:5173/admin` | Inicio de sesión de administrador |
| **API (Nginx + PHP-FPM)** | `http://localhost:8080/api/v1` | URL base de la API REST |
| **MailHog (Correos)** | `http://localhost:8025` | Captura los correos enviados al responder mensajes |
| **Redis Commander** | `http://localhost:8081` | Interfaz web para inspeccionar Redis |
| **MySQL 8.0** | `127.0.0.1:33061` | BD: `ci4_db`, Usuario: `user`, Contraseña: `password` |

### Credenciales por defecto del Seed
- **Correo:** `admin@blog.local`
- **Contraseña:** `password`

> **Nota para producción:** cambia inmediatamente el correo y la contraseña en `/admin/account` después de ejecutar el seed (o edita `blog_api/app/Database/Seeds/BlogSeeder.php` antes de correrlo).

---

## Documentación de la API (Postman)

Importa `blog_api/docs/blog_api.postman_collection.json` en Postman:
- La variable `{{base_url}}` apunta por defecto a `http://localhost:8080/api/v1`.
- Al ejecutar **Auth > Login**, el Bearer token se guarda automáticamente en `{{token}}` para todas las peticiones de **Admin**.

---

## Módulo NFS-e Nacional (Indaiatuba/SP — IBGE `3520509`)

La pantalla `/admin/nfse` y todos los endpoints `/api/v1/admin/nfse/*` están protegidos por `TokenAuthFilter` + `AdminFilter` (`is_admin = 1`).

1. **Configura `.env`** (copia desde `.env.example`; nunca subas `.env` ni certificados a Git):
   ```bash
   cp .env.example .env
   ```
   Define `NFSE_ENV` (`homologacao` por defecto o `producao`), `NFSE_CNPJ`, `NFSE_IM` (opcional), `NFSE_SERIE`, `NFSE_OP_SIMP_NAC`, `NFSE_REG_ESP_TRIB` y `NFSE_SCHEMA_VERSION` (`1.01` o `1.02`).

2. **Coloca los certificados A1 ICP-Brasil en formato PEM fuera de `public/`** (`docker/certs/` está en `.gitignore` y se monta en modo solo lectura en `/var/www/certs`):
   ```bash
   openssl pkcs12 -in tu_certificado.pfx -clcerts -nokeys -out docker/certs/nfse_cert.pem
   openssl pkcs12 -in tu_certificado.pfx -nocerts -nodes -out docker/certs/nfse_key.pem
   chmod 600 docker/certs/nfse_key.pem
   ```

3. **Recrea el contenedor `app` para cargar el `.env` y los certificados:**
   ```bash
   docker compose up -d app
   ```

### Endpoints Administrativos Principales
- `GET /api/v1/admin/nfse` · `GET /api/v1/admin/nfse/:id` · `POST /api/v1/admin/nfse`
- `POST /api/v1/admin/nfse/:id/reenviar` (reenvío idempotente conservando el mismo `dps_id`)
- `POST /api/v1/admin/nfse/:id/cancelar` (registra evento de cancelación `e101101`)
- `GET /api/v1/admin/nfse/parametros/:cTribNac` (consulta parámetros de Indaiatuba `3520509` en ADN)
- `GET|POST /api/v1/admin/nfse/clientes` · `GET|PUT|PATCH|DELETE /api/v1/admin/nfse/clientes/:id`

---

## Comandos Útiles

```bash
# Ver logs del frontend (Vite)
docker compose logs -f frontend

# Compilar frontend para producción
docker compose exec frontend npm run build

# Ejecutar o revertir migraciones
docker compose exec app php spark migrate
docker compose exec app php spark migrate:rollback

# Limpiar caché de CodeIgniter
docker compose exec app php spark cache:clear
```

---

## Licencia

Licencia MIT — ver [LICENSE](./LICENSE).
