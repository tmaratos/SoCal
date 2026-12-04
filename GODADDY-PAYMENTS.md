# GoDaddy Payments — existing Smart Terminal connection
Status: development preparation only. No live payment routes, credentials, merchant authorization or terminal pairing are enabled. Public GitHub Pages and local synthetic demo cannot charge cards.

## One-time setup on the shop computer
1. Confirm terminal model (Duo, Flex or Pro), power/network and printed serial number. Confirm it belongs to SoCal's active GoDaddy Payments store.
2. Sign in as the merchant owner. Obtain the store UUID and a personal access token for commerce.store:read, commerce.payment-request:read/write and commerce.transaction:read as needed. For discovery alone, use only commerce.store:read. Keep the token in an OS-protected secret store; inject it into the private local process, never a browser, workbook, public repo, chat or log. Verify API eligibility and fees with GoDaddy.
3. On a current patched PHP installation with cURL, supply GODADDY_STORE_ID and GODADDY_PAT to the private process; run php local-backend/godaddy-payments.php discover. This is a read-only command. Match the returned ACTIVATED terminal to the physical serial number. Save its deviceId in private machine configuration. Do not substitute the acquirer's MID/TID. Do not send payment requests without a selected device.
4. The eventual authenticated local payment worker must use the same selected store and terminal, and a durable, verified local payment intent before sending anything. The PHP file includes a pure sale-body builder and a strict response validator, but deliberately has no live POST route. Do not enable live payments until the merchant authorizes the production implementation and acceptance tests pass.

## Production lifecycle
Use Commerce API v1 Payment Requests: POST /stores/{storeId}/payment-requests with bearer PAT, new X-Request-Id per attempt, persistent client-generated paymentRequestId UUID, type SALE, deviceId, USD minor-unit amount and CUSTOM invoice reference. Amount already includes applicable tax; do not add it again. Do not post card data. Persist invoice ID, requested cents, request UUID, selected store/device and request status atomically before dispatch. Use a unique request per intended collection, lock invoice against competing pending collections. Poll GET /stores/{storeId}/payment-requests/{paymentRequestId} at an appropriate interval (~5 seconds initially, backoff later). The API returns 202 before payment is complete. Only COMPLETED or FAILED are final; queued requests may remain live for days and cannot be canceled via this API. Never create a second charge after a timeout. On ambiguous create, query by original ID, retry with the same paymentRequestId and a new X-Request-Id. Retain pending state through power loss; resume reconciliation after restart. No public callback or tunnel needed for polling.

A completed request is not by itself the ledger posting authority: retrieve its associated transaction records via Commerce API v2 GET /stores/{storeId}/transactions/{transactionId}; verify merchant/store, successful captured sale, actual paid amount, currency, transaction IDs, and absence of unexpected duplicate/split tender or refund adjustments. Confirm exact sum matches intent; handle discrepancies in a review queue. Store only allowlisted payment metadata, never raw transaction JSON or fundingSource. Use transaction ID uniqueness to prevent double posting; update invoice and ledger in one durable operation. Refunds and voids require separate approved requests, permissions and accounting; online hosted checkout is a separate future integration. Offline cash/check recording is possible; terminal requests require connectivity. Do not expose real payments through the static site.

## Demo and workbook
The existing Payments worksheet holds synthetic cash/check/card records and pending/posted/void terminal attempts. The demo snapshot preserves request state and request ID. Opening legacy synthetic deposits are migrated into the ledger; invoice balance is based on posted records. No workbook schema migration is needed for this development update. Production should use a dedicated durable payment-intent store with unique request/transaction keys and audit entries, not rely on free-text notes alone.

## Release checks
- Discover the exact terminal read-only; prove the token has only required scopes.
- Test with a merchant-authorized test environment or explicitly authorized low-value test transaction, never a surprise charge.
- Test partial/full payment, taxes already included, decline, disconnect, timeout, duplicate clicks, repeated provider responses, lost response, process restart, Excel lock and failed write.
- Reconcile unknown queued requests and transaction mismatches; never mark paid on 202 or timeout. Validate split tender, refund and settlement handling before enabling them.
- Verify receipts and local workbook totals; prove no PAN/CVV, raw transaction response or secret is logged/stored. Verify cloud-hosted public demo has no live route or credentials.
- Production launch remains blocked pending local authenticated API, durable outbox/ledger, transaction-verification worker, security review and target-PC tests.

Official references:
https://developer.godaddy.com/en/docs/api-users/commerce/accept-payments/before-you-start
https://developer.godaddy.com/en/docs/api-users/commerce/accept-payments/in-person-payments/connect-terminal
https://developer.godaddy.com/en/docs/api-users/commerce/accept-payments/in-person-payments/charge-a-card
https://developer.godaddy.com/en/docs/references/rest/transactions/get-transaction-by-id
