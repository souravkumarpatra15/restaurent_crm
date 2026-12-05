# DinoviX Guest Wi-Fi - Deployment and Operations

This guide covers upgrading an existing DinoviX installation, enabling guest Wi-Fi, scheduling maintenance and installing an edge connector.

---

## 1. Prerequisites

- PHP 8.2+ with `curl`, `mbstring`, `intl`, `json` (same as the existing app).
- MySQL 8 / MariaDB 10.4+.
- The existing application must already be migrated and healthy.
- A strong `encryption.key` (32+ characters) in `.env`.
- For hardware providers: network reachability from the DinoviX server to the controller, preferably over VPN. Never expose router management ports to the internet.

---

## 2. Environment variables

Add or confirm:

```ini
# CI4 encryption key. New deployments should use this name.
encryption.key = 'change-me-to-a-long-random-secret'

# Optional: pepper mixed into connector secret hashes.
# If omitted, the encryption key is used.
wifi.connector_pepper = 'another-long-random-secret'

# Required only if you use the HTTP cron fallback instead of CLI/cron.
wifi.cron_secret = 'a-long-random-cron-secret'
```

Notes:

- `app.encryptionKey` is still accepted as a legacy fallback by `Config\Encryption`, but `encryption.key` is preferred.
- Changing the encryption key after credentials are stored makes existing ciphertext unreadable. Re-enter provider credentials after a key rotation.
- `wifi.connector_pepper` must remain stable. Changing it invalidates existing connector secret hashes; re-register connectors after rotating it.

---

## 3. Run migrations

```bash
php spark migrate
```

This applies:

- `2026-12-05-100000_CreateWifiDomain`
- `2026-12-05-101000_AddGuestWifiPlanFeature`
- `2026-12-05-102000_AddTableServiceFeedbackFields`

Verify:

```bash
php spark migrate:status
```

Expected:

- All `wifi_*` tables exist.
- `table_service_requests` exists.
- `saas_plans.allow_guest_wifi` exists and defaults to 1.
- `wifi_providers` has five rows (`voucher`, `radius`, `mikrotik`, `unifi`, `omada`).

Re-running `php spark migrate` is safe; the Wi-Fi migration uses `IF NOT EXISTS` and idempotent column guards.

### Rollback

```bash
php spark migrate:rollback --batch <batch>
```

`CreateWifiDomain::down()` drops the Wi-Fi tables and `table_service_requests` in reverse dependency order. It does **not** remove `saas_plans.allow_guest_wifi`; that column is additive and defaulted, so leaving it in place is harmless.

> Rolling back deletes all guest Wi-Fi sessions, vouchers, blocks, connector registrations and audit rows. Export anything you need first.

---

## 4. Plan and permission setup

### Plan flag

`saas_plans.allow_guest_wifi` defaults to `1`, so existing plans keep working. To sell Wi-Fi as a paid add-on, uncheck it for plans that should not include the feature:

- Super admin: `Admin\PlanController` create/edit form has a "Guest Wi-Fi" checkbox.
- Without the flag, `/admin/wifi` and the guest portal show the existing feature-locked / not-included messages. They fail closed.

### Permission

`wifi.manage` is added to the permission catalog under Setup. `branch_manager` receives it by default.

- Restaurant admins and super admins already have full access.
- To grant it to another role, edit the role matrix and enable "Guest Wi-Fi settings & sessions".
- Server-side enforcement is in `BaseController::CONTROLLER_PERMS`; hiding the sidebar is not the only protection.

---

## 5. Enable Wi-Fi for a branch

1. Sign in as restaurant admin or branch manager.
2. Open **Setup -> Guest Wi-Fi -> Settings** (`/admin/wifi/settings`).
3. Choose a provider:
   - **DinoviX Voucher** for a pilot with no router integration.
   - **RADIUS**, **MikroTik**, **UniFi** or **Omada** for controller integration.
4. Enter the branch SSID and session limits.
5. Enter provider credentials if required. Secrets are encrypted before storage; blank secret fields keep the stored value.
6. Save.
7. Use **Test connection**. A failed test is shown honestly and recorded against the credential.
8. Enable the branch and save.
9. Scan the existing table QR and confirm the Wi-Fi strip appears.

---

## 6. Maintenance scheduling

### Preferred: CLI cron

Run every 1-5 minutes:

```cron
*/5 * * * * cd /path/to/app && php spark wifi:maintenance >> writable/logs/wifi-cron.log 2>&1
```

Reconcile with controllers less often (for example every 15 minutes), because it makes network calls:

```cron
*/15 * * * * cd /path/to/app && php spark wifi:maintenance --reconcile >> writable/logs/wifi-reconcile.log 2>&1
```

### Fallback: HTTP cron

If the host has no CLI or cron:

```bash
curl -s -H "X-Cron-Secret: $WIFI_CRON_SECRET" https://app.example.com/cron/wifi
```

- Requires `wifi.cron_secret`.
- Returns `503` if the secret is not configured, `401` on a wrong secret.
- Keep the URL out of logs and rotate the secret if it leaks.

### What maintenance does

- Expires active sessions whose `expires_at` has passed, unless the branch set `auto_expire = 0`.
- With `--reconcile`, compares local active sessions with controllers that expose active sessions.
- If a controller is unreachable, sessions are left untouched and the branch is reported as unavailable.

---

## 7. Edge connector

### What is included

The server side is complete:

- Connector registration with a one-time secret.
- Revocable UID/secret authentication.
- Outbound-only heartbeat, command poll, acknowledgement and signed event ingestion.
- Signed commands, TTL, attempt ceiling and replay protection.

The connector **agent** that runs on the restaurant LAN is a separate deliverable. This repository provides the protocol and a reference flow, not a packaged binary.

### Register a connector

1. Open `/admin/wifi`.
2. In the Connectors card, enter a name and optional version.
3. Register. Copy the UID and secret immediately; the secret is shown once.
4. Store them in the connector's local configuration with restrictive file permissions.

### Reference connector loop

```text
loop every 15 seconds:
    POST /api/v1/wifi/connector/heartbeat
        headers: X-Connector-Uid, X-Connector-Secret
        body: {"version": "...", "capabilities": {...}}

    GET /api/v1/wifi/connector/commands
        for each command:
            verify HMAC-SHA256(secret, ref|type|payloadJson|expires_at)
            apply the command to the local router/controller
            POST /api/v1/wifi/connector/ack
                body: {"command_ref": "...", "status": "acked", "result": {...}}

    on accounting/health changes:
        POST /api/v1/wifi/connector/events
            body: {"event_key": "...", "event_type": "accounting",
                   "payload": "<exact JSON string>",
                   "signature": HMAC-SHA256(secret, timestamp + "." + payload),
                   "timestamp": <unix seconds>}
```

Rules:

- The connector only makes **outbound HTTPS** calls. Do not open an inbound port.
- Sign the exact payload string you send. If you send an object, the server re-encodes it with unescaped slashes before verification.
- Commands are delivered once per attempt and expire after `connectorCommandTtlSeconds` (default 300).
- Events older than `connectorEventSkewSeconds` (default 300) are rejected.

### Revoke a connector

Use **Revoke** in the dashboard. Authentication fails immediately and no new commands are delivered.

---

## 8. Post-deployment verification

- [ ] `php spark migrate:status` is clean.
- [ ] `wifi_providers` has five rows.
- [ ] Existing ordering still works from a table QR.
- [ ] The Wi-Fi strip appears only when the plan allows it and the branch is enabled.
- [ ] A voucher session reaches `active` and shows a countdown.
- [ ] An expired session becomes `expired` after the next poll or maintenance run.
- [ ] Waiter/water/bill create one request per 5 minutes and notify staff.
- [ ] Feedback stores a rating and comment.
- [ ] The dashboard shows only the signed-in branch's data.
- [ ] Test connection reports failure honestly for bad credentials.
- [ ] `php spark wifi:maintenance` runs without errors.
- [ ] Connector heartbeat and command poll work with the registered UID/secret.

---

## 9. Android and existing clients

- No Android endpoint was changed or removed.
- The new connector API lives under `/api/v1/wifi/connector/*` and does not use the staff bearer filter.
- Existing auth, permissions, POS, kitchen and reporting flows are untouched.
- The guest Wi-Fi portal and service dock are additive public routes.

---

## 10. Troubleshooting

| Symptom | Likely cause | Fix |
|---|---|---|
| `/admin/wifi` shows feature locked | Plan `allow_guest_wifi = 0` | Enable it for the plan |
| Sidebar item missing | Role lacks `wifi.manage` | Grant it in the role matrix |
| Portal says Wi-Fi is off | `wifi_settings.is_enabled = 0` | Enable the branch |
| Portal says provider handles sign-in | UniFi/Omada selected | Use the vendor portal, or select a provider with `AUTHENTICATE` |
| Test connection fails | Bad base URL, credentials, TLS or network | Check the message, fix credentials, retry |
| Sessions never expire | `auto_expire = 0` or cron not running | Enable auto-expire and schedule `wifi:maintenance` |
| Connector gets 401 | Wrong/revoked secret or rotated pepper | Re-register the connector |
| Connector commands not delivered | Expired, at attempt ceiling, or no heartbeat | Check `wifi_connector_commands.status`, re-enable the connector |
| Events rejected | Signature mismatch or clock skew | Sign the exact payload string, sync the connector clock |
| Credentials unreadable after deploy | Encryption key changed | Re-enter credentials with the current key |
