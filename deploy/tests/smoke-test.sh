#!/usr/bin/env bash
# The release test of the installation package (PLAN.md §16, deployment checks; §17.2, M10).
#
#   deploy/tests/smoke-test.sh <image> <version> [<previous version>]
#
# It installs the package from the image unattended, in a throwaway folder and Docker project,
# and checks a working installation over HTTP:
#   - the address opens the admin panel, and its login page loads
#   - a tablet pairs with a code from a room, loads the menu, and gets 304 Not Modified for its
#     ETag even when the menu is compressed
#   - the menu's photo links start with the server's address, and the photos load
#   - a tablet places an order
#   - a backup is taken, and restoring it brings back the data from that time
# With a previous version, it installs that one first, updates to <version> and checks again,
# then rolls back and checks that the previous version and its data are back.
#
# The release workflow (.github/workflows/release.yml) runs it on amd64 before publishing. It needs
# Docker, curl and jq, and leaves nothing behind.

# The PHP code given to tinker is single-quoted on purpose, so the shell leaves its $ alone.
# shellcheck disable=SC2016
set -euo pipefail

image=${1:?Give the image, such as ghcr.io/ibrahimmohamed2001/food_menu}
version=${2:?Give the version to test, such as 1.0.0}
previous_version=${3:-}

port=${SMOKE_TEST_PORT:-18080}
base_url="http://127.0.0.1:$port"
work_directory=$(mktemp -d)
export COMPOSE_PROJECT_NAME="food-menu-smoke-$$"

cleanup() {
    (cd "$work_directory" && docker compose down --volumes --remove-orphans > /dev/null 2>&1) || true
    rm -rf "$work_directory"
}
trap cleanup EXIT

fail() {
    printf 'FAILED: %s\n' "$*" >&2
    (cd "$work_directory" && docker compose logs --tail=60 app) >&2 || true
    exit 1
}

check() {
    printf '  ok: %s\n' "$*"
}

in_app() {
    (cd "$work_directory" && docker compose exec -T app "$@")
}

tinker() {
    in_app php artisan tinker --execute "$1"
}

food_menu() {
    (cd "$work_directory" && ./food-menu "$@")
}

install() {
    local installed_version=$1
    docker run --rm --entrypoint tar "$image:$installed_version" -C /app/deploy/package -c . | tar -x -C "$work_directory"

    printf 'Installing %s:%s\n' "$image" "$installed_version"
    FOOD_MENU_HOTEL_NAME="Smoke Test Hotel" \
        FOOD_MENU_CURRENCY=EGP \
        FOOD_MENU_TIMEZONE=Africa/Cairo \
        FOOD_MENU_ADDRESS=127.0.0.1 \
        FOOD_MENU_HTTP_PORT="$port" \
        FOOD_MENU_SKIP_ADMIN=1 \
        food_menu install < /dev/null
}

# A room with a pairing code, and a menu large enough to be compressed.
seed() {
    tinker '
        $admin = App\Models\User::create(["name" => "Smoke Test", "email" => "smoke@example.com", "password" => "smoke-test-password", "role" => App\Enums\StaffRole::Admin]);
        $room = Modules\Rooms\Models\Room::create(["room_number" => "101", "floor" => 1, "is_active" => true]);
        $category = Modules\Menu\Models\MenuCategory::create(["name" => "Soups", "sort_order" => 1, "is_active" => true]);
        Illuminate\Support\Facades\Storage::disk("public")->put("menu-items/smoke-test.webp", "photo");
        foreach (range(1, 6) as $number) {
            $item = Modules\Menu\Models\MenuItem::create(["name" => "Soup $number", "description" => str_repeat("A warm bowl of soup. ", 5), "price" => 4500, "is_available" => true, "image" => "menu-items/smoke-test.webp"]);
            $item->categories()->attach($category, ["sort_order" => $number]);
        }
        $generator = app(Modules\Rooms\Actions\GeneratePairingCode::class);
        $generator->execute($room, $admin->id);
        file_put_contents("/tmp/pairing-code", $generator->plainCode());
    ' > /dev/null
    in_app cat /tmp/pairing-code | tr -d '[:space:]'
}

