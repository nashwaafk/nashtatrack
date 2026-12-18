# NashTaTrack — cara menjalankan (Laragon, Windows)

Versi 18 Des 2026: tanpa fitur Lembur & Gaji.

## A. Ganti proyek yang sudah ada (C:\laragon\www\nashtatrack)
1. Cadangkan:  git add -A ; git commit -m "Sebelum ganti versi terbaru"
2. Tutup VS Code. Ganti nama folder lama, misal nashtatrack -> nashtatrack_lama
3. Ekstrak zip ini ke C:\laragon\www\ (hasilnya C:\laragon\www\nashtatrack)
4. Salin dari folder lama ke folder baru:  .env  dan folder  .git  (riwayat git)
   Salin juga isi public\images jika ada gambar lain milik Anda.
5. Lanjut ke langkah B nomor 2.

## B. Instal baru
1. copy .env.example .env      lalu  php artisan key:generate
2. composer install
3. npm.cmd install
4. Buat database "nashtatrack" di phpMyAdmin / HeidiSQL (Laragon)
5. php artisan migrate --seed        (database baru, berisi data demo)
   atau, jika database lama sudah ada:  php artisan migrate
6. php artisan storage:link
7. npm.cmd run build
8. php artisan test              -> Tests: 13 passed
9. php artisan serve             -> http://127.0.0.1:8000

Akun demo (kata sandi Demo123!):
engineer@nashtatrack.demo · pm@nashtatrack.demo · owner@nashtatrack.demo · admin.hr@nashtatrack.demo

Mulai simulasi dari nol (akun saja):  php artisan migrate:fresh --seed --seeder=FreshStartSeeder
File database\nashtatrack.sql = struktur + data demo terbaru (bisa di-Import lewat phpMyAdmin).
