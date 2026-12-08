# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

"Evidencia receptov" — a family recipe PWA (Slovak). Plain PHP 8.4 (no framework), MariaDB via PDO, vanilla JS with no build step, Bootstrap 5.3 + Bootstrap Icons from CDN. The only Composer dependency is `web-auth/webauthn-lib`, but `includes/functions.php` loads `vendor/autoload.php` on every page, so the app does not run without `vendor/`. Files are deployed as-is (FTP), nothing is compiled.

Code, identifiers, comments, commit messages and README are in **Slovak** — keep that convention. Users include older people, so UI text is short and simple and **controls must be large** (buttons, inputs, tap targets) — never shrink them to fit more on screen.

## Git workflow

- Commit changes to the **`test`** branch (it auto-deploys to the homelab test copy). Never commit or push to `main` — the user merges `test` into `main` themselves.
- **Never create git tags or GitHub Releases.** A Release triggers deployment to the production server (`nasadenie.yml`); the user does that themselves. The README (`README.md`) is the authoritative, very detailed developer doc; its "Pre vývojára" section lists every file and table.

## Commands

Run locally with Docker (recommended; this is also what `.claude/launch.json` starts):

```
docker compose up --build          # http://localhost:8080, login admin / recepty
docker compose logs -f app         # PHP errors
docker compose down -v             # wipe local DB and vendor/
```

