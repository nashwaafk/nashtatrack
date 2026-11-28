# NashTaTrack — Panduan Membangun Step by Step (Laravel + MySQL + Blade + Tailwind)

Kode di folder ini berisi **semua file yang ditambah atau diganti** dari proyek Laravel baru.
Caranya: buat proyek Laravel bersih, lalu salin file-file ini mengikuti urutan langkah di bawah.
Sebaiknya setiap langkah di-commit ke GitHub (riwayat commit ikut dinilai).

---

## Langkah 0 — Prasyarat (sekali saja)

| Kebutuhan | Versi | Catatan |
|---|---|---|
| PHP | 8.2+ | ekstensi pdo_mysql, mbstring, gd, zip aktif (Laragon/XAMPP sudah ada) |
| Composer | 2.x | |
| MySQL / MariaDB | 8 / 10.6+ | buat database kosong `nashtatrack` |
| Node.js | 20+ | hanya untuk `npm run build` sekali sebelum demo |

## Langkah 1 — Buat proyek Laravel & GitHub

```bash
composer create-project laravel/laravel nashtatrack
cd nashtatrack
git init && git add . && git commit -m "Init Laravel"
```

Hapus `tests/Feature/ExampleTest.php` (tes bawaan mengharapkan halaman `/` berstatus 200, sedangkan di aplikasi ini `/` dialihkan ke login).

## Langkah 2 — Konfigurasi `.env` dan `config/app.php`

Ubah bagian berikut di `.env`:

```env
APP_NAME=NashTaTrack
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nashtatrack
DB_USERNAME=root
DB_PASSWORD=
```

Di `config/app.php` ubah `'timezone' => 'UTC'` menjadi `'timezone' => 'Asia/Jakarta'`.

## Langkah 3 — Helper & paket PDF

1. Salin **`app/helpers.php`** (fungsi `rupiah()`, `jam()`, `tgl()` untuk format tampilan).
2. Daftarkan di `composer.json` bagian `autoload`:

```json
"autoload": {
    "files": ["app/helpers.php"],
    "psr-4": { ... biarkan seperti semula ... }
}
```

3. Jalankan:

```bash
composer dump-autoload
composer require barryvdh/laravel-dompdf
```

> Kalau DomPDF belum terpasang, tombol "Unduh PDF" tetap berfungsi: halaman cetak terbuka dan bisa disimpan lewat **Ctrl+P → Save as PDF**.

## Langkah 4 — Fondasi aplikasi

| File | Fungsi |
|---|---|
| `config/nashtatrack.php` | Parameter bisnis: kapasitas 40 jam/minggu, maks 12 jam/hari, denda 1‰/hari, maks 50 hari. **Berguna saat live code**: ubah angka di sini. |
| `bootstrap/app.php` | Mendaftarkan alias middleware `role` dan arah redirect tamu/pengguna. |
| `app/Http/Middleware/RoleMiddleware.php` | Hak akses per peran (fitur 02). Dipakai di route: `->middleware('role:pm')`. |
| `app/Providers/AppServiceProvider.php` | Bahasa Indonesia untuk tanggal + pagination Tailwind. |
| `lang/id/validation.php` | Pesan validasi Bahasa Indonesia (fitur 08). |

Commit: `git commit -m "Fondasi: config, middleware role, bahasa"`

## Langkah 5 — Database: migration (ERD)

Salin semua file di `database/migrations/`. File users **mengganti** bawaan Laravel.

| File | Tabel | Peran dalam tugas besar |
|---|---|---|
| `0001_01_01_000000_create_users_table.php` | users, password_reset_tokens, sessions | **Master 1**: Karyawan + 4 peran |
| `2026_11_24_000001_create_clients_table.php` | clients | **Master 2**: Klien |
| `2026_11_24_000002_create_projects_table.php` | projects | **Master 3**: Proyek + `budget_hours` (= "stok") |
| `2026_11_24_000003_create_tasks_table.php` | tasks | Tugas yang ditugaskan PM |
| `2026_11_24_000004_create_timesheets_table.php` | timesheets, timesheet_lines | **Transaksi inti** (header + detail) |
| `2026_11_24_000005_create_attendances_table.php` | attendances, attendance_corrections | Absensi & koreksi |

Relasi utama untuk ERD:

```
clients 1──* projects 1──* tasks *──1 users (assignee)
users 1──* timesheets 1──* timesheet_lines *──1 tasks
users 1──* attendances, users 1──* attendance_corrections
```

## Langkah 6 — Model

