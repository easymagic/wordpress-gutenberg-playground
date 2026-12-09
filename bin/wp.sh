#!/usr/bin/env bash
# Run any WP-CLI command inside the stack.
# Example: ./bin/wp.sh plugin list
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

if ! command -v docker >/dev/null 2>&1 || ! docker compose version >/dev/null 2>&1; then
	echo "Docker Compose is not available."
	exit 1
fi

docker compose --profile cli run -T --rm wpcli "$@"
