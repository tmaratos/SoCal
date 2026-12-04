# Local PHP backend — production design and release gate

The demo remains static. Do not expose PHP or real records through GitHub Pages. No PHP service is installed or started by this repository.

## Security baseline (December 2026)
PHP2Shell CVE-2026-109618 and CVE-2026-109619 were fixed in PHP 8.5.12, 8.4.27, 8.3.36 and 8.2.35. Those are minimum historical patch levels, not a current-version guarantee. Install the latest supported vendor security release and verify subsequent advisories before deployment. The official download page lists PHP 8.5.13 and PHP 8.6.0 (19 November 2026). Prefer the latest security-patched supported release after verifying deployment-time advisories. Do not use EOL branches. PHP-FPM or a local process is not a substitute for patching.
Sources: https://www.php.net/archive/2026.php#2026-10-21-5 ; https://digital.nhs.uk/cyber-alerts/2026/cc-4875 ; https://thephp.foundation/blog/2026/10/21/todays-php-security-release-and-how-were-strengthening-php-security/
Verify php -v, vendor release notes, and the version of the actual running service after restart.

## Storage & connectivity
If only one PC is required, bind the local application to loopback; prefer serving the UI and API from the same local origin. If the cloud static UI is retained, validate browser local-network permissions and use strict origin checks, authentication, anti-CSRF protections, and least privilege. Do not use wildcard CORS or expose unauthenticated local endpoints. Do not publish a tunnel until remote access is actually required and separately approved.
Keep documents, customer records, backups, and provider credentials outside the web root. No photo/video storage. Use a shop-owned, encrypted local data folder. Use a transactional local database (SQLite) as authoritative state with automatic Excel workbook sync, or implement a single-writer, lock-protected workbook if Excel must be authoritative; confirm the preference with SoCal. Use PhpSpreadsheet for workbook handling and pin/audit dependencies. Never overwrite a workbook open for editing; handle conflicts and failures explicitly. Do not put secrets or real customer records in the repo. Do not collect driver license numbers unless a legitimate requirement and protection policy is established; vehicle license plates are supported.

## Acceptance gates
- PHP security patch verification, loopback binding, no public exposure, authentication and authorization tested.
- Search uses all approved customer and linked record fields; support plate/VIN/phone formatting and exact quote/tint filters.
- Verify local Excel read/write, file lock handling, backup and recovery, document access control, path traversal rejection, input limits, audit log and offline behavior.
- Prevent real SMS, email or payments until production credentials, consent handling, role controls, and delivery tests are approved.
- Do not claim production readiness until these tests pass on the actual shop computer.

## CLI-only workbook prototype
Added `local-backend/preflight.php`, `composer.json` and `demo-workbook.php`. This proof can create a new XLSX with the seven synthetic demo collections and read the resulting sheet counts. It refuses a data directory inside the repo and never updates an existing workbook. It is not an HTTP API, a live Excel synchronization implementation, or a production server.

On the intended PC, install current patched PHP (the reviewed minimum is 8.5.13 or 8.6.0), Composer and required PHP extensions. Then from local-backend:

```powershell
php preflight.php
composer install --no-dev
composer audit
New-Item -ItemType Directory -Force "$env:LOCALAPPDATA\SoCalDemoData"
$env:SOCAL_DEMO_DATA_DIR = "$env:LOCALAPPDATA\SoCalDemoData"
php demo-workbook.php create
# Copy the generated filename from the output:
php demo-workbook.php verify SoCal-DEMO-YYYYMMDD-HHMMSS-xxxxxxxxxxxx.xlsx
```

Do not proceed if Composer audit reports unresolved security advisories. Pin a reviewed composer.lock after installation. This PHP code has not yet been executed on the target runtime; lint, run and verify it before use. Source: https://www.php.net/downloads.php ; https://packagist.org/packages/phpoffice/phpspreadsheet .

## Native Windows storage selection and local workbook connector
From the downloaded, extracted repository, install a currently patched supported PHP runtime and audited Composer dependencies following the earlier preflight instructions. Then open `local-backend/Setup-SoCalStorage.ps1` in PowerShell on the actual shop PC (run under the intended Windows account). The native dialogs select an existing master workbook or create a private copy of the included blank template, a documents folder, and a separate backup folder. Nothing is written into GitHub. Configuration is stored in `%LOCALAPPDATA%\SoCalCPManagement\storage.json`. Rerun setup to change paths. Do not point it at a OneDrive/Dropbox/network-synced file; use a private local NTFS folder and a separate encrypted backup drive. Do not use a populated workbook in public Pages.

The CLI-only connector implements schema-checked status, record reads and explicitly confirmed upserts. It refuses paths within the repository, validates headers, serializes writes with an advisory lock, writes a temporary workbook, validates it, checks for concurrent changes, makes a hashed backup, and replaces the original only after success. It does not expose HTTP endpoints. It expects exclusive application ownership of writes; close Excel before saving, and do not concurrently edit the file. It creates rate snapshots for new invoice/estimate lines. Calculated cells cannot be overwritten through the connector. Raw reads return null for formula cells instead of presenting stale cached values. Excel recalculates formulas on open.

```powershell
cd local-backend
php preflight.php
composer install --no-dev
composer audit
powershell -NoProfile -File .\Setup-SoCalStorage.ps1
php workbook.php status
php workbook.php read Customers
# On a disposable synthetic workbook ONLY, before production:
'{"id":"TEST-C001","name":"Fictional Local Test","email":"test@example.com","phone":"865-555-0199"}' | php workbook.php upsert Customers --confirm-write
php workbook.php read Customers
```

**Release boundary:** the public demo is not connected to this connector; its browser storage stays synthetic. This source-level local prototype is not yet runtime-tested on the shop's patched PHP/Windows setup. Before using real data, implement and test the authenticated same-origin local app adapter (including transactional multi-record saves, referential-integrity checks, calculated totals, document file access, invoice issuance and rate-snapshot locking, and recovery from failures). Never place API secrets or actual shop records in the repo. Windows/Excel file lock behavior, filesystem ACLs, backups and restore must pass real-machine testing. Use current vendor security updates; no PHP endpoint is publicly exposed.

## Shop identity and sales tax
SoCal Detail, LLC / Ceramic Pro Knoxville, 9758 Parkside Drive, Knoxville, TN 37922, Knox County, phone 865-385-5760. Default ordinary taxable sales: Tennessee 7%, local 2.25%, total 9.25%. Confirm exact situs using https://tnmap.tn.gov/sst/ and classifications/exemptions before production. https://www.socaldetailofknoxvilletn.com/contact-us/ ; https://www.knoxvilletn.gov/477/Property-Taxes .
