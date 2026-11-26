#!/usr/bin/env bash
# สร้างคู่มือใหม่ทั้งเล่ม (รันด้วย Git Bash บน Windows ที่ติดตั้ง Chrome, ffmpeg และ Microsoft Word)
# คำเตือน: ล้างและสร้างฐานข้อมูล sru_asset_tracking_manual ใหม่ — ไม่แตะฐานข้อมูลที่ระบุใน .env
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$HERE/../.." && pwd)"
MYSQL="${MYSQL_CLI:-/d/laragon/bin/mysql/mysql-8.4.13-winx64/bin/mysql}"

export DB_DATABASE=sru_asset_tracking_manual
cd "$ROOT"
"$MYSQL" -uroot -h127.0.0.1 -e "create database if not exists $DB_DATABASE character set utf8mb4 collate utf8mb4_unicode_ci"
php artisan config:show database.connections.mysql.database | grep -Eq " $DB_DATABASE[[:space:]]*$" || { echo "ยกเลิก: Laravel ไม่ได้ชี้ฐานข้อมูลจำลอง (มี config cache หรือไม่)"; exit 1; }
php artisan migrate:fresh --seed --force --no-interaction
php "$HERE/demo-data.php"
# ให้เลข id ของคำขอสองประเภทไม่ซ้ำกัน (เลี่ยงข้อบกพร่องของหน้าคิวอนุมัติขณะจับภาพ)
"$MYSQL" -uroot -h127.0.0.1 "$DB_DATABASE" -e "update disposal_requests set id=101"

# เซิร์ฟเวอร์ชั่วคราวสำหรับจับภาพเท่านั้น
(cd public && APP_URL=http://localhost:8123 APP_DEBUG=false exec php -S localhost:8123 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php >/dev/null 2>&1) &
SERVER=$!
trap 'kill $SERVER 2>/dev/null || true' EXIT
curl -s --retry 20 --retry-connrefused --retry-delay 1 -o /dev/null http://localhost:8123/login

cd "$HERE"
[ -d node_modules ] || npm install --no-audit --no-fund
node capture.mjs setup.mjs scenes s1 s2 s3 s4 s5 s6
node sticker.mjs
node diagram.mjs
bash optimize.sh ../../docs/manuals/images
node build-docx.mjs content.mjs ../../docs/manuals/images ../../docs/manuals/SRU-CAMS-user-manual.docx
powershell -NoProfile -ExecutionPolicy Bypass -File word.ps1 \
  -Docx "$(cygpath -w "$ROOT/docs/manuals/SRU-CAMS-user-manual.docx")" \
  -Pdf "$(cygpath -w "$ROOT/docs/manuals/SRU-CAMS-user-manual.pdf")"
