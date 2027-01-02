# REST API Wilayah: Province, City, dan District

Tugas 1 & 2 Pemrograman Web Service. REST API wilayah Indonesia (provinsi, kota/kabupaten, kecamatan) dengan Laravel 13.

## Identitas

- Nama: Rizky Ramadhan
- NIM: 24010110082

## Perhitungan Nomor Provinsi

Nomor provinsi = (dua digit terakhir NIM mod 38) + 1

82 mod 38 = 6, lalu 6 + 1 = 7, yaitu **Bengkulu** (kode 17).

Data seeder berisi 4 kota/kabupaten Bengkulu (17.71, 17.01, 17.02, 17.03), masing-masing dengan 2 kecamatan.

## Kebutuhan

- PHP 8.3 atau lebih baru
- Composer
- MySQL/MariaDB (misalnya lewat XAMPP)

## Instalasi

```bash
git clone https://github.com/24010110082-Rizky/pws-24010110082.git
cd pws-24010110082
composer install
cp .env.example .env
php artisan key:generate
```

Buka `.env`, lalu atur koneksi database:

```env
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=webservice-laravel
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan migrasi dan isi data awal:

```bash
php artisan migrate:fresh --seed
php artisan serve
```

API berjalan di `http://127.0.0.1:8000`. Kirim header `Accept: application/json` pada setiap request.

## Endpoint

### Province

| Method | URL | Keterangan | Status |
|---|---|---|---|
| GET | /api/provinces | Daftar provinsi | 200 |
| GET | /api/provinces/{province} | Detail provinsi | 200 / 404 |
| POST | /api/provinces | Tambah provinsi | 201 / 422 |
| PUT/PATCH | /api/provinces/{province} | Ubah provinsi | 200 / 422 |
| DELETE | /api/provinces/{province} | Hapus provinsi | 204 / 409 |

### City

| Method | URL | Keterangan | Status |
|---|---|---|---|
| GET | /api/cities | Daftar kota, paginasi 10, urut code | 200 |
| GET | /api/provinces/{province}/cities | Daftar kota di satu provinsi | 200 / 404 |
| GET | /api/cities/{city} | Detail kota beserta province | 200 / 404 |
| POST | /api/cities | Tambah kota | 201 / 422 |
| PUT/PATCH | /api/cities/{city} | Ubah kota (PUT lengkap, PATCH sebagian) | 200 / 422 |
| DELETE | /api/cities/{city} | Hapus kota | 204 / 409 |

### District

| Method | URL | Keterangan | Status |
|---|---|---|---|
| GET | /api/districts | Daftar kecamatan, paginasi 10, urut code | 200 |
| GET | /api/cities/{city}/districts | Daftar kecamatan di satu kota | 200 / 404 |
| GET | /api/districts/{district} | Detail kecamatan beserta city | 200 / 404 |
| POST | /api/districts | Tambah kecamatan | 201 / 422 |
| PUT/PATCH | /api/districts/{district} | Ubah kecamatan (PUT lengkap, PATCH sebagian) | 200 / 422 |
| DELETE | /api/districts/{district} | Hapus kecamatan | 204 |

## Body Request

| Endpoint | Field |
|---|---|
| POST /api/cities | `province_id`, `code` (maks 10, unik), `name` (maks 100) |
| POST /api/districts | `city_id`, `code` (maks 10, unik), `name` (maks 100) |

## Contoh Respons

`GET /api/cities/1`

```json
{
  "data": {
    "id": 1,
    "province_id": 3,
    "code": "17.71",
    "name": "Kota Bengkulu",
    "province": { "id": 3, "code": "BKL", "name": "Bengkulu" },
    "created_at": "...",
    "updated_at": "..."
  }
}
```

## Respons Error

| Kondisi | Status | Body |
|---|---|---|
| Validasi gagal | 422 | `{"message": "...", "errors": {"code": ["..."]}}` |
| Data tidak ada | 404 | `{"message": "Data not found."}` |
| URL tidak ada | 404 | `{"message": "Endpoint not found."}` |
| Province masih punya City | 409 | `{"message": "Province still has cities."}` |
| City masih punya District | 409 | `{"message": "City still has districts."}` |

Penghapusan memakai soft delete: data hanya ditandai di kolom `deleted_at`.

## Tugas 3: JWT dan Hak Akses

### Akun uji

| Email | Password | Role |
|---|---|---|
| admin@example.com | admin123 | admin |
| operator@example.com | operator123 | operator |
| user@example.com | user123 | user |

### Tabel hak akses

| Endpoint | Tanpa token | user | operator | admin |
|---|---|---|---|---|
| GET provinces, cities, districts | 401 | 200 | 200 | 200 |
| POST, PUT, PATCH, DELETE /api/provinces | 401 | 403 | 403 | boleh |
| POST, PUT, PATCH, DELETE /api/cities dan /api/districts | 401 | 403 | boleh | boleh |
| POST /api/cities/{id}/restore dan /api/districts/{id}/restore | 401 | 403 | 403 | boleh |

### Contoh restore berhasil (200)

`POST /api/cities/7/restore` dengan token admin

```json
{
  "data": {
    "id": 7,
    "province_id": 3,
    "code": "97.97",
    "name": "Kota",
    "created_at": "2026-12-24T06:19:00.000000Z",
    "updated_at": "2026-12-24T06:22:09.000000Z"
  }
}
```

### Contoh restore ditolak (409)

`POST /api/cities/6/restore` setelah provinsinya dihapus

```json
{ "message": "Province is deleted." }
```


## Tugas 4: Audit Log, Dokumentasi, dan Pengujian

### Contoh baris audit log

Diambil dari `storage/logs/audit-2027-01-01.log` di komputer saya, setelah admin mengubah nama city lewat `PATCH /api/cities/1`:

```json
{
  "message": "city.updated",
  "context": {
    "user_id": 1,
    "id": 1,
    "changes": {
      "name": { "old": "Kota Bengkulu Baru", "new": "Kota Bengkulu" }
    }
  },
  "level_name": "INFO",
  "datetime": "2027-01-01T10:59:47.943705+00:00",
  "extra": { "request_id": "528ad18f-8c29-481e-93cf-d594c78b9b09" }
}
```

Log aslinya satu baris per kejadian. Di atas dirapikan agar mudah dibaca.

### Screenshot hasil test

Hasil `php artisan test` di komputer saya: 27 test lulus.

![Hasil php artisan test](docs/test-hijau.png)