---
name: frontend-vue3
description: >-
  Use this skill when building or updating Vue 3 components, views, routes,
  composables, i18n translations, or SEO metadata in blog_frontend/.
---

# Frontend Vue 3 SPA (`blog_frontend`)

Guía para desarrollar y mantener la SPA en Vue 3 + Vite (`blog_frontend/`).

## Ubicaciones Clave

- Punto de entrada y router: `blog_frontend/src/main.js`, `blog_frontend/src/router/index.js`.
- Vistas públicas y admin: `blog_frontend/src/views/` y `blog_frontend/src/views/admin/`.
- Componentes: `blog_frontend/src/components/`.
- Composables y servicios API: `blog_frontend/src/composables/`, `blog_frontend/src/services/`.
- Internacionalización: `blog_frontend/src/i18n/`.
- Utilidades SEO y Markdown: `blog_frontend/src/utils/`.
- Pruebas: `blog_frontend/tests/`.

## Pasos de Trabajo

1. **Convenciones de Vue 3**:
   - Usa Composition API con `<script setup>`.
   - Mantén las llamadas HTTP centralizadas en `blog_frontend/src/services/` consumiendo exclusivamente `/api/v1/...`.
2. **Seguridad y Renderizado de Contenido**:
   - Al renderizar Markdown con `marked`, sanitiza siempre el HTML resultante con `dompurify` antes de inyectarlo en el DOM.
3. **Internacionalización y SEO**:
   - Añade las claves de traducción correspondientes en `blog_frontend/src/i18n/` para `es`, `en` y `pt-BR`.
   - Actualiza los metadatos SEO mediante `blog_frontend/src/utils/seo.js` cuando corresponda.
4. **Validación**:
   - Ejecuta las pruebas unitarias con Vitest y verifica el build de producción:
     ```bash
     cd blog_frontend && npm test && npm run build
     ```
