#!/usr/bin/env bash
# Bootstrap VPS Ubuntu 24.04 untuk Dashboard Karyawan.
#
# Jalankan sebagai root pada VPS yang baru dibuat:
#
#   sudo ADMIN_IP="203.0.113.10" \
#        SSH_PUBLIC_KEY="ssh-ed25519 AAAA... anda@laptop" \
#        APP_URL="https://app.example.co.id" \
#        bash bootstrap.sh
#
# Variabel opsional:
#   DEPLOY_USER   (default: deploy)
#   REPO_URL      (default: repo GitHub proyek)
#   BRANCH        (default: main)
#   APP_DIR       (default: /home/$DEPLOY_USER/dashboard)
#   TIMEZONE      (default: Asia/Jakarta)
#   APP_IMAGE     (opsional, mis. ghcr.io/arilvinn/dashboard:main)
#   AUTO_DEPLOY   (1 untuk langsung build + migrate + start)
#
# Script ini idempotent: aman dijalankan ulang.
set -euo pipefail

DEPLOY_USER="${DEPLOY_USER:-deploy}"
REPO_URL="${REPO_URL:-https://github.com/arilVINN/dashboardKaryawan.git}"
BRANCH="${BRANCH:-main}"
APP_DIR="${APP_DIR:-/home/$DEPLOY_USER/dashboard}"
ADMIN_IP="${ADMIN_IP:-}"
SSH_PUBLIC_KEY="${SSH_PUBLIC_KEY:-}"
TIMEZONE="${TIMEZONE:-Asia/Jakarta}"
APP_URL="${APP_URL:-}"
APP_IMAGE="${APP_IMAGE:-}"
AUTO_DEPLOY="${AUTO_DEPLOY:-0}"

log() { printf '\n==> %s\n' "$*"; }
warn() { printf '\nPERINGATAN: %s\n' "$*" >&2; }

if [ "$(id -u)" -ne 0 ]; then
    echo "Jalankan sebagai root: sudo bash bootstrap.sh" >&2
    exit 1
fi

if ! grep -qiE 'ubuntu|debian' /etc/os-release 2>/dev/null; then
    warn "Script ini diuji pada Ubuntu 24.04/Debian. Lanjutkan dengan hati-hati."
fi

export DEBIAN_FRONTEND=noninteractive

log "Memasang paket dasar"
apt-get update
apt-get install -y --no-install-recommends \
    ca-certificates \
    curl \
    git \
    openssh-server \
    openssl \
    sudo \
    ufw \
    unattended-upgrades

log "Membuat user $DEPLOY_USER"
if ! id "$DEPLOY_USER" >/dev/null 2>&1; then
    adduser --disabled-password --gecos "" "$DEPLOY_USER"
fi
usermod -aG sudo "$DEPLOY_USER"

log "Menyiapkan akses SSH"
install -d -m 700 -o "$DEPLOY_USER" -g "$DEPLOY_USER" "/home/$DEPLOY_USER/.ssh"
touch "/home/$DEPLOY_USER/.ssh/authorized_keys"
chown "$DEPLOY_USER:$DEPLOY_USER" "/home/$DEPLOY_USER/.ssh/authorized_keys"
chmod 600 "/home/$DEPLOY_USER/.ssh/authorized_keys"

if [ -n "$SSH_PUBLIC_KEY" ]; then
    if ! grep -qxF "$SSH_PUBLIC_KEY" "/home/$DEPLOY_USER/.ssh/authorized_keys"; then
        printf '%s\n' "$SSH_PUBLIC_KEY" >> "/home/$DEPLOY_USER/.ssh/authorized_keys"
    fi
elif [ -s /root/.ssh/authorized_keys ]; then
    # Provider biasanya sudah memasang key Anda untuk root; salin agar user
    # deploy bisa login sebelum root dinonaktifkan.
    while IFS= read -r key; do
        [ -z "$key" ] && continue
        grep -qxF "$key" "/home/$DEPLOY_USER/.ssh/authorized_keys" \
            || printf '%s\n' "$key" >> "/home/$DEPLOY_USER/.ssh/authorized_keys"
    done < /root/.ssh/authorized_keys
fi

if [ -s "/home/$DEPLOY_USER/.ssh/authorized_keys" ]; then
    log "Mengeraskan konfigurasi SSH"
    install -d -m 755 /etc/ssh/sshd_config.d
    cat > /etc/ssh/sshd_config.d/99-dashboard.conf <<'EOF'
PermitRootLogin no
PasswordAuthentication no
PubkeyAuthentication yes
EOF
    if sshd -t; then
        systemctl reload ssh 2>/dev/null || systemctl reload sshd 2>/dev/null || true
        warn "Uji login sebagai $DEPLOY_USER di sesi baru SEBELUM menutup sesi ini."
    else
        rm -f /etc/ssh/sshd_config.d/99-dashboard.conf
        warn "Konfigurasi sshd tidak valid; hardening SSH dibatalkan."
    fi
else
    warn "Belum ada SSH key untuk $DEPLOY_USER. Password login TIDAK dimatikan."
    warn "Tambahkan key, lalu jalankan ulang script ini."
fi

