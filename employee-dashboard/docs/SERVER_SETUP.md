# Setup Server — Dashboard Karyawan

Panduan ini menjelaskan cara menjalankan aplikasi di satu VPS (Jakarta) memakai
Docker Compose, PostgreSQL, dan Cloudflare Tunnel. Semua perintah dijalankan
dari direktori `employee-dashboard`.

> Untuk pengembangan lokal, tetap gunakan `php artisan serve` + `npm run dev`.
> Dokumen ini khusus server.

---

## 1. Arsitektur

```
Internet
   │  HTTPS
   ▼
Cloudflare (TLS + Access)
   │  tunnel keluar (tanpa port masuk)
   ▼
cloudflared ──► web (nginx) ──► app (php-fpm 8.5)
                                   ├── db (PostgreSQL 17)
queue (worker) ────────────────────┤
scheduler (cron) ──────────────────┘
                 volume: storage (upload, log)
                 volume: db-data (database)
```

- **Satu image** dipakai untuk `app`, `web`, `queue`, dan `scheduler`.
- **Tidak ada port aplikasi yang dibuka ke internet** jika memakai tunnel.
- Database dan upload disimpan di volume Docker, bukan di dalam image.

---

## 2. Kebutuhan server

| Komponen | Minimum | Disarankan |
|---|---|---|
| vCPU | 2 | 2–4 |
| RAM | 4 GB | 8 GB (jika build di server / prod+dev satu mesin) |
| Disk | 60 GB SSD/NVMe | 100 GB |
| OS | Ubuntu 24.04 LTS | Ubuntu 24.04 LTS |
| Virtualisasi | KVM | KVM |
| Bandwidth | 1 TB/bulan | 2 TB/bulan |
| Swap | 2 GB | 2 GB |

Contoh paket:

- **Biznet Gio NEO Lite MS 4.4** — 4 vCPU / 4 GB / 60 GB, ±Rp269.000/bulan.
- **Biznet Gio NEO Lite MM 8.4** — 4 vCPU / 8 GB / 60 GB, ±Rp409.000/bulan (promo).
- **Hostinger KVM 2 (data center Indonesia)** — 2 vCPU / 8 GB / 100 GB NVMe,
  promo ±Rp151.900/bulan dengan pembayaran 24 bulan; perpanjangan ±Rp232.900/bulan.
- **Hostinger KVM 4** — 4 vCPU / 16 GB / 200 GB, promo ±Rp213.900/bulan.

Catatan:

- Pilih **data center Jakarta/Indonesia** agar data tetap di Indonesia.
- Perhatikan harga perpanjangan, bukan hanya harga promo.
- Hostinger dibayar di muka lewat kartu; Biznet Gio menyediakan tagihan IDR bulanan.
- Jika perusahaan sudah punya VPS lain, **jangan campur** aplikasi ini di server
  yang sama dengan situs publik lain. Gunakan VPS terpisah.

---

## 2b. Persiapan sebelum VPS ada (bisa dilakukan sekarang)

Supaya saat VPS aktif tinggal beberapa menit, siapkan tiga hal berikut lebih dulu.

### a. Image siap pakai di GHCR

Workflow `.github/workflows/build-image.yml` membangun image setiap push ke
`main` dan menyimpannya di GHCR:

```
ghcr.io/arilvinn/dashboard:main
ghcr.io/arilvinn/dashboard:<commit-sha>
```

Setelah push pertama:

1. Buka **GitHub → Packages → dashboard → Settings**.
2. Ubah visibility menjadi **Public** (repo ini publik), **atau** login di server
   dengan token `read:packages`:

   ```bash
   echo "$GHCR_TOKEN" | docker login ghcr.io -u <username> --password-stdin
   ```

Di `.env` server, set:

```dotenv
APP_IMAGE=ghcr.io/arilvinn/dashboard:main
```

Lalu deploy dengan `PULL_IMAGE=1` (lihat langkah 5).

### b. Bootstrap otomatis

`deploy/bootstrap.sh` menyiapkan VPS baru dalam satu perintah: user `deploy`,
SSH key, hardening SSH, firewall, swap, timezone, Docker, clone repo, dan `.env`
 dengan `APP_KEY` + `DB_PASSWORD` acak.

