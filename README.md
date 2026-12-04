# SoCal - CP Management

A static, responsive demonstration for SoCal Detail in Knoxville. Built with plain HTML, CSS and JavaScript; no build step or dependencies.

## Run locally
Open index.html (or serve the folder with python -m http.server 8000). A local HTTP server is recommended for the isolated verse frame. All 60 initial clients are fictional. Emails use example.com, phone numbers use the reserved 555-0100–0199 range, and VINs are explicitly placeholders. Browser edits are stored locally and can be reset under Settings. No real clients, payments, signatures, messages, or file access.

## Publish
GitHub Settings → Pages → Source: Deploy from a branch → main → / (root) → Save. Expected project URL: https://tmaratos.github.io/SoCal/ . No custom domain or DNS changes for this demo.

## Features
Overview, daily Scripture, client and vehicle directory, lead estimates, calendar, workflow, outbound SMS/email/both simulation, invoice preview, document preview, CSV/JSON export and reset. Exactly 60 initial clients. CSV opens in Excel; no live workbook writes or backend. Documents are printable demo previews, not genuine warranties or signatures.

## Scripture
Bible Gateway's documented Verse of the Day JSONP service is requested with version=LSB in a sandboxed iframe, without access to application storage. If the request fails or the translation cannot be verified, the dashboard displays a clearly labeled Scripture for reflection (Psalm 119:65 LSB) rather than claiming a live verse. The LSB availability and live feed response still require end-to-end browser verification. Required Bible Gateway and LSB copyright notices appear in the footer, not inside the verse card. See https://www.biblegateway.com/usage/ and https://lsbible.org/permission-to-quote-the-lsb/. For production, obtain any additional permissions needed and prefer a server-side vetted feed.

## Production scope (not implemented)
SoCal-owned local computer backend; transactional local database and Excel workbook synchronization; document directory; authorized email provider and Twilio one-way SMS with consent/opt-out; authentication, permissions, backups, audit logs, actual payments and verified third-party integrations. Do not use this public demo for real client records.

## Universal client search (v0.2)
Search every scalar field in customer records and every directly linked collection, including vehicles, plates, VINs, tint VLT and film, make/model, prices/quotes, invoices, work orders, documents, notes, messages and customer metadata. Supports partial terms, formatting-insensitive phone/plate/VIN, reversed names, one-edit name typos, exact currency and percentage queries, and Ctrl/Cmd+K. All license plates, VINs, contacts and amounts are synthetic. The demo stores no driver license numbers. Client profiles include linked quotes, invoices and documents. Add/edit vehicles, duplicate contact detection, appointment overlap warning and message templates/segment estimates are simulated.

PHP/local storage is not required for GitHub Pages. See LOCAL-BACKEND.md for security baseline and production design; the static site does not connect to a live PHP server.

## Visual refresh (v0.3)
Dashboard follows the approved concept: charcoal masthead/sidebar, restrained gold, customer and vehicle panels, LSB Scripture, inline outbound SMS/email composer, invoices/documents tabs, interactive month calendar and workflow. Light and dark themes use neutral gray rather than blue and persist locally, defaulting to the OS preference if no choice is saved. The demo status is explicit; no real records or messages are connected.

## Outlook calendar (v0.4)
The demo includes a working browser-local two-way calendar simulation, duration and date edits, cancellation history, external reserved time, and conflict review. Open Schedule → Outlook. No actual Microsoft connection is present. See OUTLOOK-SYNC.md for the production Microsoft Graph integration and release tests. Run `node calendar-sync.test.cjs` for sync logic tests.

## Premium visual redesign (v0.5)
A dark-first graphite and teal visual system replaces the earlier gold/beige styling. Both light and dark themes remain available, and an existing saved preference is respected. The app uses a neutral SoCal wordmark, an original decorative automotive SVG (no customer media), a prominent functional global search, Quick Actions and Quick Customer Lookup, Daily Bible Verse, workflow table, recent messages, and schedule. The existing customer/vehicle workspace, inline SMS/email simulation, invoices/documents, and Outlook demo sync remain available. No cross logo or decorative cross remains.

## Approved automotive design (v0.6)
The generated photorealistic car crop is committed locally as `hero-approved.webp`; no remote stock image or customer photo. On desktop the backdrop is fixed behind the main dashboard, and the opaque operational cards scroll over it. On mobile it uses a compact in-flow treatment. A collapsible month calendar preserves full date selection while showing the agenda first. KPI cards navigate to their corresponding modules. The two themes retain the same graphite/teal design and the existing functionality; no cross logo, pink accents, or artificial performance trends.

## SMS counter and cost breakdown
Both message composers display character counts, billable text parts and estimated sending cost, with an expandable fee breakdown and character limits table. Estimate: $0.0083 Twilio base + $0.0042 assumed carrier fee per segment for US local-number SMS. Carrier fees, encoding, toll-free limits, provider settings and taxes may differ. No real messages are sent. See https://www.twilio.com/docs/glossary/what-sms-character-limit and https://www.twilio.com/en-us/sms/pricing/us . Run `node sms.test.cjs` for regression checks.

