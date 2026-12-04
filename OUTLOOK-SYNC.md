# Outlook calendar integration — SoCal

## Demo (implemented)
The public static application uses a local mock Outlook calendar, clearly marked simulated. Schedule → Outlook, or Settings → Outlook calendar synchronization. Site work orders and calendar holds sync into mock Outlook, and edits in the mock Outlook dialog sync back. Outlook-only events become reserved calendar time rather than fabricated customer records. Simultaneous divergent changes are retained until an explicit resolution. Cancellation preserves work orders. Pause/resume and overlap warnings are included. Demo dates are relative to the browser's current day; the production system must use absolute timestamps. No Microsoft account is connected, no requests are made to Microsoft, and no invitations or emails are sent.

Run `node calendar-sync.test.cjs` for the pure sync tests.

## Production (requires SoCal authorization and local backend)
- Determine whether the shop calendar is a Microsoft 365/Exchange Online mailbox, Outlook.com, a shared calendar, or a local-only Outlook PST calendar. Microsoft Graph requires a supported cloud mailbox; local-only calendars need a different integration.
- Register a SoCal-owned Microsoft Entra application. Use delegated authorization code flow with PKCE and offline_access; request Calendars.ReadWrite for the signed-in mailbox or Calendars.ReadWrite.Shared only if a shared/delegated calendar is required. Choose one explicitly authorized shop calendar and confirm write access. Never authorize the developer's own mailbox. Store refresh tokens encrypted on the PC outside the web root and repository; never embed tokens in public JavaScript.
- Use Graph v1.0 calendarView for the selected calendar with a bounded rolling horizon (proposed 90 days back and 365 forward), follow all nextLinks, and reconcile only complete snapshots. Use supported calendarView delta for primary-calendar incremental changes where applicable. For selected/shared calendars without suitable stable delta support, poll the specified calendarView instead. Poll approximately every 60 seconds on the shop PC while online. Persist sync mappings and outbox transactionally; show pending/offline/error/conflict status.
- Store immutable Graph event IDs where supported, changeKey, calendar ID, local appointment UUID, base snapshot, last synchronization timestamp and stable transactionId for retry-safe creates. Use explicit version comparison and test conditional updates on the actual mailbox before enabling writes. If remote and local both change, do not blindly overwrite.
- For the first connection, preview/import existing Outlook events, confirm duplicates and scope, then authorize outbound writes. Imported events should initially be calendar holds; allow an employee to link to an existing customer/work order without creating a duplicate. Private or unrelated events expose free/busy time only. Never mirror confidential records, invoice values, customer phone/email, or VINs into Outlook unless specifically authorized.
- Use America/New_York for the shop and absolute UTC instants with DST-aware conversion. Handle all-day/recurring events and exceptions; do not modify external recurring meetings automatically. Outbound shop events should have no attendees by default to avoid unintentional invitations.
- Cancel only explicitly linked SoCal-managed events with confirmation; preserve financial records and audit history. Never infer a deletion from a partial snapshot, a changed time window or a transient API failure. Honor Retry-After for throttling, refresh expired tokens safely, and use bounded backoff. Do not require inbound internet ports or a webhook for a single-PC polling architecture.

## Acceptance tests before enabling real sync
1. Authorized shop calendar selection and least-privilege access; no other calendar data displayed.
2. Create in site, verify exactly one Outlook event (including retry after timeout).
3. Create in Outlook, verify site event/hold; link to a client manually.
4. Reschedule and change duration from either side; verify no echo loops, duplicated events, or DST drift.
5. Cancel linked appointment on either side; preserve work order and invoice. Protect unrelated and recurring Outlook events.
6. Concurrent edits produce a conflict; explicit resolution updates the chosen side only.
7. Disconnect network, make site changes, reconnect; queued writes reconcile safely.
8. Test permission revocation, token refresh, throttling, partial pagination failure, and sync recovery.
9. All-day, recurring exceptions, and private free/busy events; no accidental meeting invitations.
10. Confirm backup/restore of local workbook, mapping and outbox.

Sources: https://learn.microsoft.com/en-us/graph/api/calendar-post-events?view=graph-rest-1.0 ; https://learn.microsoft.com/en-us/graph/api/calendar-list-calendarview?view=graph-rest-1.0 ; https://learn.microsoft.com/en-us/graph/delta-query-events ; https://learn.microsoft.com/en-us/graph/outlook-create-event-in-shared-delegated-calendar ; https://learn.microsoft.com/en-us/graph/api/resources/event?view=graph-rest-1.0 .
