# ItemNotes Pro for WooCommerce

Version `1.1.0` now includes:

- Global settings under `WooCommerce -> ItemNotes Pro`
- Product data tab `Item Notes` with sortable field builder
- Supported field types: text, textarea, dropdown, checkbox, radio, number, date, time, file, hidden, quantity
- Required validation and max-character validation
- Conditional logic support for:
  - other field values
  - quantity thresholds
  - cart subtotal thresholds
  - user roles
  - variation IDs
  - product category slugs
  - custom rule expressions (e.g. `qty>50 && role:customer && field:engraving_enabled=1`)
- File upload handling with extension/size restrictions
- Cart + order item persistence for notes/files
- Admin order column for quick note presence
- CSV export under `WooCommerce -> ItemNotes Export`
- Analytics dashboard under `WooCommerce -> ItemNotes Analytics`:
  - instruction usage per product
  - most used instruction values
  - most uploaded file types
- Frontend JS for conditional UI, live character counters, AJAX draft autosave

## Architecture

- `admin/` settings and product field builder
- `public/` frontend render and AJAX handler
- `includes/` core, field registry, conditional logic, upload handler, order handling
- `assets/` admin/public CSS+JS
