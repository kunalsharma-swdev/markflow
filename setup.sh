#!/usr/bin/env bash
#
# MarkBase development bootstrap.
# Brings up the full stack (PHP app + MariaDB) with Podman so every
# contributor gets the same environment with a single command.
#
# Usage:  ./setup.sh
#
set -euo pipefail

cd "$(dirname "$0")"

# --- 1. Require Podman -------------------------------------------------------
if ! command -v podman >/dev/null 2>&1; then
    echo "error: podman is not installed. See https://podman.io/getting-started/install" >&2
    exit 1
fi

# --- 2. Resolve a working compose command ------------------------------------
if podman compose version >/dev/null 2>&1; then
    COMPOSE=(podman compose)
elif command -v podman-compose >/dev/null 2>&1; then
    COMPOSE=(podman-compose)
else
    echo "error: no compose provider found." >&2
    echo "       install 'podman compose' or 'podman-compose'." >&2
    exit 1
fi

echo "==> Using compose command: ${COMPOSE[*]}"

# --- 2b. Ensure the Podman socket is up for the docker-compose provider ------
# `podman compose` delegates to docker-compose, which talks to Podman over a
# socket. On a fresh login that socket may not be running yet, so start it.
# (Starting an already-running socket is a no-op.)
if [[ "${COMPOSE[0]}" == "podman" && "${COMPOSE[1]}" == "compose" ]]; then
    echo "==> Ensuring Podman socket is running"
    systemctl --user start podman.socket >/dev/null 2>&1 || true
fi

# --- 3. Ensure a .env file exists (container-aware defaults) -----------------
if [[ ! -f .env ]]; then
    echo "==> Creating .env from .env.example"
    cp .env.example .env
    # Inside the container network the database host is the service name.
    # Normalize DB_HOST so the app can reach the db container.
    if grep -q '^DB_HOST=' .env; then
        sed -i 's/^DB_HOST=.*/DB_HOST=db/' .env
    else
        printf '\nDB_HOST=db\n' >> .env
    fi
else
    echo "==> Using existing .env"
fi

# --- 4. Build and start the stack -------------------------------------------
echo "==> Building and starting containers"
"${COMPOSE[@]}" up -d --build

# --- 5. Install PHP dependencies into the vendor volume ----------------------
echo "==> Installing Composer dependencies"
"${COMPOSE[@]}" run --rm app composer install --no-interaction --prefer-dist

# --- 6. Report status --------------------------------------------------------
APP_PORT="$(grep -E '^APP_PORT=' .env | cut -d= -f2 || true)"
APP_PORT="${APP_PORT:-8080}"

cat <<EOF

==> MarkBase is ready
    App:      http://localhost:${APP_PORT}/index.php
    Login:    http://localhost:${APP_PORT}/login.html
    Sign up:  http://localhost:${APP_PORT}/signup.html

    The database schema is loaded automatically on first start.
    Create an account via the sign-up page to begin.

    Stop:     ${COMPOSE[*]} down
    Stop+wipe:${COMPOSE[*]} down -v
EOF