On start, `docker/entrypoint.sh` imports `sql/instalacia.sql` and all migrations (they're idempotent) and creates the local admin. Project dir is mounted, edits are live — but the service worker caches CSS/JS until `CACHE_NAME` is bumped.

Without Docker: `composer install --no-dev`, create DB, import `sql/instalacia.sql`, `php -S localhost:8000`, then `install.php` (DB password must be non-empty). Errors go to `includes/debug-log.txt`; `APP_DEBUG=1` in `includes/.env` shows them on screen.

### Tests

Full suite (needs PHP 8.4.1+, running MariaDB, `vendor/`; on Windows via Git Bash/WSL):

```
TEST_DB_ROOT_USER=root TEST_DB_ROOT_PASS=heslo bash testy/spusti-testy.sh
docker compose exec app bash testy/spusti-testy.sh     # inside the running container
```

It creates throwaway `recepty_test_*` databases, copies the app to a temp dir, starts a PHP server on `TEST_PORT` (8765), and runs: PHP syntax lint, `testy/kontrola-pravidiel.sh`, fresh install (imported twice), `testy/smoke.php` (full HTTP walk-through incl. viewer role, Czech, MCP), AI assistant against the fake AI server `testy/falosna-ai.php`, then the previous release's DB *without* migrations (app must still run), then migrations twice + schema comparison with fresh install. `TEST_PONECHAT=1` keeps the test DBs.

Individual test scripts run standalone and exit 0 on success:

```
php testy/hladanie.php     # Slovak declension-aware search, shopping notify text, alcohol in flyers
php testy/vyziva.php       # nutrition values
php testy/preklad.php      # Czech dictionary, viewer-allowed actions
php testy/weby.php         # cooking-website recipes (robots.txt, JSON-LD parsing, sale ingredients)
bash testy/kontrola-pravidiel.sh   # project rules vs. last git tag
```

Some of them exercise DB parts only when `TEST_DB_HOST/PORT/USER/PASS/NAME` are set. Tests must never hit real websites (`RECEPTY_WEBY_PRIAMO=0`, `AI_ADRESA_…` point AI at the fake server).

CI: `.github/workflows/testy.yml` (push to main), `docker.yml` (Docker image works), `nasadenie.yml` (on GitHub Release: run tests, FTP-sync changed files, post-deploy checks via `testy/kontrola-po-nahrati.sh`). A `test` branch is auto-deployed to a homelab copy (`docker/homelab/`) before merging to `main`.

## Architecture

- **Single entry point for actions.** `index.php` renders the whole SPA-ish page (all modals) *and* handles every action: POST to `index.php` with `action=…`, returns JSON, requires login + CSRF token. `script.js` (~6k lines) is the client-side logic for the main page; `suroviny.js` handles ingredient picking/unit conversion.
- **Domain logic lives in `includes/`**: `functions.php` (recipes, ingredients, portions, shopping list, photos, push, Slovak search `hladanie_zhoda`), plus feature modules — `ai.php` (recipe from photo), `asistent.php` (in-app AI assistant "Varečka" with tool calling), `mcp.php` (tools for external AI via MCP), `letaky.php` (store flyers/sales), `weby.php` (recipes from cooking websites), `kucharky.php` (PDF cookbooks, bundled `kniznice/pdfparser`), `vyziva.php` (nutrition), `preklad.php` (Czech), `hlas.php` (TTS), `webpush.php` (own Web Push implementation, no library), `objednavky.php` (ordered food).
- **`mcp.php` (root)** is the exception to session auth: stateless JSON-RPC MCP endpoint authenticated by a secret key in `?kluc=` / Bearer. The tools it exposes (defined in `includes/mcp.php`) are shared with the in-app assistant.
- **AI providers** (Gemini, Groq, Claude, OpenAI, Mistral) are tried in order of `AI_PORADIE` with fallback on failure/rate limit; per-user daily limits are stored in the DB. All AI features are disabled when no key is set.
- **`cron.php`** (protected by `CRON_KEY`): daily reminders, PDF cookbook processing, nutrition backfill, flyer refresh, pre-translation.
- **Roles:** `admin`, `user`, `viewer` (read-only). Admin pages are in `admin/` with shared layout `includes/sprava.php`.
- **Czech translation** is a dictionary layered on top of Slovak: `lang/cs.js` (`presne` exact strings, `vzory` patterns with `{n}`/`{x}`/`{t}`; content between `{ }` is pure JSON, also parsed by PHP), applied client-side by `preklad.js` and server-side by `preloz()`. User data is always stored in Slovak; Czech translations of data are in table `preklady` keyed by SHA1 of the Slovak text.
- **PWA:** `sw.js` (static cache + offline recipe copy + push), `manifest.json`, `offline.html`, `instalacia.js` (install prompt).

## Rules for changes (enforced by tests unless noted)

- DB changes go into a new `sql/migracia-X.Y.sql` **and** into `sql/instalacia.sql`. Migrations must be re-runnable without duplicating data, and only add — never drop/rename a table or column in the same version (not test-enforced). The app must keep working without the migration applied (check table/column existence, e.g. `recipes_have_photos()`).
- After changing CSS, JS or `offline.html`: bump `CACHE_NAME` in `sw.js` and the `?v=` number in `index.php` / `login.php`.
- Every CDN URL in `index.php` must also be in `CDN_ASSETS` in `sw.js` (for icons also `bootstrap-icons.woff2`).
- The ingredient key (lowercase, no diacritics) is computed in three places that must agree: `surovina_key()` in `includes/functions.php`, `normKey()` in `suroviny.js`, column `kluc` in `sql/instalacia.sql`. Likewise Slovak search rules exist in both `functions.php` and `script.js`.
- New UI text (buttons, messages, notifications) must also be added to `lang/cs.js`; text with numbers/names goes in `vzory`. Mark user data with `translate="no"` when it could collide with UI text.
- A new read-only action in `index.php` must be added to `POZERATEL_AKCIE` in `includes/auth.php` (otherwise viewers are denied). A new assistant tool that writes must be added to `POZERATEL_BEZ_NASTROJOV`.
- Each release gets a line `**X.Y**` in README's "História verzií" (newest at top) and a matching commit message prefix like `3.14: …`. Code comments often tag the version that introduced a behavior (`// 3.14: …`).
- If `composer.lock` changes, `vendor/` must be uploaded manually — the FTP deploy never touches `vendor/`, `includes/.env`, `uploads/`, `sql/`, `testy/`, docker files.
