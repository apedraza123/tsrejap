# Guía de Despliegue y Operación en Producción (`DEPLOY.md`)

**Sistema Institucional de Reserva y Gestión de Fichas — Consejo de la Magistratura**

---

## 1. Requisitos e Infraestructura Docker

El proyecto opera sobre Docker Engine (24+) y Docker Compose v2, más Node.js 18+ en el host (o pipeline CI/CD) para compilar los assets estáticos con Vite.

| Servicio | Contenedor | Imagen / Stack | Red / Exposición |
| :--- | :--- | :--- | :--- |
| `app` | `fichas_app` | PHP 8.1 + Apache 2.4 + Composer 2 (`Dockerfile`) | `${APP_PORT:-8000}:80` (detrás de Nginx/Reverse Proxy HTTPS) |
| `db` | `fichas_mariadb` | `mariadb:10.4.32` (volumen `mariadb_data`) | `127.0.0.1:${FORWARD_DB_PORT:-3306}:3306` (solo loopback local) |
| `phpmyadmin` | `fichas_phpmyadmin` | `phpmyadmin/phpmyadmin:5.2.1` | `127.0.0.1:${FORWARD_PMA_PORT:-8080}:80` (solo loopback / túnel SSH) |

> **Recomendación de seguridad:** En servidores productivos, acceda a `fichas_phpmyadmin` únicamente mediante túnel SSH local o levante exclusivamente los servicios principales con `docker compose up -d app db`.

---

## 2. Variables de Entorno Críticas (`.env`)

Copie la plantilla endurecida `.env.example` hacia `.env` y complete los secretos reales (nunca versione `.env` en Git):

```bash
cp .env.example .env
chmod 600 .env
```

### Parámetros obligatorios para producción

- **Aplicación y Proxy HTTPS:**
  - `APP_ENV=production`
  - `APP_DEBUG=false`
  - `APP_URL=https://fichas.magistratura.gob.bo`
  - `APP_TIMEZONE=America/La_Paz`
  - `TRUSTED_PROXIES=127.0.0.1` *(IP o CIDR exacto del proxy inverso que termina TLS; no usar `*`)*
- **Sesiones seguras:**
  - `SESSION_SECURE_COOKIE=true`
  - `SESSION_ENCRYPT=true`
  - `SESSION_LIFETIME=120`
- **Base de Datos (`fichas_db`):**
  - `DB_HOST=db` *(dentro de Docker)*
  - `DB_DATABASE=fichas_db`
  - `DB_USERNAME=fichas_user` *(o usuario dedicado con privilegios únicamente sobre `fichas_db`)*
  - `DB_PASSWORD=<contraseña_fuerte>`
  - `DB_ROOT_PASSWORD=<contraseña_root_fuerte>`
- **Correo SMTP para envío de códigos OTP (exclusivo desde `.env`):**
  - `MAIL_MAILER=smtp`
  - `MAIL_HOST=<servidor_smtp>`
  - `MAIL_PORT=587`
  - `MAIL_USERNAME=<usuario_smtp>`
  - `MAIL_PASSWORD=<secreto_smtp>`
  - `MAIL_ENCRYPTION=tls`
  - `MAIL_FROM_ADDRESS="notificaciones@magistratura.gob.bo"`
- **Política de códigos OTP:**
  - `OTP_TTL_MINUTES=5`
  - `OTP_MAX_ATTEMPTS=5`
  - `OTP_RESEND_COOLDOWN=60`
- **Cloudflare Turnstile (validación *fail-closed*):**
  - `TURNSTILE_SITE_KEY=<site_key_produccion>`
  - `TURNSTILE_SECRET_KEY=<secret_key_produccion>`

---

## 3. Instalación, Migraciones y Seeders

1. **Construir y levantar los contenedores principales:**
   ```bash
   docker compose up -d --build app db
   ```

2. **Instalar dependencias PHP optimizadas para producción y generar `APP_KEY`:**
   ```bash
   docker exec -it fichas_app composer install --no-dev --optimize-autoloader
   docker exec -it fichas_app php artisan key:generate --force
   ```

3. **Ajustar permisos de escritura del servidor web (`www-data`):**
   ```bash
   docker exec -it fichas_app sh -c "chown -R www-data:www-data storage bootstrap/cache && chmod -R ug+rwx storage bootstrap/cache"
   ```

4. **Ejecutar migraciones y parametrización inicial de sucursal:**
   - **En una base de datos existente que se actualiza al nuevo esquema parametrizable:**
     ```bash
     docker exec -it fichas_app php artisan migrate --force
     docker exec -it fichas_app php artisan db:seed --class=SucursalSeeder --force
     ```
   - **En una instalación limpia desde cero:**
     ```bash
     docker exec -it fichas_app php artisan migrate --seed --force
     ```

---

## 4. Compilación de Assets Frontend (Vite)

Compile las hojas de estilo institucionales (`app.css`, `publico.css`, `admin.css`) y módulos JavaScript hacia `public/build/manifest.json`:

```bash
npm ci
npm run build
```

Verifique que exista `public/build/manifest.json` antes de abrir el tráfico público.

---

## 5. Gestión de Cachés en Producción y Desarrollo

### Activar cachés de alto rendimiento en Producción
Ejecute tras cada despliegue o cambio en `.env`:

```bash
docker exec -it fichas_app sh -c "
  php artisan optimize:clear &&
  php artisan config:cache &&
  php artisan route:cache &&
  php artisan view:cache
"
```

### Limpiar cachés en Desarrollo o Diagnóstico
Para trabajar en local sin configuraciones ni rutas precompiladas:

```bash
docker exec -it fichas_app php artisan optimize:clear
```

---

## 6. Respaldo y Restauración de Base de Datos (`fichas_db`)

> **Importante:** Guarde siempre los respaldos **fuera** del directorio del proyecto (por ejemplo en `/var/backups/fichas_db/`) para evitar exponer volcados `.sql` en el contenedor web o en Git.

### Crear respaldo consistente en caliente (sin detener la atención)

```bash
mkdir -p /var/backups/fichas_db
chmod 700 /var/backups/fichas_db

docker exec fichas_mariadb sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction --quick --routines --triggers fichas_db' \
  | gzip -9 > "/var/backups/fichas_db/fichas_db_$(date +%Y%m%d_%H%M%S).sql.gz"
```

### Automatización diaria sugerida (`crontab -e`)

```cron
30 2 * * * docker exec fichas_mariadb sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" --single-transaction --quick fichas_db' | gzip -9 > /var/backups/fichas_db/fichas_db_$(date +\%Y\%m\%d).sql.gz && find /var/backups/fichas_db/ -name "fichas_db_*.sql.gz" -mtime +30 -delete
```

### Restaurar un respaldo `.sql.gz`

```bash
gunzip -c /var/backups/fichas_db/fichas_db_YYYYMMDD_HHMMSS.sql.gz \
  | docker exec -i fichas_mariadb sh -c 'mysql -u root -p"$MYSQL_ROOT_PASSWORD" fichas_db'
```
