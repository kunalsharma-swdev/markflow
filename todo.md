# TODO

A running checklist for MarkBase. Keep this in sync as work lands.

## Legend

- [ ] not started
- [~] in progress
- [x] done

## Done

- [x] Containerized dev stack (Podman + Compose)
- [x] One-command `setup.sh` bootstrap (auto-starts the Podman socket)
- [x] DB schema auto-loaded on first start (`database/schema.sql`)
- [x] Document CRUD API endpoints (save / list / get / update / delete)
- [x] Front-end wired to the API (editor, preview, saved-documents UI)
- [x] CSS support across the project (`css/` linked to every page)
- [x] Inline scripts extracted into `js/`
- [x] README with quick start, contents index, API flows (Mermaid), and CSS class reference
- [x] `todo.md` and developer Podman guide
- [x] `guide.md` command cheatsheet (setup, Podman, curl, DB, troubleshooting)

## Setup & tooling

- [ ] Seed script for a demo user + sample documents
- [ ] Makefile / task runner shortcuts (up, down, test, rebuild, logs)
- [ ] `setup.sh` flag to reset the database (`--fresh`)
- [ ] Detect a busy `APP_PORT` and pick the next free one automatically
- [ ] Print container health / status at the end of `setup.sh`
- [ ] Support `podman-compose` fallback when `podman compose` is unavailable

## Frontend

- [ ] Fill in the bare `css/` stylesheets (per the class reference)
- [ ] Split any remaining inline styles/markup
- [ ] Loading / empty / error states for the documents list
- [ ] Confirm dialog before deleting a document
- [ ] Toast / inline notifications instead of plain status text
- [ ] Auto-save or "unsaved changes" warning when switching documents
- [ ] Sort / filter / search within the saved-documents list
- [ ] Responsive layout pass (mobile + tablet breakpoints)
- [ ] Dark mode toggle (CSS variables already in `base.css`)
- [ ] Keyboard accessibility pass (focus states, labels, ARIA)
- [ ] Tab order and focus trap in the editor and dialogs
- [ ] Better empty state when there are no saved documents

## Docs

- [ ] Add screenshots / GIF of the main flow
- [ ] API request/response examples per endpoint
- [ ] Contribution guide (branching, commits, review)
- [ ] Troubleshooting / FAQ section (ports, socket, volumes)
- [ ] Architecture overview diagram (browser → API → model → DB)

## Podman guide (quick reference)

Common commands for navigating the stack. Run them from the project root.

### Start / stop

```bash
./setup.sh                 # build + start everything (first run)
podman compose up -d       # start in the background
podman compose down        # stop (keeps the database + vendor volumes)
podman compose down -v     # stop and WIPE data + vendor volumes
podman compose restart     # restart containers
```

### Inspect

```bash
podman ps                  # list running containers
podman compose ps          # status of this stack's services
podman compose logs -f     # follow all logs (Ctrl-C to exit)
podman compose logs -f app # follow just the app logs
podman compose logs -f db  # follow just the database logs
```

### Open a shell / run commands

```bash
podman compose exec app bash      # shell inside the app container
podman compose exec app php test/test_Document.php   # run the test suite
podman compose run --rm app composer install         # reinstall PHP deps
podman exec -it markbase_db mariadb -u markbase_app -p markbase_db  # DB shell
```

### Rebuild after dependency changes

```bash
podman compose up -d --build        # rebuild the app image and restart
podman compose build --no-cache app # force a clean rebuild of the app image
```

### Where things live

- App (browser): http://localhost:8080/  (or the `APP_PORT` in `.env`)
- Code is bind-mounted: edit on the host, just refresh the browser.
- `vendor/` and the database live in named volumes (`podman volume ls`).

## Notes

- The container DB is separate from any host MySQL; schema lives in
  `database/schema.sql` and is loaded only on the first start of the DB volume.
- `vendor/` is git-ignored and stored in a named volume inside the container.
- `.env` is git-ignored; change `APP_PORT` / DB credentials there.
- The Podman socket must be running for `podman compose`; `setup.sh` starts it
  automatically, or run `systemctl --user start podman.socket`.