# BodyGym API

REST API untuk manajemen gym menggunakan **Laravel 13** dan **PostgreSQL** (skema `sie`).

## Prasyarat

- **PHP** >= 8.3 (dengan ekstensi `pdo_pgsql` dan `pgsql` aktif)
- **Composer**
- **PostgreSQL** (sudah memiliki database `body_gym` dan skema `sie`)
- **Docker & Docker Compose** *(opsional, jika ingin menjalankan lewat container)*

---

## Cara Instalasi (Lokal / Tanpa Docker)

1. **Clone repository**
   ```bash
   git clone <url-repository-anda>
   cd bodyGym
   ```

2. **Install dependency PHP**
   ```bash
   composer install
   ```

3. **Siapkan file environment (`.env`)**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Di Windows PowerShell, gunakan `copy .env.example .env`)*

4. **Konfigurasi Database PostgreSQL di `.env`**
   Pastikan database `body_gym` dengan skema `sie` (tabel `trainers`, `membership_plans`, `members`, `subscriptions`, `attendance`) sudah tersedia di PostgreSQL Anda, lalu sesuaikan `.env`:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=body_gym
   DB_SCHEMA=sie,public
   DB_USERNAME=postgres
   DB_PASSWORD=postgres

   SESSION_DRIVER=file
   QUEUE_CONNECTION=sync
   CACHE_STORE=file
   ```

5. **Bersihkan cache konfigurasi & jalankan server**
   ```bash
   php artisan config:clear
   php artisan serve
   ```

6. **Verifikasi API**
   Buka di browser atau Postman:
   ```
   GET http://localhost:8000/api/health
   ```
   Respons sukses:
   ```json
   {
     "status": "ok",
     "app": "BodyGym"
   }
   ```

---

## Menjalankan dengan Docker (Opsional)

Jika ingin menjalankan aplikasi menggunakan Docker (`app` PHP-FPM, `nginx`, dan `postgres:19-alpine`):

1. Pastikan **Docker Desktop** sudah berjalan.
2. Sesuaikan `DB_HOST` di `.env`:
   - `DB_HOST=host.docker.internal` jika menghubungkan container Laravel ke PostgreSQL lokal di host.
   - `DB_HOST=postgres` jika menggunakan service PostgreSQL bawaan Docker.
3. Jalankan container:
   ```bash
   docker compose up -d --build
   docker compose exec app php artisan config:clear
   ```
4. API dapat diakses melalui `http://localhost:8000/api/health`.

---

## Dokumentasi Endpoint & Alur API

Daftar lengkap endpoint, contoh request Postman, alur proses API, arti HTTP status code, dan design pattern tersedia di [docs/API_ENDPOINTS.md](docs/API_ENDPOINTS.md).

## Testing

```bash
php artisan test
```
