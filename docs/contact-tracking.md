# Contact activity and appearance

- Booking prices and inclusions are under Admin → Booking details.
- Pool heading and description are under Admin → Homepage. Pool labels and button copy are under Website text. The pool photo comes from Spaces & experiences.
- Admin → Appearance changes the main background across the homepage and booking pages. The original value is `#0a1511`. Companion surfaces and text colours are derived automatically; photographs retain a dark overlay for readability.
- Admin → Leads enables or disables collection and shows WhatsApp, call, email, directions and contact-section clicks, with period/method filters and 50 records per page. Times are displayed in India time, stored as UTC.

Deploy the PHP files and assets together. The `contact_clicks` table is created automatically on the first tracked event or Leads visit, using the existing database connection. That connection needs CREATE, SELECT, INSERT and DELETE permission for this table. No administrator password changes are made.

Only the web server's `REMOTE_ADDR` is recorded. Configure the hosting web server's trusted-proxy/real-IP handling when behind Cloudflare or another reverse proxy. Do not accept arbitrary client-supplied X-Forwarded-For headers. Without server configuration the recorded address may be the proxy. IPv4 and IPv6 are supported. IP addresses do not reliably identify individuals.

Rows older than 90 days are removed when a tracked request or Leads view initializes the table. During periods without either request, deletion waits for the next initialization. The Leads view excludes expired records. A scheduled database cleanup can enforce deletion on inactive sites. The editable public contact-tracking notice is under Website text. Disabling collection preserves existing unexpired records.

Click collection is best effort and does not wait before opening WhatsApp, phone or email apps. Blockers, offline devices or failed requests may prevent recording. No message contents, visitor-entered dates, phone numbers, full query strings or visitor identifiers are collected. Requests use JSON without cross-origin access, validate fields, deduplicate event IDs and apply a 60-event-per-IP per-minute limit. The limit is an abuse guard, not a bot-detection guarantee. Counts show clicks, not confirmed messages, calls or unique leads.

Validation includes isolated SQLite persistence tests and JavaScript event tests. Confirm the MySQL table and hosting proxy IP configuration after deployment.
