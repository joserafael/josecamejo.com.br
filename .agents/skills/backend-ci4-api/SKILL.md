---
name: backend-ci4-api
description: >-
  Use this skill when creating, modifying, or debugging backend API endpoints,
  models, migrations, filters, or SEO routes in the CodeIgniter 4 application
  located in blog_api/.
---

# Backend CodeIgniter 4 API (`blog_api`)

Guía para trabajar en la API RESTful de CodeIgniter 4 (`blog_api/`).

## Ubicaciones Clave

- Rutas: `blog_api/app/Config/Routes.php` (grupo `api/v1` y rutas SEO en `SeoController`).
- Controladores públicos: `blog_api/app/Controllers/Api/`.
- Controladores admin (protegidos por filtros `auth` y `admin`): `blog_api/app/Controllers/Api/Admin/`.
- Modelos: `blog_api/app/Models/`.
- Migraciones y Seeders: `blog_api/app/Database/Migrations/` y `blog_api/app/Database/Seeds/`.
- Pruebas: `blog_api/tests/`.

## Pasos de Trabajo

1. **Rutas y Filtros**:
   - Registra los nuevos endpoints dentro del grupo `api/v1` en `blog_api/app/Config/Routes.php`.
   - Protege rutas autenticadas con `['filter' => 'auth']` y rutas administrativas con `['filter' => ['auth', 'admin']]`.
2. **Controladores y Respuestas**:
   - Mantén el modo API-only: devuelve siempre JSON estandarizado con los códigos HTTP adecuados (`200`, `201`, `400`, `401`, `403`, `404`, `422`, `500`).
   - Valida estrictamente los datos de entrada antes de persistir o consultar modelos.
3. **Base de Datos y Caché**:
   - Usa migraciones de CodeIgniter 4 para cualquier cambio de esquema.
   - Respeta el uso de Redis configurado en el entorno para caché de endpoints públicos y rate limiting.
4. **Validación**:
   - Ejecuta la suite de pruebas en `blog_api/`:
     ```bash
     cd blog_api && composer test
     ```
   - Verifica que todas las pruebas pasen sin errores ni regresiones.
