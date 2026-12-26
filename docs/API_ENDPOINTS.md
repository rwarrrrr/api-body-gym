# BodyGym API Endpoints (Postman Guide)

**Base URL:** `http://localhost:8000`

**Header yang disarankan di Postman:**
- `Accept: application/json`
- `Content-Type: application/json` (untuk `POST`, `PUT`, `PATCH`)

---

## Logika & Alur Proses API



### 1. Alur Request Masuk & Routing
1. Request dari client/Postman masuk ke server Laravel (`http://localhost:8000` via `php artisan serve` atau web server lokal).
2. Laravel mencocokkan URL di `routes/api.php` (otomatis ber-prefix `/api`).
3. Route khusus (`/search`, `/members/with-subscriptions`, `/members/{id}/subscriptions`) didaftarkan **lebih dulu** sebelum `apiResource` agar kata `search` atau `with-subscriptions` tidak dianggap sebagai `{id}`.
4. Konfigurasi di `bootstrap/app.php` memaksa semua exception pada route `api/*` (atau header `Accept: application/json`) dikembalikan dalam format **JSON** (bukan HTML).

### 2. Koneksi Database & Skema `sie`
- Koneksi menggunakan driver `pgsql` ke database `body_gym` dengan `search_path` `sie,public` (`DB_SCHEMA=sie,public`).
- Semua model (`Trainer`, `MembershipPlan`, `Member`, `Subscription`, `Attendance`) menonaktifkan `$timestamps = false` dan memakai primary key masing-masing (`trainer_id`, `plan_id`, `member_id`, `subscription_id`, `attendance_id`).

### 3. Alur CRUD (`index`, `show`, `store`, `update`, `destroy`)
- **`GET /api/{resource}` (`index`)**: Menjalankan query terurut berdasarkan primary key, menerapkan filter jika ada query param, lalu mengembalikan semua data (`{"data": [...]}`) atau hasil paginasi jika parameter `per_page` dikirim.
- **`GET /api/{resource}/{id}` (`show`)**: Mencari data dengan `findOrFail($id)`. Jika tidak ditemukan mengembalikan `404 Not Found` dalam JSON. Khusus `members`, `subscriptions`, dan `attendance`, relasi terkait (`trainer`, `member`, `plan`) ikut dimuat.
- **`POST /api/{resource}` (`store`)**: Memvalidasi input (tipe data, `required`, `unique`, `exists` foreign key, serta `end_date >= start_date` / `check_out >= check_in`). Jika gagal mengembalikan `422 Unprocessable Entity`; jika valid menyimpan baris baru, melakukan `refresh()` agar nilai default PostgreSQL (`join_date`, `status`, `check_in`) ikut terbaca, lalu mengembalikan `201 Created`.
- **`PUT` / `PATCH /api/{resource}/{id}` (`update`)**: Mencari data (`findOrFail`), memvalidasi field yang dikirim (`sometimes`), memperbarui data, lalu mengembalikan `200 OK` dengan data terbaru (`fresh()`).
- **`DELETE /api/{resource}/{id}` (`destroy`)**: Mencari data (`findOrFail`), menghapus baris dari database, dan mengembalikan `200 OK` berisi pesan sukses.

### 4. Alur Search (`/api/{resource}/search`)
Trait `AppliesSearchFilters` memproses filter secara bertahap (dapat dikombinasikan dalam satu request):
1. **By ID**: Jika `id` atau nama primary key (`member_id`, `trainer_id`, dll.) dikirim, dicocokkan exact (`=`).
2. **Exact Filter**: Parameter tanggal, foreign key, atau angka exact (`hire_date`, `join_date`, `trainer_id`, `member_id`, `plan_id`, `duration_months`, `start_date`, `end_date`, `check_in_date`, `check_out_date`).
3. **Range Filter**: Khusus `membership-plans`, mendukung `min_price` (`>=`) dan `max_price` (`<=`).
4. **Partial Match (Case-Insensitive)**: Kolom teks (`full_name`, `email`, `phone`, `specialty`, `plan_name`, `description`, `status`) dicocokkan menggunakan `LOWER(kolom) LIKE %nilai%`.
5. **Global Keyword (`q`)**: Jika `q` dikirim, mencocokkan nilai di seluruh kolom teks/ID tabel terkait menggunakan `OR LOWER(CAST(kolom AS TEXT)) LIKE %q%`.

