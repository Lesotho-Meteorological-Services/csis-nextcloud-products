# Contributing

Thank you for improving CSIS Products. This guide covers the workflow, the quality checks and what a change needs before it is merged.

## Branches

- `main` holds released code. Each release is tagged `vX.Y.Z`.
- `dev` collects work for the next release.
- Make each change on a short branch from `dev` (`feature/…`, `fix/…`), and open a pull request into `dev`.

Do not edit files directly on the production server: that folder is the live app (see [DEPLOY.md](DEPLOY.md)).

## Setting up

```bash
npm ci               # Node.js 22, exact versions from package-lock.json
composer install     # PHP CS Fixer and the Nextcloud coding standard (dev only)
```

No Node.js or Composer on your machine? Use the container commands in the [README](README.md#without-nodejs-or-composer).

## Coding standards

| Language                        | Tool                                                                           | Command                                   |
| ------------------------------- | ------------------------------------------------------------------------------ | ----------------------------------------- |
| JavaScript                      | ESLint (`eslint.config.mjs`)                                                   | `npm run lint` / `npm run lint:fix`       |
| JavaScript, CSS, Markdown, JSON | Prettier (`.prettierrc.json`): tabs, single quotes, no semicolons, 120 columns | `npm run format:check` / `npm run format` |
| PHP                             | PHP CS Fixer with `nextcloud/coding-standard`                                  | `composer cs:check` / `composer cs:fix`   |
| PHP syntax                      | `php -l`                                                                       | `composer lint`                           |

Also:

- No debug output. `console.warn` and `console.error` are allowed for real problems; the linter rejects other `console` calls.
- No secrets in the repository. The app needs none; if that ever changes, read them from Nextcloud's app config or the environment and document them in an `.env.example`.
- Keep product type keys stable. Rename what users see, not the key (see [ARCHITECTURE.md](ARCHITECTURE.md#design-decisions)).
- Write user-facing text in plain, consistent product names (Morning forecast, Mid-day weather update).

## Tests

```bash
npm test             # JavaScript (station grid, jsdom)
tests/php/run.sh     # PHP product suites, run inside the Nextcloud container
```

The PHP suites load Nextcloud and call the app's services directly. They check validation, ordering and the generated DOCX content, and they write nothing to user storage. Add or extend a suite whenever you change a product.

## Building

The built files in `js/` are committed, because the server deploys from git without Node.js. After any change in `src/`:

```bash
npm run build
```

and commit the changed `js/` files in the same commit as the source change.

## Before opening a pull request

- [ ] `npm run check` passes (lint, format and JavaScript tests)
- [ ] `composer cs:check` and `composer lint` pass
- [ ] `tests/php/run.sh` passes on a Nextcloud with the change
- [ ] `npm run build` has been run and `js/` is committed
- [ ] [CHANGELOG.md](CHANGELOG.md) has an entry under **Unreleased**
- [ ] The README, ARCHITECTURE or DEPLOY guide is updated if behaviour, setup or deployment changed
- [ ] The register item ID (for example E-08) is in the pull request title or description

## Commit messages

Use a short imperative summary (under about 72 characters), a blank line, then what changed and why. Mention the register item if there is one:

```
Add station grid to the morning form (E-08)

List every station at once so forecasters capture all temperatures in
one pass. Blank stations are skipped, so the document has no empty rows.
```

## Releasing

1. Move the **Unreleased** changelog entries under a new version heading with today's date.
2. Set the same version in `appinfo/info.xml` and `package.json` ([Semantic Versioning](https://semver.org/): patch for fixes, minor for new features, major for breaking changes).
3. Commit `Release vX.Y.Z`, tag it with an annotated tag (`git tag -a vX.Y.Z -m "CSIS Products X.Y.Z"`), and push the branch and the tag.
4. Deploy following [DEPLOY.md](DEPLOY.md), including `occ upgrade`.

## Definition of done

From the bootcamp register: a change is done when it is merged through a reviewed pull request, the tests pass, it is deployed to staging (production only with LMS approval, outside 05:00 to 09:00), the documentation is updated, and LMS has recorded a verdict of Accept, or Accept with conditions, with the conditions logged.
