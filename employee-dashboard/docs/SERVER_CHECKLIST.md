# Checklist Setup Server — Dashboard Karyawan

Satu halaman untuk dibawa saat provisioning dan serah terima.

## Sebelum membeli VPS

- [ ] Tentukan penyedia: **Biznet Gio** (tagihan IDR, support lokal) atau
      **Hostinger** (harga promo, bayar di muka, data center Indonesia).
- [ ] Spesifikasi minimal: **2 vCPU / 4 GB RAM / 60 GB SSD**, Ubuntu 24.04, KVM.
- [ ] Pilih **data center Indonesia/Jakarta**.
- [ ] Pastikan perusahaan yang membayar dan memiliki akun (bukan akun pribadi).
- [ ] Siapkan domain/subdomain: `app.<domain-perusahaan>` dan `dev.<domain>`.
- [ ] Sepakati siapa pemilik data dan siapa yang mengelola setelah internship.

## Setelah VPS aktif

- [ ] Buat user `deploy`, matikan login root/password SSH.
- [ ] Firewall: hanya port 22 dari IP admin (80/443 tidak perlu jika tunnel).
- [ ] Install Docker + Compose plugin, tambahkan `deploy` ke grup docker.
- [ ] Aktifkan swap 2 GB dan zona waktu `Asia/Jakarta`.
- [ ] Aktifkan `unattended-upgrades`.
- [ ] Clone repo ke `~/dashboard`.

## Konfigurasi aplikasi

- [ ] `cp .env.server.example .env`.
- [ ] Isi `APP_URL`, `DB_PASSWORD`, dan `APP_KEY` (generate, jangan commit).
- [ ] `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] Pastikan `SESSION_SECURE_COOKIE=true` (HTTPS).
- [ ] `chmod 600 .env`.

## Deploy pertama

- [ ] `docker compose build` berhasil.
- [ ] `docker compose up -d --wait db` sehat.
- [ ] `php artisan migrate --force` berhasil.
- [ ] Akun superadmin dibuat (`superadmin:create`).
- [ ] **Jangan** menjalankan `db:seed` di produksi.
- [ ] `docker compose up -d --wait` — semua container sehat.
- [ ] `curl http://127.0.0.1:8080/up` mengembalikan 200.

## Akses

- [ ] Cloudflare Tunnel dibuat, token di `.env`.
- [ ] `docker compose --profile tunnel up -d`.
- [ ] Public hostname `app.<domain>` → `http://web:80`.
- [ ] Cloudflare Access membatasi ke email staf.
- [ ] Login aplikasi berhasil dari luar kantor.
- [ ] Uji upload foto dan lampiran; file tersimpan dan bisa dibuka.

## Operasional

- [ ] Backup harian terjadwal (cron) dan tersalin ke luar server.
- [ ] **Uji restore** minimal sekali sebelum go-live.
- [ ] Monitoring uptime ke `/up` (Uptime Kuma / layanan eksternal).
- [ ] Alert disk penuh dan container mati.
- [ ] `docker compose down -v` dilarang di produksi.
- [ ] Dua orang memegang akses server dan password manager bersama.
- [ ] Runbook (`SERVER_SETUP.md`) diserahkan ke pemilik setelah internship.

## Go-live

- [ ] Akun staf dibuat lewat HRD UI dengan password sementara.
- [ ] `must_change_password` aktif.
- [ ] Email SMTP produksi diuji (`php artisan mail:test`).
- [ ] Scheduler berjalan (`docker compose ps scheduler`).
- [ ] Queue worker berjalan (`docker compose ps queue`).
- [ ] Data contoh/demo dihapus atau tidak pernah dibuat.