### 5. Alur Member & Subscription (`/members/with-subscriptions` & `/members/{id}/subscriptions`)
- **`GET /api/members/with-subscriptions`**:
  1. Menerapkan filter member (`id`, `q`, `full_name`, `email`, `phone`, `trainer_id`, `join_date`).
  2. Melakukan *eager loading* relasi `trainer` dan `subscriptions.plan`.
  3. Jika parameter `status` dikirim (mis. `?status=Active`), menyaring member menggunakan `whereHas('subscriptions', ...)` agar hanya member yang memiliki subscription dengan status tersebut yang tampil.
- **`GET /api/members/{id}/subscriptions`**:
  1. Mengambil 1 member berdasarkan `member_id` (`findOrFail`).
  2. Memuat relasi `trainer` serta seluruh daftar `subscriptions` beserta detail `plan` masing-masing.

### 6. Arti HTTP Response Code
| Status Code | Arti | Kapan Muncul di API Ini |
|---|---|---|
| `200 OK` | Request berhasil | `GET` (list/detail/search), `PUT`/`PATCH` (update berhasil), `DELETE` (hapus berhasil) |
| `201 Created` | Data baru berhasil dibuat | `POST` (`store`) berhasil menyimpan baris baru ke database |
| `404 Not Found` | Data atau route tidak ditemukan | ID tidak ada di database (`findOrFail`) atau URL endpoint salah |
| `405 Method Not Allowed` | HTTP method tidak didukung route | Misal mengirim `POST` ke endpoint khusus `GET` seperti `/api/members/with-subscriptions` |
| `422 Unprocessable Entity` | Validasi input gagal | Field wajib kosong, email/telepon duplikat (`unique`), foreign key tidak ada (`exists`), atau format tanggal salah |
| `500 Internal Server Error` | Kesalahan di sisi server | Error tak terduga atau koneksi ke PostgreSQL bermasalah |

### 7. Design Pattern yang Digunakan
1. **MVC (Model–View–Controller)** — Pola arsitektur utama Laravel: **Model** (`app/Models/*`) menangani representasi tabel dan relasi, **Controller** (`app/Http/Controllers/Api/*`) menangani request/validasi, dan untuk API-only layer View digantikan oleh **JSON Response**.
2. **Active Record Pattern** — Diterapkan oleh **Eloquent ORM** (`Trainer`, `MembershipPlan`, `Member`, `Subscription`, `Attendance`), di mana setiap class model terikat langsung ke 1 tabel di skema `sie` dan menyediakan operasi query serta persistensi (`findOrFail`, `create`, `update`, `delete`).
3. **Front Controller & Pipeline (Middleware) Pattern** — Semua request masuk melalui satu entry point (`public/index.php` + `bootstrap/app.php`), melewati pipeline middleware Laravel, lalu diarahkan oleh `routes/api.php` ke controller yang sesuai.
4. **Trait / Horizontal Reuse (`AppliesSearchFilters`)** — Logika filter exact, partial match, keyword global (`q`), dan paginasi dipisahkan ke trait `app/Http/Controllers/Api/Concerns/AppliesSearchFilters.php` agar dipakai ulang di kelima controller tanpa duplikasi kode.

---

## 1. Health Check

### Cek Status API
- **Method:** `GET`
- **URL:** `http://localhost:8000/api/health`

---

## 2. Trainers (`/api/trainers`)

### 2.1 List Semua Trainer
- **Method:** `GET`
- **URL:** `http://localhost:8000/api/trainers`
- **Dengan pagination:** `http://localhost:8000/api/trainers?per_page=10`

### 2.2 Search Trainer
- **Method:** `GET`
- **By keyword:** `http://localhost:8000/api/trainers/search?q=budi`
- **By parameter:** `http://localhost:8000/api/trainers/search?specialty=cardio&hire_date=2026-01-15`
- **By ID:** `http://localhost:8000/api/trainers/search?id=1`
- **Query Params:** `id`, `trainer_id`, `q`, `full_name`, `specialty`, `phone`, `hire_date` (`YYYY-MM-DD`), `per_page` (`1..100`)

### 2.3 Detail 1 Trainer
- **Method:** `GET`
- **URL:** `http://localhost:8000/api/trainers/1`

