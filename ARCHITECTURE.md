# Architecture

CSIS Products is a small Nextcloud app: a frontend script that extends the Files app, and a PHP backend that turns form values into a DOCX document from an LMS template.

```mermaid
flowchart LR
    subgraph Browser
        Menu["+ New menu entries<br>src/init.js"]
        Form["Product form<br>src/productFormModal.js<br>src/stationGrid.js"]
    end
    subgraph Nextcloud["Nextcloud (PHP)"]
        SPC["StructuredProductController"]
        FC["ForecastController"]
        Reg["StructuredProductRegistry<br>definitions, validation,<br>placeholders, filenames"]
        SPS["StructuredProductService"]
        Docx["DocxTemplateService"]
        Tpl[("resources/templates/*.docx")]
        Files[("User's folder")]
    end
    OO["ONLYOFFICE"]

    Menu -->|"GET /products/{type}"| SPC
    Menu --> Form
    Form -->|"POST /products/generate"| SPC
    Menu -->|"POST /new (no form)"| FC
    SPC --> SPS --> Reg
    SPS --> Docx --> Tpl
    FC --> Docx
    SPS --> Files
    FC --> Files
    Files -->|"open new file"| OO
```

## Frontend (`src/`)

| File                  | Responsibility                                                                                                                            |
| --------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| `init.js`             | Registers the Weather, Agromet and Climate entries in **+ New**, draws their submenus, adds file-type icons, and starts product creation. |
| `productFormModal.js` | Renders a product form from the definition the server sends: sections, field types, conditional fields, validation and progress.          |
| `stationGrid.js`      | The station temperature grid used by the morning and mid-day forms (E-08).                                                                |
| `productApi.js`       | The two backend calls: fetch a definition, generate a product.                                                                            |
| `login-screen.js`     | Loaded on every page; hides the OIDC button on the login screen.                                                                          |
| `styles.css`          | All styles, scoped under `.csis-product-form` and `.csis-products-*`.                                                                     |

`css/login.css` is a static stylesheet, registered with `Util::addStyle` and scoped to `#body-login`, so the login page spacing applies before any script runs.

`webpack.config.js` builds two entries with `@nextcloud/webpack-vue-config`: `init` and `login-screen`. They become `js/csis_products-init.js` and `js/csis_products-login-screen.js`, which `lib/AppInfo/Application.php` registers with `Util::addInitScript`.

### Creating a product

1. The user picks a product in **+ New**. `init.js` asks the server for its definition (`GET /apps/csis_products/products/{type}`).
2. If a definition exists, `productFormModal.js` renders the form. The form is built entirely from the definition, so adding a field needs no frontend change unless it needs a new field type.
3. On submit, the values go to `POST /apps/csis_products/products/generate`. Validation errors come back as HTTP 422 with an error per field, and the form shows them next to the fields.
4. On success the browser opens the new file in ONLYOFFICE.
5. If there is no definition (HTTP 404), `init.js` falls back to `POST /apps/csis_products/new`, which copies the blank template. Today only `agromet_monthly` uses this path.

### Station grid

The morning and mid-day forms list every station at once. A tick box includes or excludes a station, Enter and the arrow keys move down a column, and blank stations are not sent. The stations a user excludes are remembered per product in the browser (`localStorage`). The grid sends the same `{ area, … }` rows the backend has always accepted, so the document code did not change.

## Backend (`lib/`)

| Class                                    | Responsibility                                                                                                                                                                                                            |
| ---------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `AppInfo\Application`                    | Registers the two frontend scripts.                                                                                                                                                                                       |
| `Controller\StructuredProductController` | `definition` and `generate` endpoints. Maps validation errors to 422, bad input to 400 and generation problems (such as a missing template or folder) to 409.                                                             |
| `Controller\ForecastController`          | `create` endpoint for the blank-template path. Picks a unique filename in the target folder.                                                                                                                              |
| `Service\StructuredProductRegistry`      | One definition per product: label, template, fields, sections and options. Also normalises and validates submitted values, builds the document placeholders and the output filename.                                      |
| `Service\StructuredProductService`       | Orchestrates generation: validate, render, write the file to the user's folder, return its id and path.                                                                                                                   |
| `Service\DocxTemplateService`            | Fills a template. Opens the DOCX (a ZIP), edits `word/document.xml` with DOM and XPath, and writes a new DOCX. Product-specific steps replace paragraphs after known headings, rebuild tables row by row, and add titles. |
| `Service\TemperatureFormatter`           | Presentation format for temperatures in documents: two digits with the sign first (05, −02) (E-10).                                                                                                                       |
| `Service\ValidationException`            | Carries per-field errors from validation to the controller.                                                                                                                                                               |

Routes are in `appinfo/routes.php`. All endpoints require a signed-in user and act inside that user's own Files, with the user's own permissions on the target folder.

### Templates in the older Word format

`722C_Morning Forecast.docx`, `722B_Four-Day Outlook.docx` and `723_Weekly Forecast.docx` are older binary Word files with a `.docx` name. `DocxTemplateService` detects this and converts them with LibreOffice (`soffice --headless --convert-to docx`) in a temporary folder before filling them. This is why the Nextcloud container needs LibreOffice. Re-saving these templates as real DOCX files would remove the dependency.

## Adding a product

1. Add the template to `resources/templates/`.
2. Add a definition to the `$definitions` array in `StructuredProductRegistry::get()`: `type`, `category`, `label`, `template`, `fields` and `sections`. Reuse existing field types where possible (`text`, `textarea`, `date`, `time`, `select`, `segmented`, `multiselect`, `taglist`, `monthyear`, `driverlist`, `dailyentries`, `temperaturetable`, `twodaytemperaturetable`).
3. Add any product-specific values in `normalizeAndValidate`, `buildPlaceholders` and `buildFilenameBase`.
4. If the template needs more than placeholder replacement, add a `prepare…Document` step in `DocxTemplateService`.
5. Add the menu item in `src/init.js` (in both `menuSubmenuConfigs` and the matching `buildEntry` call) and add the type to the allowed list in `ForecastController` if it should also work without a form.
6. Add a test under `tests/php/` and update the README product table and the CHANGELOG.

## Design decisions

- **Definitions live on the server.** The form is generated from the registry, so validation rules and options are defined once and enforced on the server even if the browser is bypassed.
- **Type keys never change.** Display names can change for users (E-06, E-07) without breaking links, saved station sets or tests.
- **Presentation is separate from storage.** Values are stored as entered; formatting such as two-digit temperatures happens only when writing the document.
- **Built JavaScript is committed.** Servers deploy from git without a Node.js toolchain.

## Known limitations

- Every signed-in user sees every product in **+ New**. Restricting products by group is tracked in the bootcamp register.
- Times entered in some forms are printed with seconds (`12:00:00`).
- Filenames from the form use `2026_12_10`; files from the blank-template path use `2026-12-10`.
