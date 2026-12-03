# Litera API

Backend REST API untuk aplikasi e-book reader **Litera** berbasis **Laravel** & **Laravel Sanctum**.

- **Base URL**: `/api/v1`
- **Authentication**: Bearer Token (`Authorization: Bearer <token>`) menggunakan **Laravel Sanctum**
- **Format Response**: JSON (`Accept: application/json`)

---

## Ringkasan Role & Middleware

| Middleware | Keterangan |
| :--- | :--- |
| *(Public)* | Dapat diakses tanpa login |
| `auth:sanctum` | Wajib menyertakan Bearer Token yang valid |
| `book.secure` | Proteksi akses unduhan/ekstraksi file e-book |
| `role:contributor,admin` | Khusus user dengan role `contributor` atau `admin` |
| `role:admin` | Khusus user dengan role `admin` |

---

## Daftar Endpoint API

### 1. Auth & Profile

| Method | Endpoint | Auth / Syarat | Keterangan & Parameter |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/auth/register` | Public | Registrasi akun baru (otomatis role `reader`).<br>**Body**: `name`, `email`, `password`, `password_confirmation` |
| `POST` | `/api/v1/auth/login` | Public | Login & mendapatkan token Sanctum.<br>**Body**: `email`, `password`, `device_name` *(opsional)* |
| `POST` | `/api/v1/auth/logout` | `auth:sanctum` | Logout & mencabut token yang sedang aktif. |
| `GET` | `/api/v1/auth/me` | `auth:sanctum` | Mengambil profil user yang sedang login. |
| `PUT` | `/api/v1/profile` | `auth:sanctum` | Update identitas profil (`name`, `email`) tanpa mengubah role.<br>**Body**: `name` *(required)*, `email` *(required, unique)* |

---

### 2. Books & Catalog

| Method | Endpoint | Auth / Syarat | Keterangan & Parameter |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/books` | Public | List buku berstatus `approved` (paginated).<br>**Query**: `search`, `title`, `author`, `per_page` *(1–50)* |
| `GET` | `/api/v1/books/categories` | Public | Mengambil daftar kategori unik (`distinct`) dari buku `approved`. |
| `GET` | `/api/v1/books/{id}` | Public *(terbatas)* | Detail buku. Buku non-`approved` hanya dapat diakses oleh pemilik atau `admin`. |
| `GET` | `/api/v1/books/{id}/download` | `auth:sanctum`, `book.secure` | Mengunduh/stream file fisik PDF atau EPUB. Buku non-`approved` hanya untuk pemilik atau `admin`. |
| `GET` | `/api/v1/books/{id}/chapters` | `auth:sanctum`, `book.secure` | Mengekstrak daftar bab dari file **EPUB** dalam format JSON (`chapter`, `title`, `content_html`). |

---

### 3. Reviews

| Method | Endpoint | Auth / Syarat | Keterangan & Parameter |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/books/{id}/reviews` | Public | List review & rating untuk buku tertentu (paginated). |
| `POST` | `/api/v1/books/{id}/reviews` | `auth:sanctum` | Tambah atau perbarui review pada buku `approved`.<br>**Body**: `rating`, `comment` *(opsional)* |

---

### 4. Reading Tracker

| Method | Endpoint | Auth / Syarat | Keterangan & Parameter |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/progress` | `auth:sanctum` | Mengambil daftar bacaan user dikelompokkan berdasarkan status (`reading`, `finished`, `on_hold`, `all`). |
| `POST` | `/api/v1/progress` | `auth:sanctum` | Sinkronisasi/upsert progres baca.<br>**Body**: `book_id`, `last_page`, `percentage`, `status` |

---

### 5. Voting (User Level)

| Method | Endpoint | Auth / Syarat | Keterangan & Parameter |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/voting-sessions` | `auth:sanctum` | List sesi voting beserta `candidate_name`, `has_voted`, `total_votes`, `yes_votes`, `neutral_votes`, `no_votes`. |
| `POST` | `/api/v1/voting-sessions/{id}/vote` | `auth:sanctum` | Mengirim/mengubah suara pada sesi voting yang masih aktif.<br>**Body**: `vote` (`YES` \| `NEUTRAL` \| `NO`) |

---

### 6. Contributor / Uploader

| Method | Endpoint | Auth / Syarat | Keterangan & Parameter |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/contributor/books` | `auth:sanctum`, `role:contributor,admin` | List buku yang diunggah oleh user yang sedang login. |
| `POST` | `/api/v1/contributor/books` | `auth:sanctum`, `role:contributor,admin` | Upload e-book baru (`multipart/form-data`). Role `admin` otomatis berstatus `approved`; lainnya `pending`.<br>**Body**: `title`, `author`, `synopsis` *(opsional)*, `cover_image` *(opsional)*, `book_file` |
| `PUT` | `/api/v1/contributor/books/{id}` | `auth:sanctum`, `role:contributor,admin` | Edit metadata buku milik sendiri.<br>**Body**: `title`, `author`, `category`, `synopsis` *(opsional)* |
| `DELETE` | `/api/v1/contributor/books/{id}` | `auth:sanctum`, `role:contributor,admin` | Hapus buku milik sendiri. |

---

### 7. Admin

| Method | Endpoint | Auth / Syarat | Keterangan & Parameter |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/admin/books/pending` | `auth:sanctum`, `role:admin` | List buku berstatus `pending` yang menunggu moderasi. |
| `PUT` | `/api/v1/admin/books/{id}/moderate` | `auth:sanctum`, `role:admin` | Setujui atau tolak buku.<br>**Body**: `status` (`approved` \| `rejected`), `rejection_note` *(opsional)* |
| `GET` | `/api/v1/admin/eligible-candidates` | `auth:sanctum`, `role:admin` | Mengambil daftar user non-admin yang dapat dijadikan kandidat voting. |
| `POST` | `/api/v1/admin/voting-sessions` | `auth:sanctum`, `role:admin` | Membuat sesi voting baru.<br>**Body**: `title`, `description` *(opsional)*, `candidate_user_id` *(non-admin)*, `deadline`, `is_active` *(opsional)* |
| `GET` | `/api/v1/admin/voting-sessions` | `auth:sanctum`, `role:admin` | List sesi voting beserta rekapitulasi hasil suara. |
| `DELETE` | `/api/v1/admin/reviews/{id}` | `auth:sanctum`, `role:admin` | Menghapus review tertentu. |
| `GET` | `/api/v1/admin/users` | `auth:sanctum`, `role:admin` | Mengambil seluruh daftar anggota non-admin. |
| `PUT` | `/api/v1/admin/users/{id}/ban` | `auth:sanctum`, `role:admin` | Suspend/ban user tertentu. |

---

## Setup Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```
