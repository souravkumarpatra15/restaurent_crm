# DinoviX Guest Wi-Fi - Security

This document describes the threat model, the controls that are implemented, and the gaps that remain. It is written to be auditable: if a control is not implemented, it is listed under "Remaining gaps" rather than implied.

---

## 1. Assets

- Guest Wi-Fi sessions and the personal data attached to them (name, phone, MAC, IP, table).
- Provider credentials (router/controller/RADIUS secrets).
- Connector secrets and command/event integrity.
- Tenant isolation between restaurants and branches.
- The existing ordering, POS, auth and Android API.

---

## 2. Threat model and controls

### 2.1 Cross-tenant access (IDOR)

**Threat:** a manager or guest manipulates an ID or token to read or change another restaurant's sessions, vouchers, blocks or settings.

**Controls:**

- Every Wi-Fi table carries `restaurant_id` and, where relevant, `branch_id`.
- Every service query filters by both values from the authenticated session or the resolved QR token.
- `WifiSessionService::sessionByRef`, `disconnect`, `block`, `unblock`, `reconcile`, `stats` and `handleAccountingEvent` all scope by restaurant and branch.
- `VoucherService::validate`, `consume`, `revoke` and `listForBranch` are branch-scoped.
- `ConnectorService::revoke`, `acknowledge` and command delivery are scoped by connector and tenant.
- `Manager\WifiController` reads `session('restaurant_id')` and `session('branch_id')`; it never accepts them from the request.
- Tests cover cross-tenant and cross-branch lookups, stats, vouchers and blocks.

### 2.2 Unauthorised dashboard access

**Threat:** a staff member without Wi-Fi rights, or an unauthenticated user, reaches the dashboard.

**Controls:**

- Routes are inside the `admin` group with `auth:restaurant_admin,branch_manager,super_admin`.
- `BaseController::CONTROLLER_PERMS` maps `Manager\WifiController` to `wifi.manage`, enforced in `_remap()` before any action.
- The sidebar link is hidden without the permission, but the server check is authoritative.
- The plan gate (`allow_guest_wifi`) is checked in `index`, `settings` and `saveSettings`, and fails closed.

### 2.3 CSRF

**Threat:** a malicious site submits a state-changing request as a signed-in manager or guest.

**Controls:**

- Global CSRF is enabled.
- The only existing exemptions are the pre-existing public/payment/API/cron paths.
- Wi-Fi dashboard actions are CSRF protected.
- Public portal authenticate/disconnect and table service routes are CSRF protected (the service route inherits the existing `menu/table*` exemption).
- Connector routes are under `api/*`, which is exempt by design; they use HMAC/secret authentication instead.

### 2.4 Credential disclosure

**Threat:** database or backup exposure reveals router/controller credentials.

**Controls:**

- `CredentialVault` encrypts a JSON payload with the CI4 Encrypter (AES-256-CTR by default) and stores base64 ciphertext in `wifi_credentials.credentials_encrypted`.
- Plaintext is never written to the database.
- `Config\Encryption` accepts `encryption.key`, with `app.encryptionKey` as a legacy fallback.
- The dashboard never renders stored secrets back to the browser. Blank secret fields keep the existing value.
- Credential decryption failures are logged without the ciphertext or plaintext.
- Tests assert that the ciphertext does not contain the secret or username.

**Operational requirements:**

- Keep `encryption.key` out of source control.
- Rotate the key only with a planned re-entry of credentials.
- Restrict database and backup access.

### 2.5 Connector impersonation and replay

**Threat:** an attacker forges connector calls, replays events, or acknowledges another connector's command.

**Controls:**

- Registration returns a random 32-byte secret once; only a peppered HMAC-SHA256 hash is stored for authentication.
- The secret is also stored encrypted for command signing.
- `authenticate()` compares hashes with `hash_equals`.
- Revocation sets `status = revoked`; authentication fails immediately.
- Commands are signed: `HMAC-SHA256(secret, ref|type|payload|expires_at)`.
- Commands have a TTL, an attempt ceiling and a delivered state.
- Events are signed: `HMAC-SHA256(secret, timestamp + "." + payload)`.
- Events outside `connectorEventSkewSeconds` are rejected.
- `event_key` is unique, so replays are reported as duplicates without side effects.
- A connector can only acknowledge its own commands.
- Tests cover wrong secrets, revoked connectors, replay, stale timestamps, cross-connector acks, expired commands and attempt ceilings.

### 2.6 Router exposure

**Threat:** an attacker reaches a router management interface through DinoviX.

**Controls:**

- DinoviX never opens an inbound router port.
- The edge connector only makes outbound HTTPS calls.
- Provider `base_url` values are configured by an authenticated manager, not by guests.
- The portal never proxies arbitrary URLs or returns router responses to the guest.
- Deployment guidance requires VPN/private connectivity for controllers.