log "Mengaktifkan firewall"
ufw default deny incoming
ufw default allow outgoing
if [ -n "$ADMIN_IP" ]; then
    # Hapus aturan "22 dari mana saja" yang mungkin dipasang cloud-init.
    ufw delete allow 22/tcp 2>/dev/null || true
    ufw allow from "$ADMIN_IP" to any port 22 proto tcp
else
    ufw allow 22/tcp
    warn "ADMIN_IP tidak diisi: port 22 terbuka untuk semua. Batasi setelah login."
fi
ufw --force enable

log "Mengatur zona waktu dan swap"
timedatectl set-timezone "$TIMEZONE" || warn "Gagal mengatur zona waktu."

if ! swapon --show 2>/dev/null | grep -q . && [ ! -f /swapfile ]; then
    if ! fallocate -l 2G /swapfile 2>/dev/null; then
        dd if=/dev/zero of=/swapfile bs=1M count=2048 status=none
    fi
    chmod 600 /swapfile
    mkswap /swapfile >/dev/null
    swapon /swapfile
    grep -q '^/swapfile ' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

log "Mengaktifkan pembaruan keamanan otomatis"
systemctl enable --now unattended-upgrades 2>/dev/null || true

log "Memasang Docker"
if ! command -v docker >/dev/null 2>&1; then
    curl -fsSL https://get.docker.com | sh
fi
systemctl enable --now docker
if ! docker compose version >/dev/null 2>&1; then
    apt-get install -y docker-compose-v2 \
        || apt-get install -y docker-compose-plugin \
        || warn "Plugin Docker Compose tidak terpasang otomatis."
fi
usermod -aG docker "$DEPLOY_USER"

log "Mengambil kode aplikasi"
if [ ! -d "$APP_DIR/.git" ]; then
    install -d -o "$DEPLOY_USER" -g "$DEPLOY_USER" "$(dirname "$APP_DIR")"
    sudo -u "$DEPLOY_USER" -H git clone --branch "$BRANCH" "$REPO_URL" "$APP_DIR"
else
    sudo -u "$DEPLOY_USER" -H git -C "$APP_DIR" fetch origin "$BRANCH"
    sudo -u "$DEPLOY_USER" -H git -C "$APP_DIR" checkout "$BRANCH"
    sudo -u "$DEPLOY_USER" -H git -C "$APP_DIR" pull --ff-only
fi
chown -R "$DEPLOY_USER:$DEPLOY_USER" "$APP_DIR"

log "Menyiapkan .env"
APP_ROOT="$APP_DIR/employee-dashboard"
ENV_FILE="$APP_ROOT/.env"
cd "$APP_ROOT"

if [ ! -f "$ENV_FILE" ]; then
    sudo -u "$DEPLOY_USER" -H cp .env.server.example "$ENV_FILE"
fi

if ! grep -q '^APP_KEY=.\+' "$ENV_FILE"; then
    app_key="base64:$(openssl rand -base64 32)"
    if grep -q '^APP_KEY=' "$ENV_FILE"; then
        sed -i "s|^APP_KEY=.*|APP_KEY=$app_key|" "$ENV_FILE"
    else
        printf 'APP_KEY=%s\n' "$app_key" >> "$ENV_FILE"
    fi
fi

if ! grep -q '^DB_PASSWORD=.\+' "$ENV_FILE"; then
    db_password="$(openssl rand -hex 16)"
    if grep -q '^DB_PASSWORD=' "$ENV_FILE"; then
        sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=$db_password|" "$ENV_FILE"
    else
        printf 'DB_PASSWORD=%s\n' "$db_password" >> "$ENV_FILE"
    fi
fi

if [ -n "$APP_URL" ]; then
    sed -i "s|^APP_URL=.*|APP_URL=$APP_URL|" "$ENV_FILE"
fi

if [ -n "$APP_IMAGE" ]; then
    sed -i "s|^APP_IMAGE=.*|APP_IMAGE=$APP_IMAGE|" "$ENV_FILE"
fi

chown "$DEPLOY_USER:$DEPLOY_USER" "$ENV_FILE"
chmod 600 "$ENV_FILE"

if grep -q '^APP_URL=https://app.example.co.id' "$ENV_FILE"; then
    warn "APP_URL masih placeholder (https://app.example.co.id). Perbarui sebelum go-live."
fi

if [ "$AUTO_DEPLOY" = "1" ]; then
    log "Menjalankan deploy pertama"
    sudo -u "$DEPLOY_USER" -H bash -lc "cd '$APP_DIR' && ./deploy/scripts/deploy.sh"
fi

cat <<EOF

Bootstrap selesai.

Langkah berikutnya:
  1. Login sebagai $DEPLOY_USER di sesi SSH baru (uji dulu sebelum menutup sesi ini).
  2. cd $APP_DIR
  3. Isi CLOUDFLARE_TUNNEL_TOKEN, MAIL_*, dan APP_URL di employee-dashboard/.env.
  4. Deploy:
       ./deploy/scripts/deploy.sh
     atau jika memakai image GHCR:
       PULL_IMAGE=1 ./deploy/scripts/deploy.sh

Data yang dibuat otomatis:
  APP_KEY dan DB_PASSWORD sudah diisi di $ENV_FILE (chmod 600).
  Jangan commit file tersebut.
EOF