check_installation() {
    local code=$1 token headers etag image_url status order_status

    status=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' "$base_url/")
    [ "$status" = "302 $base_url/admin" ] || fail "/ answered '$status', not a redirect to /admin"
    check "the address opens the admin panel"

    status=$(curl -s -o /dev/null -w '%{http_code}' "$base_url/admin/login")
    [ "$status" = 200 ] || fail "the login page answered $status"
    check "the login page loads"

    token=$(curl -sf -X POST "$base_url/api/v1/devices/pair" \
        -H 'Accept: application/json' -H 'Content-Type: application/json' \
        -d "{\"code\": \"$code\", \"device_name\": \"Smoke test tablet\"}" | jq -r '.data.token')
    [ -n "$token" ] && [ "$token" != null ] || fail "pairing returned no token"
    check "a tablet pairs with the room's code"

    headers=$(curl -sf -D - -o "$work_directory/menu.json" "$base_url/api/v1/menu" \
        -H 'Accept: application/json' -H 'Accept-Encoding: gzip' -H "Authorization: Bearer $token" --compressed)
    etag=$(printf '%s' "$headers" | tr -d '\r' | sed -n 's/^[Ee][Tt]ag: //p')
    [ -n "$etag" ] || fail "the menu has no ETag"
    grep -qi '^content-encoding: gzip' <<< "$headers" || fail "the menu was not compressed, so the ETag check would prove nothing"
    check "the menu loads, compressed, with an ETag"

    status=$(curl -s -o /dev/null -w '%{http_code}' "$base_url/api/v1/menu" \
        -H 'Accept: application/json' -H 'Accept-Encoding: gzip' -H "Authorization: Bearer $token" -H "If-None-Match: $etag")
    [ "$status" = 304 ] || fail "sending the ETag back got $status, not 304"
    check "the menu answers 304 Not Modified to its ETag"

    image_url=$(jq -r '[.. | objects | .image_url? // empty][0]' "$work_directory/menu.json")
    [[ "$image_url" == "$base_url/storage/"* ]] || fail "the photo link is '$image_url'"
    status=$(curl -s -o /dev/null -w '%{http_code}' "$image_url")
    [ "$status" = 200 ] || fail "the photo answered $status"
    check "photo links start with the server's address, and the photos load"

    order_status=$(curl -s -o /dev/null -w '%{http_code}' -X POST "$base_url/api/v1/orders" \
        -H 'Accept: application/json' -H 'Content-Type: application/json' -H "Authorization: Bearer $token" \
        -d "{\"items\": [{\"menu_item_id\": $(jq '[.. | objects | select(has("price")) | .id][0]' "$work_directory/menu.json"), \"quantity\": 2}]}")
    [ "$order_status" = 201 ] || fail "placing an order answered $order_status"
    check "a tablet places an order"
}

order_count() {
    tinker 'echo Modules\Ordering\Models\Order::count();' | tr -d '[:space:]'
}

check_backup_and_restore() {
    local output backup_id orders_at_backup

    output=$(food_menu backup)
    backup_id=$(printf '%s' "$output" | sed -n 's/.*Backup \[\([^]]*\)\] created.*/\1/p')
    [ -n "$backup_id" ] || fail "the backup failed: $output"
    orders_at_backup=$(order_count)
    check "a backup is taken ($backup_id)"

    tinker 'Modules\Ordering\Models\Order::query()->delete();' > /dev/null
    [ "$(order_count)" = 0 ] || fail "the orders were not deleted before the restore"

    food_menu restore "$backup_id" --yes > /dev/null
    [ "$(order_count)" = "$orders_at_backup" ] || fail "the restore did not bring back the orders"
    status=$(curl -s -o /dev/null -w '%{http_code}' "$base_url/storage/menu-items/smoke-test.webp")
    [ "$status" = 200 ] || fail "the photo answered $status after the restore"
    check "restoring the backup brings back the orders and the photos"

    output=$(food_menu backup)
    grep -q 'created' <<< "$output" || fail "a backup right after the restore failed: $output"
    check "a backup can be taken right after a restore"
}

running_version() {
    sed -n 's/^FOOD_MENU_VERSION=//p' "$work_directory/.env"
}

if [ -n "$previous_version" ]; then
    install "$previous_version"
    code=$(seed)
    check_installation "$code"

    printf 'Updating to %s\n' "$version"
    food_menu update "$version" --yes
    [ "$(running_version)" = "$version" ] || fail "the update did not move to $version"
    orders_before=$(order_count)
    check "the update keeps the orders ($orders_before)"
    code=$(tinker '$g = app(Modules\Rooms\Actions\GeneratePairingCode::class); $g->execute(Modules\Rooms\Models\Room::first(), App\Models\User::first()->id); echo $g->plainCode();' | tr -d '[:space:]')
    check_installation "$code"
    check_backup_and_restore

    printf 'Rolling back to %s\n' "$previous_version"
    food_menu rollback --yes
    [ "$(running_version)" = "$previous_version" ] || fail "the rollback did not return to $previous_version"
    [ "$(order_count)" = "$orders_before" ] || fail "the rollback did not restore the data from before the update"
    check "the rollback returns to $previous_version with the data from before the update"
else
    install "$version"
    code=$(seed)
    check_installation "$code"
    check_backup_and_restore
fi

printf 'All checks passed for %s:%s\n' "$image" "$version"
