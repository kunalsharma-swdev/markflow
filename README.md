# MarkBase

A simple Markdown renderer and document manager built with PHP, using a
MariaDB/MySQL backend. Write Markdown, preview the rendered HTML, and save,
list, edit, and delete documents — all from the browser.

The whole stack runs in containers, so a new contributor needs only Podman to
get an identical development environment.

---

## Prerequisites

- [Podman](https://podman.io/getting-started/install)
- A Compose provider: `podman compose` (recommended) or `podman-compose`
- `git`

You do **not** need PHP, Composer, or MySQL installed on the host — they run
inside the containers.

---

## Quick start

```bash
git clone https://github.com/MedhanshOO7/sturdy-parakeet.git
cd sturdy-parakeet
./setup.sh
```

`setup.sh` will:

1. Verify Podman and a Compose provider are available.
2. Create a `.env` from `.env.example` (with `DB_HOST=db` for the container network).
3. Build the app image and start the `app` + `db` containers.
4. Install Composer dependencies into a persistent `vendor` volume.
5. Print the URLs to open.

Then open:

| Page      | URL                                   |
| --------- | ------------------------------------- |
| App       | http://localhost:8080/index.php       |
| Log in    | http://localhost:8080/login.html      |
| Sign up   | http://localhost:8080/signup.html     |

Create an account on the **Sign up** page, then log in. The database schema
(`users`, `documents`) is created automatically the first time the DB container
starts.

### Stopping / resetting

```bash
podman compose down       # stop containers (keeps data)
podman compose down -v    # stop and delete the database + vendor volumes
```

---

## Contents

- [Prerequisites](#prerequisites)
- [Quick start](#quick-start)
- [Services](#services)
- [Configuration (`.env`)](#configuration-env)
- [Project structure](#project-structure)
- [API endpoints](#api-endpoints)
- [API flows](#api-flows)
- [CSS class reference](#css-class-reference)
- [Development workflow](#development-workflow)
- [Command guide](guide.md)
- [TODO](todo.md)

---

## Services

| Service | Image               | Role                                             | Port            |
| ------- | ------------------- | ------------------------------------------------ | --------------- |
| `app`   | built from `Containerfile` | PHP 8.3 + Apache serving the project root | `${APP_PORT:-8080}` → 80 |
| `db`    | `mariadb:11`        | Database, auto-loads `database/schema.sql`       | internal `3306` |

Code is bind-mounted into the `app` container, so edits on the host are
reflected immediately (no rebuild needed). `vendor/` lives in a named volume so
Composer dependencies persist.

---

## Configuration (`.env`)

| Variable         | Default        | Purpose                                  |
| ---------------- | -------------- | ---------------------------------------- |
| `APP_PORT`       | `8080`         | Host port the app is published on.       |
| `DB_HOST`        | `db`           | Database host (service name in Compose). |
| `DB_PORT`        | `3306`         | Database port.                           |
| `DB_NAME`        | `markbase_db`  | Database name.                           |
| `DB_USER`        | `markbase_app` | Application DB user.                     |
| `DB_PASSWORD`    | `change_me`    | Application DB user password.            |
| `DB_ROOT_PASSWORD` | `root`       | MariaDB root password.                   |

`.env` is git-ignored; change values there to customize the stack.

---

## Project structure

```
.
├── api/                 # JSON API endpoints
│   ├── login.php  logout.php  signup.php  render.php  respond.php
│   └── documents/       # save, list, get, update, delete (+ common.php helper)
├── app/                 # Domain / service classes
│   ├── Auth.php  Database.php  document.php  Renderer.php
├── scr/                 # Markdown engine (lexer, parser, HTML generator)
├── css/                 # Stylesheets (base, auth, app, markdown)
├── js/                  # Front-end scripts (app, login, signup)
├── database/schema.sql  # DB schema (auto-loaded on first start)
├── test/                # Standalone PHP test scripts
├── Containerfile        # App container image
├── compose.yaml         # Podman/Compose stack definition
└── setup.sh             # One-command dev bootstrap
```

---

## API endpoints

All endpoints return JSON and require an authenticated session (except
`signup.php` and `login.php`).

| Method | Endpoint                    | Purpose                          |
| ------ | --------------------------- | -------------------------------- |
| POST   | `api/signup.php`            | Create an account                |
| POST   | `api/login.php`             | Log in                           |
| POST   | `api/logout.php`            | Log out                          |
| POST   | `api/render.php`            | Render Markdown → HTML           |
| POST   | `api/documents/save.php`    | Create a document                |
| GET    | `api/documents/list.php`    | List the user's documents        |
| GET    | `api/documents/get.php?id=` | Fetch one document               |
| POST   | `api/documents/update.php`  | Update a document                |
| POST   | `api/documents/delete.php`  | Delete a document                |

---

## API flows

### Authentication

```mermaid
sequenceDiagram
    participant U as Browser
    participant A as api/*.php
    participant DB as MariaDB

    U->>A: POST /api/signup.php {username,email,password}
    A->>DB: INSERT INTO users (hashed password)
    DB-->>A: 201 created
    A-->>U: 201 success

    U->>A: POST /api/login.php {email,password}
    A->>DB: SELECT user WHERE email
    DB-->>A: user row
    A->>A: password_verify + session_start + regenerate id
    A-->>U: 200 success + session cookie

    U->>A: POST /api/logout.php
    A->>A: clear + destroy session
    A-->>U: 200 success
```

### Document lifecycle (authenticated)

```mermaid
sequenceDiagram
    participant U as Browser
    participant D as api/documents/*.php
    participant M as Document (app)
    participant DB as MariaDB

    Note over U,D: every call requires a valid session (else 401)

    U->>D: POST save.php {title, markdown_content, original_filename?}
    D->>M: save(userId, ...)
    M->>DB: INSERT INTO documents
    DB-->>M: new id
    M-->>D: id
    D-->>U: 201 {document:{id,...}}

    U->>D: GET list.php
    D->>M: listDocuments(userId)
    M->>DB: SELECT metadata WHERE user_id
    DB-->>M: rows
    M-->>D: rows
    D-->>U: 200 {documents:[...]}

    U->>D: GET get.php?id=ID
    D->>M: retrieveDocument(id, userId)
    M->>DB: SELECT * WHERE id AND user_id
    DB-->>M: row / none
    M-->>D: row / null
    D-->>U: 200 {document} or 404

    U->>D: POST update.php {id, title, markdown_content}
    D->>M: update(id, userId, ...)
    M->>DB: UPDATE ... WHERE id AND user_id
    DB-->>M: rowCount
    M-->>D: bool
    D-->>U: 200 or 404

    U->>D: POST delete.php {id}
    D->>M: delete(id, userId)
    M->>DB: DELETE ... WHERE id AND user_id
    DB-->>M: rowCount
    M-->>D: bool
    D-->>U: 200 or 404
```

### Markdown rendering

```mermaid
sequenceDiagram
    participant U as Browser
    participant R as api/render.php
    participant E as Renderer (app)
    participant P as scr/ (lexer→parser→HTML)

    U->>R: POST /api/render.php (JSON markdown OR multipart .md file)
    R->>R: validate method, content-type, size (≤1 MB)
    R->>E: render(markdown)
    E->>P: parse + generate HTML
    P-->>E: html
    E-->>R: html
    R-->>U: 200 {html}
    Note over U: HTML injected into sandboxed <iframe>
```

### Request guard (shared by all endpoints)

```mermaid
flowchart TD
    A[Request] --> B{session active?}
    B -- no --> C[401 Authentication required]
    B -- yes --> D{method allowed?}
    D -- no --> E[405 + Allow header]
    D -- yes --> F{content-type / JSON valid?}
    F -- no --> G[400 / 415]
    F -- yes --> H{required fields present?}
    H -- no --> I[422 invalid input]
    H -- yes --> J[call domain model]
    J --> K{success?}
    K -- no --> L[404 not found]
    K -- yes --> M[200 / 201 success]
    J -. exception .-> N[500 server error]
```

---

## CSS class reference

The stylesheets in `css/` are intentionally bare. The classes are grouped below
by the file that should hold their rules. "Used by" shows where the class
appears; "Edit in" is the stylesheet to add the rule to.

### Shared — `base.css`

Applies across every page.

| Class | Used by | What it styles |
| ----- | ------- | -------------- |
| `app-title` | all pages | Product title ("MarkBase") |
| `form-status` | login/signup | Status message line |

### App / editor — `app.css`

The main application UI in `index.php` (plus JS-generated document rows).

| Class | Used by | What it styles |
| ----- | ------- | -------------- |
| `app` | index.php | Top-level page wrapper / max width |
| `app-header` | index.php | Page header block |
| `app-description` | index.php | Subtitle under the title |
| `section-title` | index.php | Heading of each section |
| `editor-section` | index.php | Markdown editor card |
| `markdown-form` | index.php | The editor `<form>` layout |
| `input-container` | index.php | Label + field group wrapper |
| `document-title-input` | index.php | Document title text input |
| `markdown-input` | index.php | Markdown `<textarea>` |
| `markdown-file-input` | index.php | File upload input |
| `editor-actions` | index.php | Row of editor buttons |
| `render-button` | index.php | "Render Markdown" button |
| `save-button` | index.php | "Save / Update Document" button |
| `clear-button` | index.php | "Clear" button |
| `editor-status` | index.php | Status line under the editor |
| `preview-section` | index.php | Preview card |
| `preview-header` | index.php | Preview card header |
| `preview-container` | index.php | Wrapper around the preview frame |
| `preview-frame` | index.php | Sandboxed `<iframe>` preview |
| `documents-section` | index.php | Saved-documents card |
| `documents-header` | index.php | Saved-documents header row |
| `new-document-button` | index.php | "New Document" button |
| `documents-list` | index.php | `<ul>` of saved documents |
| `documents-status` | index.php | Status line under the list |
| `document-item` | js/app.js | One saved-document row (`<li>`) |
| `document-title` | js/app.js | Title text inside a row |
| `document-meta` | js/app.js | Filename + date text in a row |
| `document-open-button` | js/app.js | "Open" button in a row |
| `document-delete-button` | js/app.js | "Delete" button in a row |

> The `document-*` row classes are created dynamically in `js/app.js`.

### Auth pages — `auth.css`

The login and sign-up screens.

| Class | Used by | What it styles |
| ----- | ------- | -------------- |
| `auth-container` | login/signup | Centered auth card |
| `auth-header` | login/signup | Auth card header |
| `auth-description` | login/signup | Text under the title |
| `auth-section` | login/signup | Form section wrapper |
| `auth-form` | login/signup | The auth `<form>` layout |
| `form-group` | login/signup | Label + input group |
| `form-input` | login/signup | Text/email/password inputs |
| `auth-button` | login/signup | Submit button |
| `auth-footer` | login/signup | "Don't have an account?" footer |

### Rendered markdown — `markdown.css`

Styling for the rendered Markdown preview. `js/app.js` injects
`css/markdown.css` into the preview iframe (wrapping the output in
`<main class="markdown-body">`), so editing this file restyles the live preview.

Unlike the other pages, the generated Markdown is plain semantic HTML, so this
sheet uses **element selectors** (scoped under `.markdown-body`) rather than
classes — that way almost every part is customizable. Tweak the `:root`
variables first, then the per-element rules.

| Selector | What it styles |
| -------- | -------------- |
| `:root` | CSS variables (colors, fonts, spacing, radius) |
| `.markdown-body` | Preview container |
| `h1`–`h6` | Headings (`h1`/`h2` get underlines) |
| `p` | Paragraphs |
| `strong`, `em`, `del` | Bold, italic, strikethrough |
| `a` | Links (+ hover/focus) |
| `ul`, `ol`, `li` | Lists (incl. nesting) |
| `blockquote` | Blockquotes |
| `code` | Inline code |
| `pre`, `pre code` | Fenced code blocks |
| `code[class^="language-"]` | Per-language code hook |
| `img` | Images |
| `hr` | Horizontal rules |

> The Markdown engine (`scr/`) emits: `h1`–`h6`, `p`, `strong`, `em`, `del`,
> `a`, `img`, `ul`, `ol`, `li`, `blockquote`, `pre`, `code`, `hr`.

---

## Development workflow

- Edit files on the host — the bind mount updates the container instantly.
- Front-end changes (`css/`, `js/`, `*.html`, `index.php`) need no rebuild;
  just refresh the browser.
- After changing `composer.json`, re-run dependency install:
  `podman compose run --rm app composer install`.
- Run the standalone tests inside the app container:
  `podman compose exec app php test/test_Document.php`.