# Run the fictional local demo offline

This is a **prototype**, not authorized production storage. Use synthetic demo data only. It has not been tested on SoCal's PC. Do not select a real workbook or open this server to a LAN or tunnel.

## Setup (Windows)
1. Download and extract the entire repository. Use a current vendor-patched PHP release that passes the existing preflight. The PHP built-in server is for this loopback demo only. Install Composer and the reviewed dependencies in local-backend (run composer install and composer audit; no unresolved advisories). Internet is required for initial dependency installation.
2. Run local-backend/Start-SoCalLocalDemo.ps1 from a PowerShell session permitted by your local security policy. Choose a new SoCal-Local-Demo.xlsx outside the repo, or reopen a dedicated demo workbook created by this launcher. Select a separate backup folder. It never overwrites a real or unmarked existing workbook.
3. Open http://127.0.0.1:8765/ in the browser. Keep the launcher window open. The site loads its state from the selected workbook, and changes are queued into that workbook automatically. The status bar reports confirmed saves or failures; a revision conflict will block further writes.
4. Keep Excel closed while the site writes. The demo workbook is application-managed: the formatted worksheets are projections; a snapshot stored in Sync State is used to reopen the demo. Manual Excel cell changes are not imported; external changes during a session are detected and blocked. Do not manually edit the active demo workbook. Use the browser recovery JSON export if a save fails. Each confirmed write retains a backup.
5. Shut off internet to test local calendar, quotes, pricing, templates and print previews. The local app requires no cloud host. The Bible verse falls back to the bundled reflection when unavailable. Google/Outlook, SMS and email remain simulated. The public site has separate offline asset caching and cannot access this workbook.

## Production gaps
The prototype supports automatic local XLSX snapshot writes and reopening via a loopback-only server, with fake-contact validation, file lock, revision checks, backups, and same-origin session-token checks. It is not a live production service; it does not import arbitrary edits made directly in Excel, support multi-user access, persist real document PDFs automatically, or connect actual mailboxes/calendars/payments. The production release must implement those separately with authorization, real data migration, current security review and target-PC acceptance tests.

## Test on the intended PC
- Create demo workbook and verify 60 fictional clients; change a client, quote, seasonal rate and calendar event. Wait for saved confirmation, stop and restart, verify records remain. 
- Open Excel during a save; verify original workbook is protected, pending changes are shown, and retry after closing. Modify the file externally during a session and confirm revision conflict stops writes.
- Disconnect internet and repeat the local workflow. Reconnect; mock sync remains mock.
- Try opening a non-demo workbook; launcher/marker must reject it. Verify public site cannot access local data and external origins cannot post.
- Verify Excel can open the saved workbook and tax line / invoice totals match printed values. Review backup restore, disk-full and process-crash recovery before any production consideration.
