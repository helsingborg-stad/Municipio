# Standalone Styleguide

## Migration findings

The original [Styleguide on main-1.x](https://github.com/helsingborg-stad/styleguide/tree/main-1.x) runs PHP, not a static export or WordPress. `index.php` loads configuration, Composer and `Public.php`, starts ComponentLibrary's Blade engine and dispatches the docs app. Here the root autoloader resolves both sibling trees. Documentation reads component definitions and examples at runtime. Vite's prebuild generates tokens; Vite emits CSS, JS and the icon sprite using root Composer's pruned Material Symbols. Keep those generated files and the PHP/data/views together.

Upstream `docker/Dockerfile` uses FrankenPHP 1.13.4/PHP 8.3, Caddy on HTTP 8080 behind TLS termination and a public-only document root. `.github/workflows/docker-image.yml` tests tag resolution on PRs and publishes multiarch GHCR images from verified source tags or successful source release runs. Separately, `build-and-deploy.yml` runs `php build.php --cleanup` on main-1.x pushes, rsyncs with deletion and SHA backups, changes permissions and clears Jelastic and Blade caches over SSH. A successful image workflow and ingress comments do not establish which deployment serves production. Confirm routing and active automation with operations; leave both upstream paths intact.

Municipio's `release.yml` creates a release branch from bumped source, cleans it and tags the resulting build commit. That tag lacks the standalone app. Its parent, not the tagged tree or the triggering pre-bump SHA, is the candidate image source.

## Local development

Use a source checkout, PHP 8.3 with Imagick, Composer 2 and Node 24. From Municipio's root, authenticate npm for the `@helsingborg-stad` scope at `https://npm.pkg.github.com` using a user-level npm configuration and a read-only Packages token with access to OpenStreetMap. Do not commit credentials. Composer may need GitHub read access for dist downloads.

```sh
composer install
npm run build:styleguide
cd Styleguide
mkdir -p cache
php -S 127.0.0.1:8080 -t . router.php
```

Open http://127.0.0.1:8080/components/button. The development router serves local files directly; never expose it publicly. Use `npm run watch` inside Styleguide for asset changes. Stop the server before running `npx --no-install playwright install chromium` and `npx --no-install playwright test -c docker/smoke.config.mjs` there. The suite starts its own PHP server. Google Fonts and example images depend on external providers.

## Production image for local development

Use BuildKit from Municipio's root with the read token supplied as an environment secret (`GH_TOKEN`), not a build argument:

```sh
docker build --secret id=github_token,env=GH_TOKEN -f Styleguide/docker/Dockerfile -t styleguide-docs .
docker run --rm -p 127.0.0.1:8080:8080 styleguide-docs
```

Only `/app/Styleguide/public` is served. Keep `/tmp`, `/app/Styleguide/cache`, `/config/caddy` and `/data/caddy` writable by www-data. Use fresh cache volumes per rollout. Both `FRANKENPHP_NUM_THREADS` and `FRANKENPHP_MAX_THREADS` default to 4. `STYLEGUIDE_IMAGE_PROVIDER` defaults to `image-api`; alternatives are listed in `Styleguide/config.php`.

## CI and release controls

The Standalone Styleguide workflow runs PHP/Chromium checks on relevant PRs to main and feat/cl-sl-migration. Grant Municipio Actions read access to the private npm package; do not inject privileged credentials into fork builds. After the PHP checks pass, each matching PR automatically builds the production image, starts it on the runner and runs the Chromium suite against FrankenPHP, including private-path and PHP log checks. Manual runs can opt in via Run workflow → verify_image. Neither verification path pushes an image.

1. Before enabling publication, obtain owner approval, confirm GHCR naming and write access, restrict the styleguide-publication environment to approved main runs with reviewers, and review removal of the literal false guard. No deployment is included.
2. Use the exact Municipio semver tag from a successful main release. The resolver requires a release build commit and checks its parent's main ancestry, docs bootstrap and package version. Stop if the release structure changes. Verify that exact source in staging before promotion. The prepared target is `ghcr.io/helsingborg-stad/municipio-styleguide` for amd64 and arm64; tag metadata uses underscores instead of plus signs.
3. Before any separately approved cutover, have operations identify and record the serving backend, active image digest or rsync backup, ingress rules and rollback owner. Block migration if unknown. Compare staging against the live address on home, components, Button, Card and token pages, including navigation, examples, icons, CSS/JS and browser/server logs. Confirm private paths return 404.
4. On rendering, asset or routing regressions, operations should restore the recorded ingress backend and prior digest or known-good site backup using the hosting platform's approved procedure. Recheck those pages and logs; escalate unresolved differences with source SHA, digest, failing URL and sanitized logs. Do not retire upstream workflows until ownership and recovery are confirmed.
