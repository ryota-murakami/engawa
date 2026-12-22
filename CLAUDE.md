# AGENTS.md

## Project

Laravelで作る
クラシックSNS「えんがわ」
https://ryota-murakami.github.io/tech-archive/articles/2026-10-20-learn-laravel-classic-sns-engawa.html
こちらのチュートリアルを参考にしながら開発します。

Laravel 13 + Inertia.js (React) learning project. PHP backend under `app/`, routes under `routes/`, React pages under `resources/js/pages/` (Inertia resolves pages by path name, e.g. `course/hello`).

## Rules

- **Laravel / PHP ecosystem answers must include official documentation links.** This repository exists to learn Laravel. Whenever you explain or answer anything about Laravel, PHP tooling (Pint, PHPStan, Pest/PHPUnit), Inertia.js, Fortify, Passkeys, etc., cite the relevant official docs URL.
- Always match the doc version to the `laravel/framework` constraint in `composer.json` (e.g. `^13.x` -> `https://laravel.com/docs/13.x/...`). For Inertia use `https://inertiajs.com/`.

## Verification

- Before committing: `composer ci:check`, the same checks CI runs (Vite+ format and lint, tsc, Pint, PHPStan, tests; the tests need the Postgres from `docker compose up -d`). `pnpm check:fix` and `composer lint` fix formatting.
- Each commit runs `vp staged` from `.vite-hooks/pre-commit`; in a fresh clone, run `vp hooks enable` once.
- After pushing: check that commit's CI run (`gh run list -L1`, then `gh run watch <id> --exit-status`). A push to `main` also deploys to Laravel Cloud.
- Laravel Cloud state, read-only: `scripts/cloud.sh` (applications, environments, deployments; usage in its header).
- Routes: `php artisan route:list`

## Conventions

- Web routes entry point: `bootstrap/app.php` -> `withRouting(web: routes/web.php)`. Additional route files are pulled in via `require` at the end of `routes/web.php` (or via the `then:` callback in `withRouting`).
- Inertia page components: `export default function Name({ ... }: Props)`. Page `Props` interfaces mirror the keys passed by `Inertia::render(...)` in controllers.
- Layouts are chosen by page name in `resources/js/app.tsx`: `welcome` -> none, `auth/*` -> AuthLayout, `settings/*` -> AppLayout + SettingsLayout, everything else -> AppLayout.