Dari VPS baru (sebagai root):

```bash
curl -fsSL https://raw.githubusercontent.com/arilVINN/dashboardKaryawan/main/deploy/bootstrap.sh \
  -o /root/bootstrap.sh

sudo ADMIN_IP="203.0.113.10" \
     SSH_PUBLIC_KEY="ssh-ed25519 AAAA... anda@laptop" \
     APP_URL="https://app.example.co.id" \
     bash /root/bootstrap.sh
```

- `ADMIN_IP` membatasi SSH hanya dari IP tersebut. Jika kosong, port 22 terbuka
  untuk semua (diberi peringatan).
- `SSH_PUBLIC_KEY` opsional jika provider sudah memasang key Anda untuk root;
  script akan menyalinnya ke user `deploy`.
- Tambahkan `AUTO_DEPLOY=1` jika ingin langsung build + migrate + start.
- **Uji login `deploy` di sesi baru sebelum menutup sesi root.**

### c. Cloud-init (jika penyedia mendukung)

`deploy/cloud-init.yaml` bisa ditempel sebagai *user data* saat membuat VPS.
Ganti `__SSH_PUBLIC_KEY__` dengan public key Anda. File ini hanya memasang
Docker, firewall, swap, dan clone repo — **tidak berisi rahasia**.

Jika penyedia tidak mendukung cloud-init, lewati dan pakai bootstrap SSH.

### d. Rehearsal di VM lokal (gratis)

Uji seluruh proses sebelum membeli VPS memakai Multipass:

```bash
multipass launch 24.04 --name dashboard-test --memory 4G --disk 20G
multipass transfer deploy/bootstrap.sh dashboard-test:/tmp/bootstrap.sh
multipass exec dashboard-test -- sudo \
  SSH_PUBLIC_KEY="$(cat ~/.ssh/id_ed25519.pub)" \
  APP_URL="http://localhost:8080" \
  bash /tmp/bootstrap.sh
multipass shell dashboard-test
```

Di dalam VM, keluar-masuk shell sekali agar grup `docker` aktif, lalu cek
`docker compose version` dan `~/dashboard/employee-dashboard/.env`. Hapus VM
dengan `multipass delete --purge dashboard-test`.

---

## 3. Persiapan server (sekali saja)

```bash
# 1. Buat user deploy (bukan root)
adduser deploy
usermod -aG sudo deploy

# 2. SSH: hanya key, tanpa password, tanpa root login
#    (copy public key ke /home/deploy/.ssh/authorized_keys terlebih dahulu)
sed -i 's/^#*PermitRootLogin.*/PermitRootLogin no/' /etc/ssh/sshd_config
sed -i 's/^#*PasswordAuthentication.*/PasswordAuthentication no/' /etc/ssh/sshd_config
systemctl restart ssh

# 3. Firewall: hanya SSH dari IP admin.
#    Port 80/443 TIDAK perlu dibuka jika memakai Cloudflare Tunnel.
ufw default deny incoming
ufw allow from <IP-ADMIN> to any port 22 proto tcp
ufw enable

# 4. Docker
curl -fsSL https://get.docker.com | sh
usermod -aG docker deploy
# logout lalu login kembali sebagai deploy

# 5. Swap 2 GB
fallocate -l 2G /swapfile
chmod 600 /swapfile
mkswap /swapfile
swapon /swapfile
echo '/swapfile none swap sw 0 0' >> /etc/fstab

# 6. Zona waktu
timedatectl set-timezone Asia/Jakarta
```

Aktifkan pembaruan keamanan otomatis:

```bash
dpkg-reconfigure --priority=low unattended-upgrades
```

---

## 4. Ambil kode dan konfigurasi

```bash
su - deploy
git clone https://github.com/arilVINN/dashboardKaryawan.git ~/dashboard
cd ~/dashboard/employee-dashboard
cp .env.server.example .env
```

Edit `.env`:

```dotenv
COMPOSE_PROJECT_NAME=dashboard-prod
APP_URL=https://app.example.co.id
DB_PASSWORD=<password-kuat>
APP_KEY=
```

Buat `APP_KEY` langsung di server (tidak perlu container):