### 2.4 Tambah Trainer
- **Method:** `POST`
- **URL:** `http://localhost:8000/api/trainers`
- **Body (`raw` JSON):**
```json
{
  "full_name": "Budi Santoso",
  "specialty": "Strength & Conditioning",
  "phone": "081234567890",
  "hire_date": "2026-01-15"
}
```
*(Wajib: `full_name`. `phone` harus unik.)*

### 2.5 Update Trainer
- **Method:** `PUT` atau `PATCH`
- **URL:** `http://localhost:8000/api/trainers/1`
- **Body (`raw` JSON):**
```json
{
  "full_name": "Budi Santoso",
  "specialty": "Cardio & HIIT",
  "phone": "081234567890"
}
```

### 2.6 Hapus Trainer
- **Method:** `DELETE`
- **URL:** `http://localhost:8000/api/trainers/1`

---

## 3. Membership Plans (`/api/membership-plans`)

### 3.1 List Semua Paket
- **Method:** `GET`
- **URL:** `http://localhost:8000/api/membership-plans`
- **Dengan pagination:** `http://localhost:8000/api/membership-plans?per_page=10`

### 3.2 Search Paket
- **Method:** `GET`
- **By keyword:** `http://localhost:8000/api/membership-plans/search?q=gold`
- **By rentang harga & durasi:** `http://localhost:8000/api/membership-plans/search?duration_months=1&min_price=100000&max_price=500000`
- **By ID:** `http://localhost:8000/api/membership-plans/search?id=1`
- **Query Params:** `id`, `plan_id`, `q`, `plan_name`, `description`, `duration_months`, `price`, `min_price`, `max_price`, `per_page` (`1..100`)

### 3.3 Detail 1 Paket
- **Method:** `GET`
- **URL:** `http://localhost:8000/api/membership-plans/1`

### 3.4 Tambah Paket
- **Method:** `POST`
- **URL:** `http://localhost:8000/api/membership-plans`
- **Body (`raw` JSON):**
```json
{
  "plan_name": "Gold Monthly",
  "duration_months": 1,
  "price": 350000,
  "description": "Akses penuh semua alat gym dan kelas grup"
}
```
*(Wajib: `plan_name`, `duration_months`, `price`.)*

### 3.5 Update Paket
- **Method:** `PUT` atau `PATCH`
- **URL:** `http://localhost:8000/api/membership-plans/1`
- **Body (`raw` JSON):**
```json
{
  "plan_name": "Gold Monthly Promo",
  "price": 325000
}
```

### 3.6 Hapus Paket
- **Method:** `DELETE`
- **URL:** `http://localhost:8000/api/membership-plans/1`

---

## 4. Members (`/api/members`)

### 4.1 List Semua Member
- **Method:** `GET`
- **URL:** `http://localhost:8000/api/members`
- **Dengan pagination:** `http://localhost:8000/api/members?per_page=10`

### 4.2 Search Member
- **Method:** `GET`
- **By keyword:** `http://localhost:8000/api/members/search?q=andi`
- **By parameter:** `http://localhost:8000/api/members/search?trainer_id=1&email=andi@example.com`
- **By ID:** `http://localhost:8000/api/members/search?id=1`
- **Query Params:** `id`, `member_id`, `q`, `full_name`, `email`, `phone`, `trainer_id`, `join_date` (`YYYY-MM-DD`), `per_page` (`1..100`)

### 4.3 List Semua Member Beserta Subscriptionnya
- **Method:** `GET`
- **Semua member + subscription:** `http://localhost:8000/api/members/with-subscriptions`
- **Filter status subscription:** `http://localhost:8000/api/members/with-subscriptions?status=Active`
- **Filter nama member + pagination:** `http://localhost:8000/api/members/with-subscriptions?full_name=andi&per_page=10`
- **Query Params:** `id`, `member_id`, `q`, `full_name`, `email`, `phone`, `trainer_id`, `join_date`, `status`, `per_page`

### 4.4 Detail 1 Member Beserta Subscriptionnya
- **Method:** `GET`
- **URL:** `http://localhost:8000/api/members/1/subscriptions`

### 4.5 Detail 1 Member
- **Method:** `GET`
- **URL:** `http://localhost:8000/api/members/1`

