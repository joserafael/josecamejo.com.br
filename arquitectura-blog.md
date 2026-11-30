Actúa como un Arquitecto de Software Senior especializado en desarrollo Full-Stack desacoplado. Necesito diseñar y construir mi blog personal **desde cero** con una arquitectura estrictamente separada: una API RESTful en el backend con CodeIgniter 4 y una Single Page Application (SPA) en el frontend con Vue 3.

### 1. Infraestructura y Stack Tecnológico

- **Entorno Base Backend:** Partiré de mi repositorio Dockerizado `https://github.com/joserafael/codeigniter4-docker` (PHP 8.6-FPM, Nginx, MySQL, Redis y Mailhog).
- **Backend:** PHP 8.6 (evitando funciones deprecadas en 8.6), CodeIgniter 4 en modo estrictamente API-only (respuestas estandarizadas en JSON), MySQL y Redis (para caché de endpoints públicos y rate limiting).
- **Autenticación:** JWT (`firebase/php-jwt`) con tokens Bearer para proteger las rutas de administración.
- **Frontend:** Vue 3 (Composition API + `<script setup>`), Vite, Vue Router, Pinia, Axios y `vue-i18n` (totalmente desacoplado, consumiendo únicamente la API de CI4).
- **Estilos:** Tailwind CSS (modo claro/oscuro y 100% responsivo).
- **Idiomas soportados (i18n):** Español (`es`), Inglés (`en`) y Portugués de Brasil (`pt-BR`).

### 2. Referencia de Diseño y Regla de Reconstrucción Limpia

- **Cero legado de Laravel:** Este proyecto reemplaza por completo una versión anterior hecha en Laravel (`josecamejo.com.br`). No se debe migrar ni clonar lógica, rutas web, sesiones ni plantillas Blade; todo debe diseñarse nativamente para CodeIgniter 4 API + Vue 3 SPA.
- **Fidelidad visual en el Home:** El diseño, la disposición de secciones, la jerarquía visual y la identidad estética del **Home** deben replicar fielmente el diseño de mi versión anterior (te compartiré el HTML/CSS o captura de pantalla de mi vista _Home_ actual como referencia visual al llegar a la fase de frontend para que traslades esa estructura a componentes limpios de Vue 3 + Tailwind CSS).

### 3. Requisitos de Internacionalización (Multi-idioma)

- Tanto la interfaz (menús, botones, formatos de fecha, mensajes) como el contenido de los artículos deben soportar `es`, `en` y `pt-BR`.
- **Rutas en el Frontend:** Prefijo obligatorio de idioma (`/es/...`, `/en/...`, `/pt-br/...`) con detección automática del idioma del navegador en la raíz `/`.
- **Base de datos:** Esquema normalizado donde cada artículo (`posts`) tenga una tabla de traducciones (`post_translations`) con `post_id`, `locale`, `title`, `slug` (único por idioma), `excerpt`, `content` (en formato Markdown) y metadatos SEO (`meta_title`, `meta_description`). Aplica el mismo patrón para categorías (`category_translations`) y etiquetas (`tag_translations`).
- **SEO:** Etiquetas dinámicas `<title>`, meta descripciones y `<link rel="alternate" hreflang="...">` según el idioma activo y las traducciones disponibles del artículo.

### 4. Funcionalidades del Sistema

**Parte Pública (Blog):**

- **Home:** Manteniendo el diseño de referencia (hero/presentación, artículos destacados/recientes, categorías y enlaces sociales/profesionales), alimentado dinámicamente desde la API de CI4.
- Listado completo de artículos paginado, filtrable por idioma, categoría, etiqueta y búsqueda por texto.
- Vista de lectura de artículo con renderizado de Markdown, resaltado de sintaxis para bloques de código, tiempo estimado de lectura y selector para cambiar el idioma del artículo actual si existe su traducción.
- Sección "Acerca de mí" y formulario de contacto (usando el servicio SMTP configurado en `.env` / Mailhog en desarrollo) protegido contra spam con rate limiting en Redis.

**Panel de Administración (Privado):**

- Login seguro con JWT.
- CRUD completo de artículos, categorías y etiquetas.
- Editor con pestañas por idioma (`ES` | `EN` | `PT-BR`) para redactar las traducciones de un mismo post simultáneamente, con vista previa de Markdown y subida de imágenes (portada y contenido).
- Estados de publicación: `draft` (borrador) y `published` (publicado).

### 5. Reglas de Arquitectura y Calidad

- Configura CORS en CodeIgniter 4 y las cabeceras necesarias en Nginx para permitir peticiones desde el origen del frontend en Vue 3.
- Implementa validación estricta de datos en CI4 y manejo global de excepciones HTTP en formato JSON consistente (`400`, `401`, `404`, `422`, `500`).
- Usa variables de entorno (`.env`) tanto en el backend como en el frontend.

### 6. Instrucciones de Entrega (Trabajemos por fases)

No generes todo el código de golpe de forma resumida. Procede paso a paso:

1. **Fase 1:** Entrega la estructura de carpetas recomendada (integrada con `codeigniter4-docker` + directorio `frontend/`), las migraciones y seeders de CodeIgniter 4, y la configuración inicial de CI4 (CORS, filtros JWT, conexión Redis y archivo `Routes.php`).
2. Espera mi confirmación antes de avanzar a la **Fase 2** (Controladores, Modelos y Validaciones de la API), **Fase 3** (Configuración base de Vue 3, Router, Pinia e `i18n`) y **Fase 4** (Vistas públicas basadas en mi diseño Home y Panel de Administración).