| File | Isi penting |
|---|---|
| `app/Models/User.php` | Konstanta `ROLES`, relasi, `hoursBetween()` (jam timesheet per periode) |
| `app/Models/Client.php` | `nextCode()` → CLT-001 otomatis |
| `app/Models/Project.php` | **Perhitungan otomatis**: `usedHours()`, `budgetInfo()` (sisa "stok"), `weightedProgress()`, `scheduleInfo()` (hari terlambat + denda) |
| `app/Models/Task.php` | Konstanta status, `actualHours()`, `isOverdue()` |
| `app/Models/Timesheet.php` | Status transaksi, nomor otomatis TS-0001, `totalHours()`, `projectImpact()` |
| `app/Models/TimesheetLine.php` | Baris detail transaksi |
| `app/Models/Attendance.php`, `AttendanceCorrection.php` | Absensi & koreksi |

Commit: `git commit -m "Migration dan model"`

## Langkah 7 — Service transaksi

`app/Services/TimesheetApprovalService.php`: proses persetujuan timesheet di dalam `DB::transaction()` + `lockForUpdate()`.
Urutannya: cek sisa anggaran jam per proyek → tolak kalau tidak cukup (seperti stok kurang) → ubah status → perbarui tugas.
Kalau dosen bertanya "kenapa pakai transaction?", jawabannya: supaya dua PM yang menyetujui bersamaan tidak memakai sisa anggaran yang sama dua kali.

## Langkah 8 — Validasi (Form Request)

| File | Aturan yang mudah ditunjukkan saat demo |
|---|---|
| `TimesheetRequest.php` | tanggal ≤ hari ini, maks 14 hari ke belakang, 1 timesheet per tanggal, jam 0,5–12 kelipatan 0,5, tugas tidak boleh dobel, total ≤ 12 jam |
| `TaskProgressRequest.php` | progres 0–100 kelipatan 10, bukti wajib jika 100%, kendala wajib jika dicentang |
| `ProjectRequest.php` | format PRJ-001, tanggal selesai ≥ mulai, anggaran ≥ jam terpakai |
| `TaskRequest.php` | tenggat di dalam periode proyek, Engineer harus aktif |
| `ClientRequest.php` | email valid, format telepon, nama unik |
| `UserRequest.php` | NIK/email/username unik, kata sandi min 8 huruf+angka, admin tak bisa mencabut perannya sendiri |

## Langkah 9 — Controller

| Folder / File | Peran | Fitur |
|---|---|---|
| `Auth/LoginController.php` | semua | Login + sesi + logout (fitur 01) |
| `DashboardController.php` | semua | Dashboard berbeda per peran (fitur 09) |
| `Engineer/TaskController.php` | Engineer | Daftar tugas (cari/filter/urut), update progres + upload bukti |
| `Engineer/TimesheetController.php` | Engineer | **CRUD transaksi timesheet**: Draft / Ajukan |
| `Engineer/AttendanceController.php` | Engineer | Check-in (dengan lokasi) & check-out |
| `Engineer/CorrectionController.php` | Engineer | Ajukan koreksi presensi |
| `Pm/ProjectController.php` | PM | CRUD proyek |
| `Pm/TaskController.php` | PM | CRUD tugas di dalam proyek (nested route) |
| `Pm/ClientController.php` | PM | CRUD klien |
| `Pm/TaskVerificationController.php` | PM | Setujui / minta revisi tugas |
| `Pm/TimesheetApprovalController.php` | PM | **Setujui / tolak timesheet** |
| `Pm/ReportController.php` | PM | 3 jenis laporan + export CSV/PDF (fitur 06) |
| `Owner/ProductivityController.php` | Owner | TCR, jam disetujui, utilisasi per Engineer |
| `Admin/UserController.php` | Admin/HR | CRUD akun + peran |
| `Admin/AttendanceController.php` | Admin/HR | Kehadiran harian |
| `Admin/CorrectionController.php` | Admin/HR | Verifikasi koreksi presensi |

## Langkah 10 — Route

Salin `routes/web.php`. Route dikelompokkan per peran dengan `prefix`, `name`, dan `middleware('role:...')`.
Cek hasilnya dengan:

```bash
php artisan route:list --except-vendor
```

Commit: `git commit -m "Controller, request, route"`

## Langkah 11 — Tampilan (Blade + Tailwind)

1. Ganti **`resources/css/app.css`** (warna brand NashTa: oranye, teal, navy).
2. Salin seluruh **`resources/views/`**:
   - `layouts/app.blade.php`: top bar + sidebar per peran (di HP berubah jadi navigasi bawah → fitur 10 responsif)
   - `components/*`: komponen yang dipakai ulang (`<x-pill>`, `<x-bar>`, `<x-metric>`, `<x-task-card>`, dll.)
   - `auth/login.blade.php`: login dengan pilihan peran
   - `dashboard/*`, `engineer/*`, `pm/*`, `owner/*`, `admin/*`, `errors/403.blade.php`
3. Build aset sekali (setelah ini aplikasi tidak butuh internet saat demo):

