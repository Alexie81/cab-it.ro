# Service prices

The authenticated **Prețuri** CMS section edits the service amount, currency, billing period, VAT wording and display mode (`from`, `fixed`, custom wording or quotation). The existing tariffs are the defaults; saving requires the current revision and a session CSRF token.

`cabit-cms/pricing-bindings.json` contains immutable, service-keyed templates for price fragments in the homepage, price page, service directory and individual service pages. HTML comments identify their destination. Do not remove these markers when redesigning a page. Update the corresponding template if a managed fragment changes. `scripts/setup-service-prices.py` is a one-time migration for an unbound checkout, not a routine publication command.

Saving stages all affected HTML and gzip files before replacing them. A missing marker, stale revision or failed write aborts the operation; already replaced files are restored on an exception. Only the edited record is persisted in the existing SQLite database. The website and its directories must be writable by PHP.

The same publication updates `service-prices.json`, the commercial knowledge records, current service entries in `llms.txt` and the assistant's commercial facts. Historical editorial articles are not rewritten as a side effect of changing a commercial offer. Templates in the assistant use service tokens rather than numerical search-and-replace, so equal service amounts cannot collide.

Validation: `php scripts/validate-cms-prices.php` uses an isolated fixture and tests public HTML, gzip, structured offers, custom wording, quotation mode, equal-price isolation, revision conflicts, input rejection and rollback. It never writes to the website database.

Visual and end-to-end verification (2 December 2026): cards checked at 390 px, 768 px and desktop width. The mobile editor fits the viewport with a visible save action. An amount of 1,234.50 lei was saved through the local CMS, observed in the public service hero and offer, then restored to 999 lei and verified again. Discarding an unsaved change leaves the published tariff intact.

The online-store offer now includes one native radio selector for up to 100, 101–500 and more than 500 products, in both the price page and online-store landing page. All three prices are server-rendered from service-specific templates, including quotation/custom modes, VAT, FAQ text and structured offers. Switching works without JavaScript; JavaScript adds a short transition and carries the chosen package into the contact link. A local CMS save for the 101–500 package was verified on both pages and restored to the original 2,399 lei.

Public display supports Lei / € without changing the saved CMS tariff. Visible values carry service-specific `cabit-money` annotations; metadata and structured offers keep their original price and currency. The official BNR EUR/RON XML feed is fetched server-side over verified HTTPS, cached privately for 15 minutes, and retried after 5 minutes on failure. A recent previously verified rate may be retained during an outage; expired/unavailable data leaves prices in their base currency. No manual rate or date panel appears in the UI.

The initial preference uses browser timezone (Bucharest → lei, other zones → €), with language as fallback. This is a browser hint, not verified geolocation. A visitor's manual choice takes precedence and persists between pages. The endpoint is `exchange-rate.php`; its cache under `storage/bnr-rates` must be writable and must not be deployed from development. Validate with `scripts/validate-price-currency.php` and `scripts/validate-price-currency.cjs`.