### 4.6 Tambah Member
- **Method:** `POST`
- **URL:** `http://localhost:8000/api/members`
- **Body (`raw` JSON):**
```json
{
  "full_name": "Andi Wijaya",
  "email": "andi@example.com",
  "phone": "081298765432",
  "join_date": "2026-12-21",
  "trainer_id": 1
}
```
*(Wajib: `full_name`, `email` unik. `trainer_id` opsional, harus ada di `trainers`.)*

### 4.7 Update Member
- **Method:** `PUT` atau `PATCH`
- **URL:** `http://localhost:8000/api/members/1`
- **Body (`raw` JSON):**
```json
{
  "full_name": "Andi Wijaya Putra",
  "phone": "081298765499",
  "trainer_id": 1
}
```

### 4.8 Hapus Member
- **Method:** `DELETE`
- **URL:** `http://localhost:8000/api/members/1`

---

## 5. Subscriptions (`/api/subscriptions`)

### 5.1 List Semua Subscription
- **Method:** `GET`
- **URL:** `http://localhost:8000/api/subscriptions`
- **Dengan pagination:** `http://localhost:8000/api/subscriptions?per_page=10`

### 5.2 Search Subscription
- **Method:** `GET`
- **By parameter:** `http://localhost:8000/api/subscriptions/search?member_id=1&status=Active`
- **By tanggal:** `http://localhost:8000/api/subscriptions/search?start_date=2026-12-21&end_date=2027-01-21`
- **By ID:** `http://localhost:8000/api/subscriptions/search?id=1`
- **Query Params:** `id`, `subscription_id`, `member_id`, `plan_id`, `start_date`, `end_date`, `status`, `q`, `per_page` (`1..100`)

### 5.3 Detail 1 Subscription
- **Method:** `GET`
- **URL:** `http://localhost:8000/api/subscriptions/1`

### 5.4 Tambah Subscription
- **Method:** `POST`
- **URL:** `http://localhost:8000/api/subscriptions`
- **Body (`raw` JSON):**
```json
{
  "member_id": 1,
  "plan_id": 1,
  "start_date": "2026-12-21",
  "end_date": "2027-01-21",
  "status": "Active"
}
```
*(Wajib: `member_id`, `plan_id`, `start_date`, `end_date` >= `start_date`.)*

### 5.5 Update Subscription
- **Method:** `PUT` atau `PATCH`
- **URL:** `http://localhost:8000/api/subscriptions/1`
- **Body (`raw` JSON):**
```json
{
  "status": "Expired",
  "end_date": "2026-12-31"
}
```

### 5.6 Hapus Subscription
- **Method:** `DELETE`
- **URL:** `http://localhost:8000/api/subscriptions/1`

---

## 6. Attendance (`/api/attendance`)

### 6.1 List Semua Absensi
- **Method:** `GET`
- **URL:** `http://localhost:8000/api/attendance`
- **Dengan pagination:** `http://localhost:8000/api/attendance?per_page=10`

### 6.2 Search Absensi
- **Method:** `GET`
- **By member & tanggal check-in:** `http://localhost:8000/api/attendance/search?member_id=1&check_in_date=2026-12-26`
- **By ID:** `http://localhost:8000/api/attendance/search?id=1`
- **Query Params:** `id`, `attendance_id`, `member_id`, `check_in_date` (`YYYY-MM-DD`), `check_out_date` (`YYYY-MM-DD`), `q`, `per_page` (`1..100`)

### 6.3 Detail 1 Absensi
- **Method:** `GET`
- **URL:** `http://localhost:8000/api/attendance/1`

### 6.4 Tambah Absensi (Check-in)
- **Method:** `POST`
- **URL:** `http://localhost:8000/api/attendance`
- **Body (`raw` JSON):**
```json
{
  "member_id": 1,
  "check_in": "2026-12-26 08:30:00"
}
```
*(Wajib: `member_id`. `check_in` opsional karena default database `CURRENT_TIMESTAMP`.)*

### 6.5 Update Absensi (Check-out)
- **Method:** `PUT` atau `PATCH`
- **URL:** `http://localhost:8000/api/attendance/1`
- **Body (`raw` JSON):**
```json
{
  "check_out": "2026-12-26 10:15:00"
}
```

### 6.6 Hapus Absensi
- **Method:** `DELETE`
- **URL:** `http://localhost:8000/api/attendance/1`