```bash
echo "base64:$(openssl rand -base64 32)"
```

Salin hasilnya ke `APP_KEY=` di `.env` (formatnya `base64:...`).

> Jangan pernah commit `.env`. File ini berisi password database dan APP_KEY.

---

## 5. Build dan jalankan

```bash
# Jika memakai image GHCR, cukup tarik image (build lokal dilewati):
# PULL_IMAGE=1 ../deploy/scripts/deploy.sh
docker compose build

# Nyalakan database dulu, lalu migrasi
docker compose up -d --wait db
docker compose run --rm app php artisan migrate --force

# Data dasar produksi: role, struktur divisi, COA, hari libur, opsi kalender.
# Ini TIDAK membuat akun karyawan demo.
docker compose run --rm app php artisan db:seed --class=ServerBootstrapSeeder --force

# Akun superadmin pertama (produksi)
docker compose run --rm app php artisan superadmin:create admin \
  --name="Admin Dashboard" \
  --email=admin@example.co.id \
  --password='<password-kuat>'

docker compose up -d --wait
```

Cek status dan log:

```bash
docker compose ps
docker compose logs --tail=100 app web queue scheduler
curl -fsS http://127.0.0.1:8080/up
```

Aplikasi belum bisa diakses dari luar sampai tunnel dikonfigurasi (langkah 6)
atau `WEB_BIND` diubah ke `0.0.0.0` (tidak disarankan).

---

## 6. Cloudflare Tunnel + Access (disarankan)

Tujuan: pengguna mengakses `https://app.example.co.id`, tetapi **tidak ada port
masuk** ke VPS.

1. Di Cloudflare Zero Trust → **Networks → Tunnels → Create a tunnel**
   (pilih `cloudflared`), beri nama `dashboard-prod`.
2. Salin **token** tunnel.
3. Isi token di `.env`:

   ```dotenv
   CLOUDFLARE_TUNNEL_TOKEN=<token>
   ```

4. Jalankan dengan profile tunnel:

   ```bash
   docker compose --profile tunnel up -d
   ```

5. Di konfigurasi tunnel, tambahkan **Public Hostname**:
   - Subdomain: `app`
   - Domain: `example.co.id`
   - Service: `http://web:80`
6. Di **Access → Applications**, buat aplikasi untuk `app.example.co.id`:
   - Policy: `Allow`
   - Include: daftar email staf (atau grup email perusahaan), misalnya 20 alamat.
   - Login method: One-time PIN (OTP) atau Google/Microsoft.
7. Uji dari luar: buka `https://app.example.co.id`, login lewat Access, lalu
   login aplikasi.

Catatan:

- `TRUSTED_PROXIES=172.16.0.0/12` sudah diset agar Laravel mengenali HTTPS dari
  Cloudflare. Jangan diganti menjadi `*`.
- Untuk dev/staging, buat tunnel dan Access application terpisah
  (`dev.example.co.id`), jangan memakai token yang sama.

Jika tidak memakai Cloudflare, buka port 80/443 dan terminasi TLS di reverse
proxy (misalnya Caddy) — tetapi ini menambah permukaan serangan. Untuk aplikasi
internal, tunnel lebih aman.

---

## 7. Backup dan restore

Jalankan backup harian lewat cron di user `deploy`:

```bash
crontab -e
```

```cron
15 2 * * * /home/deploy/dashboard/deploy/scripts/backup.sh >> /home/deploy/backup.log 2>&1
```

Script menghasilkan:

- `db-YYYYmmdd-HHMMSS.dump` — dump PostgreSQL
- `storage-YYYYmmdd-HHMMSS.tgz` — arsip upload

Secara default disimpan di `/var/backups/dashboard` dan dipangkas setelah 30
hari. **Salin hasil backup ke luar server**, misalnya Cloudflare R2, Biznet NEO
Object Storage, atau mesin lain:

```bash
rclone copy /var/backups/dashboard r2:dashboard-backup/prod
```

Uji restore minimal sebulan sekali:

```bash
deploy/scripts/restore.sh --yes \
  /var/backups/dashboard/db-20261201-020000.dump \
  /var/backups/dashboard/storage-20261201-020000.tgz
```

