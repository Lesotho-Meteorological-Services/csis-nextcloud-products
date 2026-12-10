#!/bin/sh
# Run the product tests inside the Nextcloud container.
#
#   tests/php/run.sh              # all suites
#   tests/php/run.sh station_grid # one suite
#
# NEXTCLOUD_CONTAINER and APP_DIR_IN_CONTAINER override the defaults below.
set -eu

CONTAINER="${NEXTCLOUD_CONTAINER:-nextcloud-app}"
APP_DIR="${APP_DIR_IN_CONTAINER:-/var/www/html/custom_apps/csis_products}"
SUITES="${*:-morning_valid_times midday_update station_grid temperature_format weekly_forecast}"

status=0
for suite in $SUITES; do
	echo "== $suite"
	if ! docker exec -u www-data "$CONTAINER" php "$APP_DIR/tests/php/$suite.php"; then
		status=1
	fi
	echo
done

if [ "$status" -eq 0 ]; then
	echo "All PHP suites passed."
else
	echo "One or more PHP suites failed." >&2
fi
exit "$status"