```bash
npm install
npm run build
```

## Langkah 12 — Data awal (seeder) & jalankan

Salin `database/seeders/DatabaseSeeder.php` dan `database/factories/UserFactory.php`, lalu:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Buka http://127.0.0.1:8000. Akun demo (kata sandi semua: **Demo123!**):

| Peran | Email |
|---|---|
| Engineer | engineer@nashtatrack.demo |
| Project Manager | pm@nashtatrack.demo |
| Owner / Management | owner@nashtatrack.demo |
| Admin / HR | admin.hr@nashtatrack.demo |

Semua tanggal di seeder **relatif terhadap hari ini**. Jadi kondisi demo selalu sama: Proyek D terlambat 12 hari (denda Rp 10,2 jt), Proyek A anggaran jam menipis, dan ada 2 timesheet menunggu persetujuan.

## Langkah 13 — Uji otomatis

Salin `tests/Feature/NashTaTrackTest.php`, lalu jalankan:

```bash
php artisan test
```

Tes ini mencakup login per peran, hak akses 403, transaksi timesheet, validasi 12 jam, pengurangan anggaran saat disetujui, penolakan saat anggaran kurang, rumus denda, dan export CSV.

---

## Peta 10 fitur wajib → file

| # | Fitur | Di mana |
|---|---|---|
| 01 | Login & sesi | `LoginController`, `auth/login.blade.php`, session regenerate/invalidate |
| 02 | Peran berbeda | `RoleMiddleware`, grup route `role:engineer/pm/owner/admin` |
| 03 | CRUD ≥ 3 master | Akun (`Admin/UserController`), Klien (`Pm/ClientController`), Proyek (`Pm/ProjectController`) + Tugas |
| 04 | Transaksi + status | Timesheet: `Engineer/TimesheetController` → `Pm/TimesheetApprovalController` + `TimesheetApprovalService` |
| 05 | Perhitungan otomatis | `Project::budgetInfo()` (stok jam), `Timesheet::totalHours()`, `weightedProgress()`, `scheduleInfo()` (denda), utilisasi di `ProductivityController` |
| 06 | Laporan + CSV/PDF | `Pm/ReportController`, `pm/reports/*.blade.php` |
| 07 | Cari, filter, urut | Tugas, Proyek, Klien, Timesheet PM, Akun, Produktivitas |
| 08 | Validasi & pesan error | `app/Http/Requests/*`, `lang/id/validation.php` |
| 09 | Dashboard ringkas | `DashboardController` + `dashboard/*.blade.php` |
| 10 | Responsif | Tailwind `md:`/`lg:`/`xl:`, sidebar jadi navigasi bawah di HP |

## Skenario demo 10 menit (2 peran berbeda)

1. **Engineer** login → dashboard (kapasitas minggu ini) → Timesheet → *Buat timesheet*: isi 2 baris, perhatikan total jam dan dampak anggaran berubah otomatis → *Ajukan ke PM*.
2. Coba isi 13 jam → muncul pesan error validasi.
3. **PM** login → Persetujuan Jam → tinjau timesheet Engineer A → lihat "sisa − diajukan = sisa baru" → Setujui.
4. Buka timesheet lain yang melebihi sisa anggaran Proyek A → tombol Setujui terkunci (stok tidak cukup).
5. Proyek → Detail Proyek D → buka "Lihat rumus perhitungan otomatis" (progres berbobot, sisa jam, denda).
6. Laporan → Anggaran Jam & Jadwal Proyek → Unduh CSV & PDF.
7. (Opsional) **Owner** → Produktivitas → urutkan berdasarkan utilisasi.

## Ide live code yang aman dicoba

- Ubah batas jam harian: `config/nashtatrack.php` → `'daily_max' => 10`.
- Tambah validasi: di `ClientRequest` ubah `'pic_name'` menjadi `['required', 'string', 'min:3', 'max:80']`.
- Ubah query: di `Pm/ProjectController@index` tambah urutan baru, mis. `'start' => $projects->sortBy('start_date')`.
- Ubah ambang "Menipis": `config/nashtatrack.php` → `'budget_warning_pct' => 70`.

## Saran pembagian kerja tim (5 orang)

| Anggota | Bagian |
|---|---|
| 1 | Langkah 2–7: fondasi, migration, model, service |
| 2 | Engineer: tugas, timesheet (form + JS total otomatis), absensi, koreksi |
| 3 | PM: proyek, tugas, klien, verifikasi |
| 4 | PM: persetujuan timesheet, laporan CSV/PDF + Owner: produktivitas |
| 5 | Admin/HR + layout, komponen, login, seeder, tes |

Setiap anggota commit dari akunnya sendiri, supaya riwayat GitHub menunjukkan kontribusi masing-masing.