### 2.7 False "connected" claims

**Threat:** the product tells a guest they are online when they are not, or shows fabricated dashboard numbers.

**Controls:**

- `GuestAuthResult.networkEnforced` is explicit. The voucher and RADIUS providers set it false.
- The portal and status page say "authorised" and instruct the guest to join the SSID and complete the captive portal if prompted.
- Provider capabilities are computed at runtime; unsupported operations return `unsupported`, not success.
- An unreachable controller during reconciliation leaves sessions active and returns `controller_unavailable`.
- Dashboard statistics are computed from real rows only.
- Tests assert that a failed provider does not create an active session and that reconciliation does not close sessions when the controller is down.

### 2.8 Session and voucher abuse

**Threat:** a guest reuses a voucher, exceeds limits, or keeps an expired session alive.

**Controls:**

- Voucher consumption is a single conditional `UPDATE ... WHERE used_count < max_uses AND is_active = 1`; the loser of a race is rejected.
- Voucher codes are stored as SHA-256 hashes for lookup and encrypted for reprint.
- Expiry is applied on every status poll and by maintenance.
- Capacity, per-device limit, reconnection policy and daily time limit are enforced in `eligibility()` for known MACs.
- Blocks are branch-scoped and can be unblocked by staff.
- The status page polls; it cannot extend `expires_at`.

### 2.9 Injection and XSS

**Threat:** malicious input reaches SQL or HTML.

**Controls:**

- Database access uses the query builder and bound parameters. The only raw SQL uses placeholders.
- Provider table names and username prefixes are whitelisted with regexes before use.
- Views escape output with CI4's default escaping.
- CSV export writes plain values through `fputcsv`.
- Input lengths are clamped (`mb_substr`) for notes, comments, reasons and names.

### 2.10 Cron abuse

**Threat:** an attacker triggers maintenance repeatedly.

**Controls:**

- `/cron/wifi` refuses to run unless `wifi.cron_secret` is configured.
- The secret is compared with `hash_equals`.
- Wrong/missing secret returns `401`; unconfigured returns `503`.
- Prefer CLI cron, which is not web-reachable.

### 2.11 PII minimisation

**Threat:** unnecessary personal data is collected.

**Controls:**

- Guest name and phone are optional.
- MAC is optional and only used when available. The portal does not require it.
- IP is recorded from the request for audit and session context.
- Feedback rating/comment are optional except the rating on the feedback form.
- Retention guidance is documented in [WIFI_DATABASE.md](WIFI_DATABASE.md).

---

## 3. Remaining gaps and recommendations

These are known limitations, not hidden behaviour:

1. **No rate limiting / CAPTCHA on the public portal or service dock.** A script can create failed sessions or spam service requests (subject to the 5-minute de-duplication). Add per-IP throttling or a CAPTCHA if abuse appears.
2. **MAC addresses are spoofable.** MAC-based limits and blocks are a deterrent, not strong identity. Do not treat MAC as authentication.
3. **Provider adapters are not hardware-certified.** UniFi, Omada and MikroTik are implemented against documented APIs but must be validated on the target firmware.
4. **The connector agent is not packaged here.** The server protocol is complete; the LAN agent must be built and hardened separately (secure secret storage, TLS pinning, least-privilege router account).
5. **Audit logs are append-only by convention, not by database permission.** A DBA can alter them. Use database grants or an external log sink if tamper evidence is required.
6. **No automatic key rotation.** Rotating `encryption.key` requires re-entering credentials. Plan for it.
7. **`verify_tls` defaults to false** for hardware providers to support self-signed controller certificates. Enable it in production and install a trusted certificate where possible.
8. **No centralised alerting** on repeated provider failures or connector silence. The dashboard shows health; wire it into your monitoring if needed.
9. **Plan gate is per restaurant**, not per branch. A restaurant plan enables Wi-Fi; individual branches still choose whether to turn it on.
10. **Public status endpoint reveals session status to anyone with the session ref.** The ref is random (128 bits) and only shared with the guest's browser, but treat it as a bearer token.

---

## 4. Security checklist for go-live

- [ ] `encryption.key` is strong, unique and not committed.
- [ ] `wifi.connector_pepper` is set and stable.
- [ ] `wifi.cron_secret` is set if using HTTP cron.
- [ ] HTTPS is enforced for the whole app.
- [ ] Router/controller access is private (VPN or LAN), not public.
- [ ] Provider `verify_tls` is enabled where certificates allow.
- [ ] Only the intended roles have `wifi.manage`.
- [ ] Plans without Wi-Fi have `allow_guest_wifi = 0`.
- [ ] Database and backup access is restricted.
- [ ] Logs do not contain secrets or voucher plaintext.
- [ ] A retention/archival job is scheduled.
- [ ] Connector secrets are stored with restrictive permissions.
