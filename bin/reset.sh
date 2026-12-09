#!/usr/bin/env bash
# Delete the database and WordPress volumes, then install a fresh site.
# Plugin, theme, and mu-plugin files on the host are kept.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

if ! command -v docker >/dev/null 2>&1 || ! docker compose version >/dev/null 2>&1; then
	echo "Docker Compose is not available."
	exit 1
fi

echo "Removing containers and named volumes (database and WordPress core)..."
docker compose --profile cli --profile tools down -v --remove-orphans
echo "Host files for the custom plugin, child theme, and mu-plugin were kept."

bash "${ROOT}/bin/setup.sh"
