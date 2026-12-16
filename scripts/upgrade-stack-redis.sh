#!/usr/bin/env bash
# Pull a new redis image (when the tag in docker-compose.prod.yml changed) and recreate
# only the Redis service. AOF/RDB under $STACK_DIR/redis-data are kept on the bind mount.
#
# Run ON THE HOST (not inside PHP). Requires stack.sh and a readable stack .env.
#
#   STACK_DIR=/var/lib/docker/compose/paginiumcms ./scripts/upgrade-stack-redis.sh
#   STACK_DIR=/var/lib/docker/compose/paginiumcms ./scripts/upgrade-stack-redis.sh --sync-compose
#
# --sync-compose  Copy $APP_ROOT/docs/deploy/docker-compose.prod.yml into STACK_DIR first.
# --no-pull       Skip docker compose pull (recreate with the image already on the host).
# --skip-php-test Skip the PHP ext-redis connectivity probe at the end.
set -euo pipefail

STACK_DIR="${STACK_DIR:-}"
SYNC_COMPOSE=0
DO_PULL=1
SKIP_PHP_TEST=0

usage() {
  sed -n '2,12p' "$0" | sed 's/^# \{0,1\}//'
  echo ""
  echo "Options:"
  echo "  --sync-compose   Refresh stack docker-compose.prod.yml from APP_ROOT"
  echo "  --no-pull        Recreate without pulling a new image"
  echo "  --skip-php-test  Skip PHP Redis connect probe"
  echo "  -h, --help       Show this help"
}

while [[ $# -gt 0 ]]; do
  case "$1" in
    --sync-compose) SYNC_COMPOSE=1 ;;
    --no-pull) DO_PULL=0 ;;
    --skip-php-test) SKIP_PHP_TEST=1 ;;
    -h|--help) usage; exit 0 ;;
    *)
      echo "Unknown option: $1" >&2
      usage >&2
      exit 1
      ;;
  esac
  shift
done

if [[ -z "$STACK_DIR" ]]; then
  echo "Set STACK_DIR, e.g. STACK_DIR=/var/lib/docker/compose/paginiumcms" >&2
  exit 1
fi

STACK_SCRIPT="$STACK_DIR/stack.sh"
ENV_FILE="$STACK_DIR/.env"

if [[ ! -x "$STACK_SCRIPT" ]]; then
  echo "Missing executable $STACK_SCRIPT" >&2
  exit 1
fi

if [[ ! -r "$ENV_FILE" ]]; then
  echo "Missing or unreadable $ENV_FILE" >&2
  exit 1
fi

# shellcheck disable=SC1090
set -a && source "$ENV_FILE" && set +a
: "${APP_ROOT:?APP_ROOT missing in stack .env}"

PROD_OVERRIDE="$STACK_DIR/docker-compose.prod.yml"
PROD_SRC="$APP_ROOT/docs/deploy/docker-compose.prod.yml"

if [[ "$SYNC_COMPOSE" -eq 1 ]]; then
  if [[ ! -f "$PROD_SRC" ]]; then
    echo "Missing $PROD_SRC — is APP_ROOT correct?" >&2
    exit 1
  fi
  echo "→ copy compose override: $PROD_SRC → $PROD_OVERRIDE"
  if install -m 640 "$PROD_SRC" "$PROD_OVERRIDE" 2>/dev/null; then
    :
  elif command -v sudo >/dev/null 2>&1 && sudo -n true 2>/dev/null; then
    sudo install -m 640 -o root -g www-data "$PROD_SRC" "$PROD_OVERRIDE" 2>/dev/null \
      || sudo install -m 640 "$PROD_SRC" "$PROD_OVERRIDE"
  elif command -v sudo >/dev/null 2>&1; then
    echo "→ $PROD_OVERRIDE is not writable — sudo will ask for your password" >&2
    sudo install -m 640 -o root -g www-data "$PROD_SRC" "$PROD_OVERRIDE" 2>/dev/null \
      || sudo install -m 640 "$PROD_SRC" "$PROD_OVERRIDE"
  else
    echo "Cannot write $PROD_OVERRIDE (permission denied). Run:" >&2
    echo "  sudo install -m 640 $PROD_SRC $PROD_OVERRIDE" >&2
    exit 1
  fi
fi

if [[ ! -f "$PROD_OVERRIDE" ]]; then
  echo "Missing $PROD_OVERRIDE — run with --sync-compose or copy from docs/deploy/" >&2
  exit 1
