#!/usr/bin/env bash
#
# Deploy บน server HestiaCP — รันด้วย user เจ้าของเว็บ (ห้ามใช้ root)
#
#   cd /home/<user>/web/<domain>/public_html && bash deploy.sh
#
# เปลี่ยนค่าเริ่มต้นได้ด้วย environment variable เช่น
#
#   PHP_BIN=/usr/bin/php8.4 DEPLOY_BRANCH=main bash deploy.sh
#
# ถ้าขั้นตอนใดพังหลังเปิด maintenance mode แล้ว เว็บจะค้าง maintenance ไว้
# แก้ปัญหาแล้วรัน deploy.sh ซ้ำได้เลย

set -Eeuo pipefail

PHP_BIN="${PHP_BIN:-/usr/bin/php8.3}"
COMPOSER_BIN="${COMPOSER_BIN:-$(command -v composer || echo "$HOME/.composer/composer")}"
DEPLOY_BRANCH="${DEPLOY_BRANCH:-main}"

# ไฟล์ที่ `filament:upgrade` สร้างใหม่ทุกครั้งตอน composer install แต่ถูก track อยู่ใน git
PUBLISHED_ASSETS=(public/css public/js public/fonts)

step() {
    printf '\n==> %s\n' "$1"
}

fail() {
    printf '\nERROR: %s\n' "$1" >&2
    exit 1
}

artisan() {
    "$PHP_BIN" artisan "$@" --no-interaction
}

check_requirements() {
    step "ตรวจความพร้อมของ server"

    [ "$(id -u)" -ne 0 ] || fail "ห้ามรันด้วย root ให้รันด้วย user เจ้าของเว็บ"

    command -v "$PHP_BIN" >/dev/null || fail "ไม่พบ PHP ที่ $PHP_BIN (กำหนดด้วย PHP_BIN=...)"
    "$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.3.0", "<") ? 1 : 0);' || fail "ต้องใช้ PHP 8.3 ขึ้นไป"

    local modules extension
    modules="$("$PHP_BIN" -m)"

    for extension in oci8 intl gd zip mbstring; do
        grep -qix "$extension" <<<"$modules" || fail "$PHP_BIN ยังไม่มี extension: $extension"
    done

    [ -f "$COMPOSER_BIN" ] || fail "ไม่พบ composer (กำหนดด้วย COMPOSER_BIN=...)"
    command -v npm >/dev/null || fail "ไม่พบ npm (ต้องใช้ Node 20.19+ หรือ 22.12+)"

    [ -f .env ] || fail "ไม่พบไฟล์ .env"
    grep -q '^APP_KEY=.' .env || fail "ยังไม่มี APP_KEY ใน .env (รัน: $PHP_BIN artisan key:generate)"
    ! grep -Eqi '^APP_DEBUG="?true' .env || fail "APP_DEBUG ใน .env ต้องเป็น false"
}

update_code() {
    local current_branch
    current_branch="$(git rev-parse --abbrev-ref HEAD)"
    [ "$current_branch" = "$DEPLOY_BRANCH" ] || fail "server อยู่ branch $current_branch ไม่ใช่ $DEPLOY_BRANCH"

    local path
    for path in "${PUBLISHED_ASSETS[@]}"; do
        [ -z "$(git ls-files -- "$path")" ] || git checkout --quiet -- "$path"
    done
    [ -z "$(git status --porcelain --untracked-files=no)" ] || fail "มีไฟล์ที่ถูกแก้บน server (ดูด้วย git status)"

    # fetch ก่อนปิดเว็บ ถ้าเครือข่ายหรือสิทธิ์ git มีปัญหา เว็บจะยังใช้งานได้
    step "ดึงโค้ดจาก origin/$DEPLOY_BRANCH"
    git fetch --quiet origin "$DEPLOY_BRANCH"
    git merge-base --is-ancestor HEAD FETCH_HEAD || fail "server มี commit ที่ไม่อยู่บน origin/$DEPLOY_BRANCH"

    # ครั้งแรกยังไม่มี vendor จึงยังเรียก artisan ไม่ได้
    if [ -f vendor/autoload.php ]; then
        step "เปิด maintenance mode"
        artisan down --retry=60
        trap 'printf "\nDeploy ไม่สำเร็จ เว็บยังอยู่ใน maintenance mode\nแก้ปัญหาแล้วรัน deploy.sh ซ้ำ (หรือเปิดเว็บเอง: %s artisan up)\n" "$PHP_BIN" >&2' ERR
        artisan optimize:clear
    fi

    git merge --quiet --ff-only FETCH_HEAD
}

build() {
    step "ติดตั้ง PHP dependencies"
    "$PHP_BIN" "$COMPOSER_BIN" install --no-dev --prefer-dist --optimize-autoloader --no-interaction

    step "build หน้าเว็บ"
    npm ci --include=dev --ignore-scripts --no-audit --no-fund
    npm run build
}

release() {
    step "อัปเดตฐานข้อมูล"
    artisan migrate --force

    step "สร้าง cache"
    [ -L public/storage ] || artisan storage:link
    artisan optimize

    step "ปิด maintenance mode"
    artisan up
}

# ห่อไว้ใน main เพื่อให้ bash อ่านทั้งไฟล์ก่อนรัน เพราะ git merge อาจแก้ไฟล์นี้เอง
main() {
    cd "$(dirname "${BASH_SOURCE[0]}")"

    check_requirements
    update_code
    build
    release

    step "Deploy สำเร็จ: $(git log -1 --format='%h %s')"
}

main "$@"; exit
