# MarkBase — Command Guide

A practical cheatsheet for running, inspecting, and understanding the project.
Run commands from the project root unless noted.

---

## 1. First-time setup

```bash
git clone https://github.com/MedhanshOO7/sturdy-parakeet.git
cd sturdy-parakeet
./setup.sh                 # builds images, starts app + db, installs deps
```

Open http://localhost:8080/ (or the `APP_PORT` in `.env`).

---

## 2. Podman / stack navigation

```bash
podman ps                       # running containers
podman compose ps               # status of this stack
podman compose logs -f          # follow all logs (Ctrl-C to stop)
podman compose logs -f app      # app logs only
podman compose logs -f db       # database logs only

podman compose up -d            # start in background
podman compose down             # stop (keep data)
podman compose down -v          # stop AND wipe db + vendor volumes
podman compose restart          # restart
podman compose up -d --build    # rebuild app image and restart
```

Shell / one-off commands inside containers:

```bash
podman compose exec app bash    # shell in the app container
podman compose exec app php test/test_Document.php   # run tests
podman compose run --rm app composer install         # (re)install PHP deps
podman volume ls                # list named volumes (db_data, vendor)
```

---

## 3. Configuration

```bash
cat .env                      # ports + DB credentials (git-ignored)
cp .env.example .env          # recreate a fresh .env if needed
```

Key variables: `APP_PORT`, `DB_HOST` (`db` in containers), `DB_NAME`,
`DB_USER`, `DB_PASSWORD`.

---

## 4. Project layout (what lives where)

```bash
ls api/            # JSON endpoints (login, signup, render, documents/*)
ls app/            # domain classes: Auth, Database, document, Renderer
ls scr/            # Markdown engine: lexer, parser, HTML generator
ls css/            # stylesheets (base, auth, app, markdown)
ls js/             # front-end scripts (app, login, signup)
ls test/           # standalone PHP test scripts
ls database/       # schema.sql (auto-loaded on first DB start)
```

---

## 5. Testing the API with curl

Set a base URL first:

```bash
B=http://localhost:8080
```

Sign up + log in (keep the session cookie):

```bash
U="dev_$(date +%s)"
curl -s -H 'Content-Type: application/json' \
  -d "{\"username\":\"$U\",\"email\":\"$U@t.test\",\"password\":\"TestPassword123!\"}" \
  $B/api/signup.php

curl -s -c /tmp/cj.txt -H 'Content-Type: application/json' \
  -d "{\"email\":\"$U@t.test\",\"password\":\"TestPassword123!\"}" \
  $B/api/login.php
```

Document CRUD (uses the cookie from login):

```bash
# create
curl -s -b /tmp/cj.txt -H 'Content-Type: application/json' \
  -d '{"title":"Demo","markdown_content":"# Hi","original_filename":"d.md"}' \
  $B/api/documents/save.php

# list
curl -s -b /tmp/cj.txt $B/api/documents/list.php

# get (replace ID)
curl -s -b /tmp/cj.txt "$B/api/documents/get.php?id=1"

# update
curl -s -b /tmp/cj.txt -H 'Content-Type: application/json' \
  -d '{"id":1,"title":"Demo2","markdown_content":"# Bye"}' \
  $B/api/documents/update.php

# delete
curl -s -b /tmp/cj.txt -H 'Content-Type: application/json' \
  -d '{"id":1}' $B/api/documents/delete.php
```

Render Markdown → HTML:

```bash
curl -s -H 'Content-Type: application/json' \
  -d '{"markdown":"# Hello **world**"}' \
  $B/api/render.php
```

Unauthenticated check (should return 401):

```bash
curl -s $B/api/documents/list.php
```

---

## 6. Database

```bash
# open a DB shell inside the container
podman exec -it markbase_db mariadb -u markbase_app -p markbase_db

# then, in the MariaDB shell:
SHOW TABLES;
DESCRIBE users;
DESCRIBE documents;
SELECT COUNT(*) FROM documents;
```

Reset everything (fresh DB + deps):

```bash
podman compose down -v && ./setup.sh
```

---

## 7. Composer (PHP dependencies)

```bash
podman compose run --rm app composer install     # install from lock file
podman compose run --rm app composer update      # update deps
podman compose run --rm app composer dump-autoload --optimize
```

---

## 8. Front-end / styling

- Edit `css/*.css` or `js/*.js` on the host — the bind mount updates the
  container instantly; just refresh the browser.
- Class reference: see the "CSS class reference" section in `README.md`.
- Rendered-Markdown styling lives in `css/markdown.css` (and must also be
  injected into the preview `srcdoc` in `js/app.js`).

---

## 9. Git (this repo)

```bash
git status                 # working tree state
git log --oneline -10      # recent history
git add <files> && git commit -m "message"
git push origin main
```

---

## 10. Troubleshooting

| Symptom | Fix |
| ------- | --- |
| `bind: address already in use` | change `APP_PORT` in `.env` (e.g. `8088`) |
| `Cannot connect to the Docker daemon` | `systemctl --user start podman.socket` (or re-run `./setup.sh`) |
| App shows DB connection error | `podman compose ps` — wait for `db` to be healthy |
| Deps missing / class not found | `podman compose run --rm app composer install` |
| Stale data after schema change | `podman compose down -v && ./setup.sh` |