## Master workbook, printable records and tax (v0.8)
[Download the blank SoCal master workbook](templates/SoCal_Master_Workbook.xlsx). It contains 18 data sheets, Start, Tax Rates and Tax Calculator. Exactly the same file as the supplied template. Public demo remains synthetic; its initial invoice/estimate prices are treated as pretax sample amounts. Customer profile, work order, estimate, invoice and document record previews are data-bound, with US Letter browser print/Save PDF. New estimates and work-order invoices calculate tax automatically with editable rate settings. Existing calculated demo totals are preserved when settings change. The workbook has 200 prepared rows per sheet; extend/test formulas and tables before exceeding them. Freeze rate snapshots on issued line items; do not rely on changing workbook default-rate formulas for historical transactions. All records in the public demo remain fictional. Tax rates/classifications must be verified before live billing.

## Local master workbook
Download `templates/SoCal_Master_Workbook.xlsx`, the blank 21-sheet operational template. It contains a tax calculator and source-backed configurable tax rates, linked line items, estimates/invoices, payments, customer and vehicle records, staff, inventory, warranty records, calendar links and audit fields. Each data table starts with 200 prepared rows; extend the formula ranges and tables together when expanding. Do not commit a populated workbook, document, credential, or real client data. The template's tax settings are draft defaults; freeze per-line rates when documents are issued and confirm treatment with the shop accountant. No real customer information is in this repository.

## Local setup and printable documents
The downloadable blank master workbook is in `templates/SoCal_Master_Workbook.xlsx`. It includes 21 worksheets, shop location, automatic state/local sales tax and invoice/estimate line formulas. Download the repo ZIP and use `local-backend/Setup-SoCalStorage.ps1` to choose the workbook, documents and backup folders. `local-backend/workbook.php` is the CLI-only local record connector. See LOCAL-BACKEND.md for the current release boundary. The public static demo never accesses real shop files. The demo includes printable customer information, work orders, estimates, invoices and document summaries; all show the shop address and are clearly marked demo. No real data or credentials belong in GitHub.

## Seasonal pricing and calendar (v0.6)
Pricing & seasons includes sample recurring annual ranges, fixed-date promotions, date preview and manual overrides. Estimates and new work orders use pricing dates; existing invoices retain saved amounts. Settings has 16 editable message templates plus custom messages. Schedule has mock Google and Outlook synchronization; no real account is connected. See LOCAL-FIRST.md. Workbook template includes new configuration and sync tabs; local frontend automatic workbook writes remain a production task.

The Schedule page includes month, week and day views, date navigation, date-based appointment creation and editing, and explicit Google simulation conflict resolution. Run `node operations.test.cjs` for core checks.

## Offline local demo (v0.7)
The repository includes a loopback-only PHP prototype with a native Windows workbook picker, automatic demo-state XLSX saves, backups and reopening. See [LOCAL-DEMO.md](LOCAL-DEMO.md). Public demo assets are cached after initial successful installation for offline viewing; real external integrations are not connected. The local prototype has not yet been executed on a supported target PC and must never receive real customer data.

## Selectable automatic calendar (v0.8)
In Schedule or Settings, choose Local only, Google Calendar, or Outlook. The selected mock provider automatically reconciles on saves; switch or simulate an outage/reconnection without changing the other mock calendar. Imported holds remain local. Real provider authorization and the production durable outbox worker are not yet connected. Run `node calendar-provider.test.cjs`.

## GoDaddy Payments preparation
Invoice collection now supports simulated terminal, cash, check and external card payments, partial balances, pending/declined/approved outcomes, payment history and print-ready demo receipts. See [GODADDY-PAYMENTS.md](GODADDY-PAYMENTS.md) for local read-only terminal discovery and the live integration release gates. No production payment route is enabled.

## New customer + appointment
Add customer supports an optional appointment date, time, service, duration, technician and automatic seasonal or manual pricing. A dated submission creates a linked customer and work order in a single demo save, including the existing calendar provider synchronization. Undated submissions create only the customer. Existing customer profiles have a Book appointment shortcut. Local demo workbook persistence uses the existing customer/jobs and calendar snapshot storage; real calendar authorization and production writes remain pending. Run `node customer-booking.test.cjs`.

## Connected customer intake
Enter optional vehicle information and requested work during new customer intake. A selected service creates a linked work order and initial estimate with the seasonal/manual price and tax calculation; no date creates an Intake work order (not a calendar event). A date creates a scheduled work order and uses the selected simulated calendar provider. The invoice composer uses the linked estimate as a starting point but requires explicit review and creation. Editing the linked estimate updates work-order pricing only before a non-void invoice exists. Job and estimate identifiers are retained in the local demo snapshot and cross-referenced in existing workbook Notes fields; no workbook schema change required. Run `node intake.test.cjs`. Real production integration is still disabled.
