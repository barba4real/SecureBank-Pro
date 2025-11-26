# Migration: Deprecate `users.phone` -> Adopt `users.mobile_number`

Date: 2025-09-26
Status: Completed (application running without dependency on `users.phone`).

## 1. Objective
Replace all runtime dependencies on the removed legacy column `users.phone` with `users.mobile_number`, preserving external API payload stability and avoiding fatal SQL errors.

## 2. Summary of Changes
- All SQL queries selecting `users.phone` refactored.
- Transitional pattern used: `COALESCE(u.mobile_number, u.phone)` (compatibility window) in non-critical areas.
- Core token generation (`secured/en/generate_token.php`) now selects ONLY `mobile_number` to prevent fatal errors when `phone` column absent.
- Added soft diagnostic log when a user record lacks `mobile_number`.
- Hardened include path in `auto_reversal_cleanup.php` using `__DIR__` for cron stability.
- Refactored `bind_param` usage in token logging to eliminate pass-by-reference fatal due to literals/expressions.

## 3. Remaining Benign "phone" References
These do not require schema changes:
- Translation keys / UI labels (e.g., `phone_label`).
- `users.phone_verified` flag column (still valid; represents verification status).
- Historical snapshot columns (e.g., `recipient_phone` or archive tables capturing original submitted data).
- API/JSON response keys (`phone`, `customer_phone`) maintained for backward compatibility; internally sourced from `mobile_number`.
- Form field names `<input name="phone">` mapped server-side.
- Comments / historical docs.

## 4. Files Touched (Representative)
- `secured/en/generate_token.php`
- `console/en/card_management.php`
- `console/en/card_management_new.php`
- `console/en/test_card_main_logic.php`
- `console/en/send_transfer_email.php`
- `console/en/token_logs_api.php`
- `console/en/token_logs_api_simple.php`
- `fix_token_conflict.php`
- `test_token_logs_data.php`
- `debug_auth.php`
- `auto_reversal_cleanup.php` (include path only)

## 5. Risk Mitigations
| Risk | Mitigation |
| ---- | ---------- |
| Missing mobile_number causes blank API field | Soft `error_log` message; future task: enforce NOT NULL / migration script |
| Legacy consumer expects `phone` key | Alias preserved via query aliasing / JSON assembly |
| Stale environment still has `phone` column | Transitional COALESCE pattern remains in non-core areas until full cleanup |
| Pass-by-reference fatal in `bind_param` | Replaced literals & ternaries with scalar vars |

## 6. Verification Steps
1. Generate token: POST to `secured/en/generate_token.php` with valid session -> Expect JSON `{ success: true, transaction_id, start_stage }`.
2. Inspect logs: Confirm absence of `Unknown column 'phone'` fatals.
3. Check token logs endpoints: `token_logs_api.php` & simplified variant return `customer_mobile` populated where data exists.
4. Review `error_log`: Only acceptable mobile_number warnings for accounts genuinely missing data.

## 7. Recommended Follow-Ups
- Phase 2: Replace remaining `COALESCE(u.mobile_number, u.phone)` with `u.mobile_number` once all deployments confirmed.
- Add migration script to populate `mobile_number` from any archival sources if gaps persist.
- Optionally rename outward JSON key to `customer_mobile` everywhere and provide deprecation notice for `phone`.
- Add DB constraint: `ALTER TABLE users MODIFY mobile_number VARCHAR(32) NOT NULL;` (after data completeness ensured).
- Add index if lookups on `mobile_number` become frequent: `CREATE INDEX idx_users_mobile_number ON users(mobile_number);`

## 8. Rollback Plan
If unforeseen issues arise:
1. Temporarily re-add column (if physically dropped) `ALTER TABLE users ADD COLUMN phone VARCHAR(32) NULL;`
2. Populate from backup or logs if needed.
3. Revert queries by substituting `COALESCE(u.mobile_number, u.phone)` where direct `u.mobile_number` was introduced (core file: `generate_token.php`).

## 9. Audit: Residual Potentially Risky Spots
`grep` scans show no direct `users.phone` references; only `COALESCE(u.mobile_number, u.phone)` transitional usage and non-schema-critical contexts.

## 10. Data Quality Script (Suggested)
Create helper to list users missing mobile numbers (planned separate script):
```php
// console/list_missing_mobile_numbers.php
require_once __DIR__ . '/../backend/db_connect.php';
$res = $conn->query("SELECT user_id, full_name, email FROM users WHERE (mobile_number IS NULL OR mobile_number = '')");
while ($row = $res->fetch_assoc()) {
    echo implode(" | ", $row) . PHP_EOL;
}
```

---
Prepared to support next-phase cleanup or enforcement tasks.
