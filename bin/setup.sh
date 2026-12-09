#!/usr/bin/env bash
# Start the stack, install WordPress, and activate the practice plugins.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

if ! command -v docker >/dev/null 2>&1; then
	echo "Docker is not installed. Install Docker Desktop for Mac, then run make setup again."
	exit 1
fi

if ! docker info >/dev/null 2>&1; then
	echo "Docker is installed, but the daemon is not running. Open Docker Desktop and wait until it is ready."
	exit 1
fi

if ! docker compose version >/dev/null 2>&1; then
	echo "Docker Compose v2 is missing. Docker Desktop includes it as 'docker compose'."
	exit 1
fi

if ! command -v curl >/dev/null 2>&1; then
	echo "curl is required. It is included with macOS."
	exit 1
fi

if [[ ! -f .env ]]; then
	cp .env.example .env
	echo "Created .env from .env.example."
	echo "The example passwords are fine for this local site."
fi

set -a
# shellcheck disable=SC1091
source .env
set +a

WP_PORT="${WP_PORT:-8080}"
WP_URL="${WP_URL:-http://localhost:${WP_PORT}}"
ADMINER_PORT="${ADMINER_PORT:-8081}"

case "${WP_URL}" in
	*":${WP_PORT}"*) ;;
	*)
		echo "Warning: WP_URL (${WP_URL}) does not use WP_PORT (${WP_PORT})."
		echo "The site is published on port ${WP_PORT}. WordPress will store WP_URL as its home URL."
		;;
esac

echo "Starting containers. The first run downloads images and can take a few minutes."
docker compose up -d --wait

echo "Waiting until WordPress answers on port ${WP_PORT}..."
site_up=0
for _ in $(seq 1 40); do
	if curl -fsS -o /dev/null "http://127.0.0.1:${WP_PORT}/"; then
		site_up=1
		break
	fi
	sleep 3
done

if [[ "${site_up}" != "1" ]]; then
	echo "WordPress did not answer on http://127.0.0.1:${WP_PORT}/."
	echo "If that port is busy, change WP_PORT and WP_URL in .env."
	echo "Then run: make teardown && make setup"
	docker compose logs --tail=60 wordpress db || true
	exit 1
fi

wp_cli() {
	docker compose --profile cli run -T --rm wpcli "$@"
}

echo "Waiting until WP-CLI can reach the database..."
docker compose --profile cli run -T --rm wpcli bash -c 'for i in $(seq 1 30); do wp db query "SELECT 1" >/dev/null && exit 0; sleep 3; done; echo "Database was not ready." >&2; exit 1'

if wp_cli core is-installed >/dev/null 2>&1; then
	echo "WordPress is already installed. Skipping core install."
else
	echo "Installing WordPress..."
	wp_cli core install \
		--url="${WP_URL}" \
		--title="${WP_TITLE}" \
		--admin_user="${WP_ADMIN_USER}" \
		--admin_password="${WP_ADMIN_PASSWORD}" \
		--admin_email="${WP_ADMIN_EMAIL}" \
		--skip-email
fi

echo "Setting permalinks to /%postname%/ ..."
wp_cli rewrite structure '/%postname%/' --hard

echo "Installing Elementor, WooCommerce, and Advanced Custom Fields..."
wp_cli plugin install elementor woocommerce advanced-custom-fields --activate

echo "Activating Playground Blocks..."
wp_cli plugin activate playground-blocks

echo "Configuring the practice site..."
wp_cli eval-file /var/www/html/playground-configure-site.php

echo "Flushing rewrite rules..."
wp_cli rewrite flush --hard

cat <<EOF

Playground is ready.

  Site:      ${WP_URL}
  Admin:     ${WP_URL}/wp-admin
  User:      ${WP_ADMIN_USER}
  Password:  ${WP_ADMIN_PASSWORD}

  Block page:     ${WP_URL}/block-practice/
  Elementor page: ${WP_URL}/elementor-practice/
  Shop:           ${WP_URL}/shop/
  Sample product: ${WP_URL}/product/practice-hoodie/

Optional database UI:
  make adminer
  Open http://localhost:${ADMINER_PORT}
  Server: db    User: ${MYSQL_USER}    Database: ${MYSQL_DATABASE}
  Password is MYSQL_PASSWORD in .env

After you edit a block, rebuild it:
  cd wp-content/plugins/playground-blocks
  npm install
  npm run start

EOF