> `docker compose down -v` akan **menghapus volume database dan upload**.
> Jangan pernah menjalankannya di server.

---

## 8. Update aplikasi

```bash
~/dashboard/deploy/scripts/deploy.sh
```

Script akan: `git pull`, build image, migrasi, restart aplikasi, optimasi cache,
dan restart worker. Jika migrasi terakhir bersifat merusak, ambil backup dulu.

Rollback cepat:

```bash
cd ~/dashboard
git checkout <commit-lama>
deploy/scripts/deploy.sh
```

Rollback database hanya dari dump backup (lihat langkah 7).

---

## 9. Dev/staging di server yang sama (opsional)

Gunakan clone terpisah agar `.env`, volume, dan database tidak bercampur:

```bash
git clone ... ~/dashboard-dev
cd ~/dashboard-dev/employee-dashboard
cp .env.server.example .env
```

Di `.env` dev:

```dotenv
COMPOSE_PROJECT_NAME=dashboard-dev
APP_ENV=local
APP_DEBUG=true
APP_URL=https://dev.example.co.id
DB_DATABASE=dashboard_dev
DB_USERNAME=dashboard_dev
DB_PASSWORD=<password-lain>
WEB_PORT=8081
CLOUDFLARE_TUNNEL_TOKEN=<token-dev>
```

Jalankan dengan overlay dev (menambah Mailpit):

```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
```

Data dev boleh di-reset:

```bash
docker compose exec app php artisan migrate:fresh --seed --force
```

Jangan pernah menjalankan perintah itu di produksi.

---

## 10. Troubleshooting

| Gejala | Periksa |
|---|---|
| `502 Bad Gateway` | `docker compose logs app`; pastikan php-fpm hidup dan `app` healthy |
| Halaman blank / 500 | `storage/logs/laravel.log`, izin `storage/` dan `bootstrap/cache` |
| `APP_KEY` kosong | Isi `.env`, lalu `docker compose up -d` (container dibuat ulang) |
| Upload gagal | `client_max_body_size` (nginx) dan `upload_max_filesize` (php.ini) |
| Link/redirect salah | `APP_URL` harus sama dengan URL yang diakses |
| Cookie tidak masuk | `SESSION_SECURE_COOKIE=true` hanya untuk HTTPS |
| Email tidak terkirim | `MAIL_*` di `.env`; cek `docker compose logs queue` |
| Reminder tidak jalan | `docker compose ps scheduler`; cek `schedule:work` |
| Database tidak siap | `docker compose logs db`; cek `DB_PASSWORD` |
| Perubahan kode tidak muncul | `docker compose build app && docker compose up -d` |

Perintah berguna:

```bash
docker compose exec app php artisan about
docker compose exec app php artisan migrate:status
docker compose exec app php artisan queue:restart
docker compose exec app php artisan optimize:clear
docker compose ps
```

---

## 11. Checklist keamanan

- [ ] SSH hanya key, root login mati, firewall aktif.
- [ ] Tidak ada port 80/443 terbuka jika memakai tunnel.
- [ ] `.env` hanya bisa dibaca user `deploy` (`chmod 600`).
- [ ] `APP_DEBUG=false`, `APP_ENV=production`.
- [ ] `APP_KEY` unik dan tidak dipakai bersama dev.
- [ ] Database hanya di network Docker, tanpa port publik.
- [ ] Cloudflare Access membatasi email staf.
- [ ] Backup harian berjalan dan pernah di-restore.
- [ ] `docker compose down -v` tidak pernah dipakai di produksi.
- [ ] Akun superadmin dan password HRD kuat; `must_change_password` aktif.
- [ ] Ada dua orang yang memegang akses server (hindari bus factor).

---

## 12. Catatan penting

- **Data karyawan adalah data pribadi.** Pilih region Indonesia, batasi akses,
  dan simpan backup di lokasi yang disetujui perusahaan.
- **Jangan memakai data produksi di dev.** Jika butuh data realistis, anonimkan.
- **Jangan menjalankan `db:seed` di produksi**; buat akun lewat HRD UI.
- **Harga dan promo berubah.** Verifikasi di halaman harga penyedia sebelum membeli.
- **Setup ini portabel.** Pindah penyedia = clone repo, restore backup, ganti DNS.
