---
name: docker-dev
description: >-
  Use this skill when starting, stopping, debugging, or running commands inside
  the Docker development or production environment (PHP-FPM, Nginx, MySQL, Redis,
  Mailhog) defined in docker-compose.yml and docker-compose.prod.yml.
---

# Entorno Docker (`docker-compose`)

Guía para operar los contenedores del proyecto (`app`, `nginx`, `db`, `redis`, `mailhog`).

## Archivos Principales

- Desarrollo: `docker-compose.yml` y `Dockerfile.php`
- Producción: `docker-compose.prod.yml`, `Dockerfile.prod`, `Dockerfile.php.prod`, `Dockerfile.nginx.prod`, `Dockerfile.web.prod`
- Configuración Nginx: `docker/nginx/`
- Script de inicialización: `setup.sh`

## Pasos Comunes

1. **Levantar o detener servicios en desarrollo**:
   ```bash
   docker compose up -d
   docker compose ps
   ```
2. **Ejecutar comandos de CodeIgniter 4 (`spark`) o Composer en el contenedor `app`**:
   ```bash
   docker compose exec app php spark migrate
   docker compose exec app composer test
   ```
3. **Inspeccionar logs si un servicio falla**:
   ```bash
   docker compose logs --tail=100 app nginx db redis
   ```
4. **Validación**:
   - Verifica que `docker compose ps` muestre los servicios en estado `Up` / `healthy` y que Nginx responda en el puerto configurado (`NGINX_HOST_PORT`, por defecto `8080`).
