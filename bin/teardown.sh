#!/usr/bin/env bash
# Stop and remove containers. Keep the database and WordPress files.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

if ! command -v docker >/dev/null 2>&1 || ! docker compose version >/dev/null 2>&1; then
	echo "Docker Compose is not available."
	exit 1
fi

docker compose --profile cli --profile tools down --remove-orphans
echo "Containers removed. The database volume and WordPress volume are still there."
echo "Run make start or make setup to bring the site back."
