# Changelog

All notable changes to CSIS Products are recorded here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow [Semantic Versioning](https://semver.org/). IDs such as E-08 refer to the CSIS pre-launch bootcamp register.

## [Unreleased]

## [1.1.0] - 2026-12-10

### Added

- Station grid for the morning forecast and the mid-day weather update (E-08). All stations are listed at once, in the LMS order. Each station can be included or excluded, Enter and the arrow keys move down a column, and the chosen station set is remembered per product. Blank stations add no rows to the document.
- "MID-DAY WEATHER UPDATE" title printed at the top of the mid-day update document (E-07).
- Temperatures in the morning and mid-day documents are printed with two digits and the sign first, for example 05 and −02 (E-10). Stored values are unchanged.
- Product test suites: PHP suites run inside the Nextcloud container (`tests/php/run.sh`) and a JavaScript test for the station grid (`npm test`).
- Linting and formatting: ESLint, Prettier, and PHP CS Fixer with the Nextcloud coding standard.
- Documentation: README, ARCHITECTURE, DEPLOY, CONTRIBUTING and this changelog.

### Changed

- "Two day" forecast renamed **Mid-day weather update** in the menu, form, messages and filenames (`Mid-day_Weather_Update_<date>.docx`) (E-07). The internal type key stays `two_day`.
- The morning forecast offers only the 06:00 – 18:00 valid period and a custom range (E-06). The server rejects the removed ranges.
- The server accepts only known stations, rejects duplicate stations and always writes station rows in the LMS order (E-08).
- The weekly forecast always covers seven days, Friday to Thursday. The start defaults to the upcoming Friday, the end date is calculated, and the form lists all seven days. The server rejects a start that is not a Friday, a week that is not seven days, and entries that do not match the week's dates.
- Each product form shows the icon of the New menu entry it belongs to (weather, agromet or climate) in its header, in place of the LMS logo. The icons live in `src/productIcons.js`, shared by the menu and the forms.
- Validation messages name the station, for example "Mokhotlong: enter all four temperatures or leave the row blank."
- Dependencies are pinned to exact versions. `@nextcloud/router` and `@nextcloud/l10n`, which were used but not declared, are now declared.
- Code reformatted to the new standards (no behaviour change).

### Fixed

- A clean build no longer deletes `js/csis_products-login-screen.js`. The script now has its source in `src/login-screen.js`.
- The Climate entry in the New menu no longer shows a submenu arrow.
- Space between the Lesotho coat of arms and the login box on the login page (`css/login.css`).

### Removed

- The add-row temperature tables, replaced by the station grid, and their styles.
- Committed template-probe files (`tmp_climate_*`) and a debug log message.
- An unused group-manager dependency and a commented-out group check in the quick-create endpoint.

## [1.0.10] - 2026-12-10

The state of the app before release tagging began. Highlights from the history:

- Weather (morning, two-day, four-day, weekly), agromet (dekadal, monthly) and climate (seasonal, NCOF report) products in the Files New menu, generated from LMS templates and opened in ONLYOFFICE.
- Form-driven product creation with server-side definitions and validation.
- Document file-type icons in the Files list.

[Unreleased]: https://github.com/Lesotho-Meteorological-Services/csis-nextcloud-products/compare/v1.1.0...HEAD
[1.1.0]: https://github.com/Lesotho-Meteorological-Services/csis-nextcloud-products/compare/c6e2ebe...v1.1.0
[1.0.10]: https://github.com/Lesotho-Meteorological-Services/csis-nextcloud-products/commits/c6e2ebe
