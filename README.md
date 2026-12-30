# Sistema Institucional de Reserva y Gestión de Fichas

Plataforma web para la reserva ciudadana de fichas con verificación OTP por correo electrónico, consulta pública con comprobantes PDF firmados y panel administrativo/operativo parametrizado para el **Consejo de la Magistratura**.

---

## Características Principales

- **Flujo Ciudadano Mobile-First (`/reserva` y `/consulta`):**
  - Asistente de reserva en 4 pasos con buscador de servicios en tiempo real, calendario con cupos disponibles dinámicos, validación documental (`CI` con complemento opcional, `PASAPORTE`, `C. EXT.`) y protección *fail-closed* con **Cloudflare Turnstile**.
  - Confirmación mediante código **OTP** enviado por SMTP (configurado exclusivamente en `.env`), control de intentos/reenvíos y auditoría en `otp_auditorias`.
  - Emisión y descarga de comprobantes PDF institucionales mediante **URLs temporales firmadas** (`signed`).
- **Blindaje Transaccional y Esquema Parametrizable:**
  - Asignación atómica de cupos y correlativos mediante `DB::transaction()` y bloqueos pesimistas `SELECT ... FOR UPDATE` sobre `capacidades` y `ficha_counters` (sin condiciones de carrera ni procedimientos almacenados legacy).
  - Parametrización multicriterio en tablas `sucursales`, `servicios` (tiempos por ficha, días de entrega, vigencia de código externo), `capacidades` (semanales y por fecha específica) y `bloqueos` (`FERIADO`, `BLOQUEO`, `HABILITACION`).
- **Panel de Operadores y Administración (`/dashboard/operador` y `/admin/*`):**
  - Atención por orden de prioridad configurable (ratio preferencial N:1 por sucursal) con sincronización en vivo.
  - Reserva y consulta interna asistida con comprobantes firmados (`admin.reserva.pdf`), reportes gerenciales en PDF y exportaciones CSV protegidas contra *formula injection*.
  - Separación estricta de responsabilidades Frontend: vistas Blade limpias, hojas de estilo dedicadas (`resources/css/`) y módulos JavaScript en `resources/js/` sin `innerHTML` inseguro.

---

## Arquitectura en Docker

- **`fichas_app`**: Aplicación Laravel 10 (PHP 8.1 + Apache).
- **`fichas_mariadb`**: Base de datos MariaDB 10.4.32 (`fichas_db`), publicada únicamente en `127.0.0.1`.
- **`fichas_phpmyadmin`**: Cliente de administración local en `127.0.0.1`.

---

## Inicio Rápido (Desarrollo Local)

```bash
# 1. Preparar variables de entorno
cp .env.example .env

# 2. Levantar contenedores
docker compose up -d --build

# 3. Instalar dependencias PHP, generar APP_KEY y migrar con seeders
docker exec -it fichas_app composer install
docker exec -it fichas_app php artisan key:generate
docker exec -it fichas_app php artisan migrate --seed

# 4. Instalar dependencias Node y compilar assets Vite
npm install
npm run build

# 5. Limpiar cachés para desarrollo
docker exec -it fichas_app php artisan optimize:clear
```

---

## Despliegue en Producción y Respaldos

Consulte la guía completa de hardening, variables `.env` productivas, compilación de cachés (`config:cache`, `route:cache`, `view:cache`) y respaldos de `fichas_db` en **[DEPLOY.md](DEPLOY.md)**.
