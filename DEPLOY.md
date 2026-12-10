# Deploying CSIS Products

This guide is for the LMS system administrators. It covers the production layout, installing the app, updating it, checking it and rolling it back.

## Production layout

The CSIS Nextcloud runs with Docker Compose from the `csis_nextcloud` repository. The relevant containers are:

| Container                         | Role                                                       |
| --------------------------------- | ---------------------------------------------------------- |
| `nextcloud-app`                   | Nextcloud (Apache and PHP 8.4), with LibreOffice installed |
| `nextcloud-proxy`                 | nginx in front of `nextcloud-app`                          |
| `nextcloud-onlyoffice`            | ONLYOFFICE Document Server                                 |
| `nextcloud-db`, `nextcloud-redis` | Database and cache                                         |

This repository is mounted straight into the Nextcloud container (see `docker-compose.yml` in `csis_nextcloud`):

```yaml
- ../custom_apps/csis-nextcloud-products:/var/www/html/custom_apps/csis_products
```

So **the files in this folder are the live app**. Whatever is checked out is what users get, immediately for PHP and on the next page load for JavaScript. Update it only from a tested tag or branch.

## Prerequisites

- Nextcloud 31 to 33, with the **ONLYOFFICE** app enabled and connected to the Document Server.
- **LibreOffice** in the `nextcloud-app` image (installed by the `csis_nextcloud` Dockerfile). Check with:
  ```bash
  docker exec nextcloud-app soffice --version
  ```
- **Upload limits** on every reverse proxy (see below).

### Reverse proxies

Requests pass through two nginx proxies: the host's nginx for `ibf.csis.gov.ls` (TLS), then `nextcloud-proxy`. nginx allows only 1 MB per request by default, which makes uploads and ONLYOFFICE saves over 1 MB fail with **413 Request Entity Too Large**. Both proxies need:

```nginx
client_max_body_size 1024M;
client_body_timeout 3600s;

location / {
    # existing proxy_pass and proxy_set_header lines
    proxy_http_version 1.1;
    proxy_request_buffering off;
    proxy_buffering off;
    proxy_read_timeout 3600s;
    proxy_send_timeout 3600s;
}
```

Check with `sudo nginx -t`, then `sudo systemctl reload nginx`.

## Installing

```bash
cd /home/csis/custom_apps
git clone https://github.com/Lesotho-Meteorological-Services/csis-nextcloud-products.git
cd csis-nextcloud-products
git checkout v1.1.0                      # the release to deploy

docker exec -u www-data nextcloud-app php occ app:enable csis_products
```

The built JavaScript in `js/` is part of the repository, so no build step is needed on the server.

## Updating

1. **Check what will change.**

   ```bash
   cd /home/csis/custom_apps/csis-nextcloud-products
   git fetch --tags
   git status                            # must be clean: no local edits on the server
   git log --oneline HEAD..v1.2.0        # replace with the target tag
   ```

   Read the matching section of [CHANGELOG.md](CHANGELOG.md).

2. **Update, outside working hours where possible** (the bootcamp rule is outside 05:00 to 09:00).

   ```bash
   git checkout v1.2.0
   ```

3. **If the version in `appinfo/info.xml` changed, run the upgrade straight away.** Nextcloud compares the version in `info.xml` with the one it recorded. While they differ, every user sees an "update required" page.

   ```bash
   docker exec -u www-data nextcloud-app php occ upgrade
   ```

   For this app it takes a few seconds; there are no database migrations.

4. **Check it works** (next section).

## Checking a deployment

```bash
# App enabled, at the expected version
docker exec -u www-data nextcloud-app php occ app:list | grep csis_products
docker exec -u www-data nextcloud-app php occ status | grep -E "maintenance|needsDbUpgrade"   # both false"

# Product tests (read-only; they write nothing to user storage)
tests/php/run.sh
```

Then, in a browser:

1. Files → **+ New** shows Weather, Agromet and Climate.
2. Weather → Morning opens the form with all stations listed. Generate a document. It should open in ONLYOFFICE.
3. Delete the test document.

## Rolling back

Check out the previous tag, then run the upgrade, because the version recorded by Nextcloud no longer matches:

```bash
git checkout v1.0.10                      # the previous good release
docker exec -u www-data nextcloud-app php occ upgrade
```

The app has no database tables, so rolling back affects code only. Documents users have already generated are not touched.

## Troubleshooting

| Symptom                                                | Where to look                                                                                          |
| ------------------------------------------------------ | ------------------------------------------------------------------------------------------------------ |
| "Update required" page for all users                   | The app version changed. Run `occ upgrade`.                                                            |
| Upload or save fails with status 413                   | A reverse proxy limit. See [Reverse proxies](#reverse-proxies).                                        |
| Morning, four-day or weekly document fails to generate | LibreOffice missing or failing: `docker exec nextcloud-app soffice --version`, then the Nextcloud log. |
| **+ New** shows no CSIS entries                        | Browser console errors, and whether `js/csis_products-init.js` loads (HTTP 200).                       |
| Errors while generating                                | `docker exec -u www-data nextcloud-app php occ log:tail` or Administration settings → Logging.         |
