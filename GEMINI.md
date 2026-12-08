# Reglas del Proyecto: Blog Personal (`blog_josecamejo`)

Este repositorio contiene un blog personal con arquitectura desacoplada: API RESTful en **CodeIgniter 4** (`blog_api/`) y Single Page Application en **Vue 3** (`blog_frontend/`), orquestados con **Docker**.

## Estructura del Repositorio

- `blog_api/`: Backend API-only en CodeIgniter 4 (PHP, MySQL, Redis, Mailhog).
- `blog_frontend/`: Frontend SPA en Vue 3 + Vite + Vue Router (`marked`, `dompurify`).
- `docker/` y `docker-compose*.yml`: Configuración de contenedores (PHP-FPM, Nginx, MySQL 8, Redis, Mailhog).

## Reglas Generales para la IA

1. **Arquitectura desacoplada**: Mantén estrictamente separados el backend (`blog_api/`) y el frontend (`blog_frontend/`). El frontend solo se comunica con el backend mediante la API REST (`/api/v1/...`).
2. **Sin legado de Laravel**: Todo código nuevo debe seguir las convenciones nativas de CodeIgniter 4 y Vue 3 (Composition API con `<script setup>`).
3. **Internacionalización (i18n)**: El sitio soporta Español (`es`), Inglés (`en`) y Portugués de Brasil (`pt-BR`). Cualquier texto de interfaz o contenido nuevo debe contemplar los tres idiomas.
4. **Seguridad y validación**:
   - Valida todas las entradas en los controladores/modelos de `blog_api/`.
   - Sanitiza cualquier HTML renderizado en el frontend (por ejemplo, usando `dompurify` tras parsear Markdown con `marked`).
   - Nunca expongas credenciales ni archivos `.env` reales en el código o commits.
5. **Respuestas JSON consistentes**: Los endpoints en `blog_api/app/Controllers/Api/` deben devolver respuestas JSON estandarizadas con los códigos HTTP apropiados (`200`, `201`, `400`, `401`, `403`, `404`, `422`, `500`).
6. **Verificación obligatoria**:
   - Tras cambios en `blog_api/`, ejecuta las pruebas con PHPUnit (`composer test` o `./vendor/bin/phpunit` dentro de `blog_api/`).
   - Tras cambios en `blog_frontend/`, ejecuta `npm test` y verifica el build con `npm run build` dentro de `blog_frontend/`.
7. **Uso de Skills**: Consulta las skills en `.agents/skills/` antes de realizar tareas en el backend (`backend-ci4-api`), frontend (`frontend-vue3`) o entorno Docker (`docker-dev`).