fi

mkdir -p "$STACK_DIR/redis-data"
chmod 750 "$STACK_DIR/redis-data" 2>/dev/null || true

echo "→ validate merged compose (redis must start in prod — no profile, no host :6379)"
if ! "$STACK_SCRIPT" config --quiet 2>/dev/null; then
  echo "compose config failed — fix override under $STACK_DIR" >&2
  exit 1
fi

CONFIG_OUT="$("$STACK_SCRIPT" config 2>/dev/null)" || {
  echo "compose config failed" >&2
  exit 1
}

if echo "$CONFIG_OUT" | grep -A20 '^  redis:' | grep -q 'profiles:'; then
  echo "ERROR: redis service still has profiles — prod override needs profiles: !reset []" >&2
  exit 1
fi

if echo "$CONFIG_OUT" | grep -A30 '^  redis:' | grep -E 'published: "6379"|0\.0\.0\.0:6379|127\.0\.0\.1:6379' >/dev/null; then
  echo "ERROR: redis publishes host port 6379 — prod override needs ports: !reset []" >&2
  exit 1
fi

IMAGE_LINE="$(printf '%s\n' "$CONFIG_OUT" | awk '
  /^  redis:/ { in_redis=1; next }
  in_redis && /^  [a-z]/ { exit }
  in_redis && /image:/ { print; exit }
')"
echo "→ target image: ${IMAGE_LINE:-unknown}"

if [[ "$DO_PULL" -eq 1 ]]; then
  echo "→ docker compose pull redis"
  "$STACK_SCRIPT" pull redis
else
  echo "→ skip pull (--no-pull)"
fi

echo "→ recreate redis container"
"$STACK_SCRIPT" up -d --force-recreate redis

echo "→ wait for redis health (up to 60s)"
deadline=$((SECONDS + 60))
while [[ $SECONDS -lt $deadline ]]; do
  cid="$("$STACK_SCRIPT" ps -q redis 2>/dev/null || true)"
  if [[ -z "$cid" ]]; then
    sleep 2
    continue
  fi
  status="$(docker inspect -f '{{.State.Health.Status}}' "$cid" 2>/dev/null || echo none)"
  if [[ "$status" == "healthy" ]]; then
    break
  fi
  if [[ "$status" == "unhealthy" ]]; then
    echo "ERROR: redis container unhealthy" >&2
    "$STACK_SCRIPT" logs --tail=30 redis >&2 || true
    exit 1
  fi
  sleep 2
done

if [[ "${status:-}" != "healthy" ]]; then
  echo "WARN: health status is '${status:-unknown}' — continuing with ping probe"
fi

REDIS_PASSWORD="${REDIS_PASSWORD:-}"
if [[ -n "$REDIS_PASSWORD" ]]; then
  PING_CMD=(redis-cli -a "$REDIS_PASSWORD" --no-auth-warning ping)
else
  PING_CMD=(redis-cli ping)
fi

echo "→ redis-cli ping inside redis container"
if ! "$STACK_SCRIPT" exec -T redis "${PING_CMD[@]}" | grep -q PONG; then
  echo "ERROR: redis PING failed" >&2
  exit 1
fi

if [[ "$SKIP_PHP_TEST" -eq 0 ]]; then
  echo "→ PHP ext-redis connect (hostname redis on compose network)"
  if ! "$STACK_SCRIPT" exec -T php php -r '
    if (!extension_loaded("redis")) { fwrite(STDERR, "ext-redis missing\n"); exit(2); }
    $r = new Redis();
    $host = getenv("REDIS_HOST") ?: "redis";
    $port = (int) (getenv("REDIS_PORT") ?: 6379);
    $pass = getenv("REDIS_PASSWORD") ?: "";
  $ok = @$r->connect($host, $port, 1.5);
    if (!$ok) { fwrite(STDERR, "connect failed\n"); exit(1); }
    if ($pass !== "") { $r->auth($pass); }
    echo $r->ping() ? "OK\n" : "FAIL\n";
  '; then
    echo "WARN: PHP probe failed — run: $STACK_SCRIPT build php && $STACK_SCRIPT up -d --force-recreate php" >&2
    exit 1
  fi
fi

echo "→ done. Admin → Settings → Hybrid Engine → cache probe (redisCache: available)."