# DinoviX Guest Wi-Fi - Architecture

**Status:** Implemented foundation (see [WIFI_AUDIT.md](WIFI_AUDIT.md) for the pre-change audit)
**Applies to:** DinoviX restaurant SaaS (CodeIgniter 4, MySQL 8)
**Scope:** Multi-restaurant, multi-branch guest Wi-Fi that reuses the existing table QR.

---

## 1. Design goals

1. **One QR code.** The existing `tables.qr_token` powers ordering, order tracking, UPI payment, guest Wi-Fi and the waiter/water/bill/feedback dock. There is no second QR system.
2. **Vendor neutral.** Business services never branch on a router brand. Providers are selected by `wifi_settings.provider_code` through a config registry.
3. **Honest capabilities.** A provider reports exactly what it can do. The portal and dashboard render unsupported operations as unsupported instead of pretending success.
4. **Never fake a network join.** The web portal authorises a guest record. It explicitly tells the guest to associate with the SSID and, when required, finish the network's own captive portal.
5. **Tenant and branch isolation.** Every tenant-owned row carries `restaurant_id`; branch-owned rows also carry `branch_id`. Every read and write is scoped.
6. **No inbound router exposure.** The DinoviX Edge Connector only makes outbound HTTPS calls. Router management ports are never opened to the internet.
7. **Additive and reversible.** All changes are new tables, new routes, new services and one defaulted plan column. Existing ordering, POS, auth and Android API behaviour is untouched.

---

## 2. Layered architecture

```
Guest browser (table QR)
        |
        v
Public controllers ............ WifiPortalController, TableServiceController
        |
        v
Orchestration services ........ WifiSessionService, VoucherService,
        |                       WifiSettingsService, ConnectorService,
        |                       WifiPlanGate, WifiTableResolver, WifiAudit
        v
Provider registry ............. Config\Wifi + ProviderRegistry
        |
        v
Provider adapters ............. VoucherProvider (local reference)
        |                       RadiusSqlProvider (SQL)
        |                       MikroTikProvider, UniFiProvider, OmadaProvider (HTTP)
        v
External systems .............. RADIUS SQL schema, router/controller REST API,
                                or nothing (voucher reference)
```

Owner dashboard:

```
/admin/wifi, /admin/wifi/settings
        |
        v
Manager\WifiController -> same orchestration services
```

Edge connector:

```
DinoviX Edge Connector (on the restaurant LAN)
        |  outbound HTTPS only
        v
/api/v1/wifi/connector/heartbeat | commands | ack | events
        |
        v
ConnectorService -> wifi_connector_* tables -> WifiSessionService
```

---

## 3. Entity relationship diagram

```mermaid
erDiagram
    SAAS_PLANS ||--o{ RESTAURANTS : "plan_id"
    RESTAURANTS ||--o{ BRANCHES : "restaurant_id"
    BRANCHES ||--o{ TABLES : "branch_id"
    RESTAURANTS ||--o{ USERS : "restaurant_id"

    RESTAURANTS ||--o{ WIFI_SETTINGS : "restaurant_id"
    BRANCHES ||--o{ WIFI_SETTINGS : "branch_id"
    RESTAURANTS ||--o{ WIFI_CREDENTIALS : "restaurant_id"
    BRANCHES ||--o{ WIFI_CREDENTIALS : "branch_id"
    RESTAURANTS ||--o{ WIFI_ACCESS_POLICIES : "restaurant_id"
    BRANCHES ||--o{ WIFI_ACCESS_POLICIES : "branch_id"
    RESTAURANTS ||--o{ WIFI_VOUCHERS : "restaurant_id"
    BRANCHES ||--o{ WIFI_VOUCHERS : "branch_id"

    RESTAURANTS ||--o{ WIFI_ACCESS_SESSIONS : "restaurant_id"
    BRANCHES ||--o{ WIFI_ACCESS_SESSIONS : "branch_id"
    TABLES ||--o{ WIFI_ACCESS_SESSIONS : "table_id"
    WIFI_ACCESS_SESSIONS ||--o{ WIFI_SESSION_EVENTS : "session_id"
    WIFI_ACCESS_SESSIONS ||--o{ WIFI_USAGE_LOGS : "session_id"

    RESTAURANTS ||--o{ WIFI_BLOCKED_DEVICES : "restaurant_id"
    BRANCHES ||--o{ WIFI_BLOCKED_DEVICES : "branch_id"

    RESTAURANTS ||--o{ WIFI_CONNECTOR_DEVICES : "restaurant_id"
    BRANCHES ||--o{ WIFI_CONNECTOR_DEVICES : "branch_id"
    WIFI_CONNECTOR_DEVICES ||--o{ WIFI_CONNECTOR_COMMANDS : "connector_id"
    WIFI_CONNECTOR_DEVICES ||--o{ WIFI_CONNECTOR_EVENTS : "connector_id"

    RESTAURANTS ||--o{ WIFI_AUDIT_LOGS : "restaurant_id"
    BRANCHES ||--o{ WIFI_AUDIT_LOGS : "branch_id"

    RESTAURANTS ||--o{ TABLE_SERVICE_REQUESTS : "restaurant_id"
    BRANCHES ||--o{ TABLE_SERVICE_REQUESTS : "branch_id"
    TABLES ||--o{ TABLE_SERVICE_REQUESTS : "table_id"
```

`wifi_providers` is a global catalogue (no tenant FK). See [WIFI_DATABASE.md](WIFI_DATABASE.md) for every column, index and constraint.

---

## 4. Request flows

### 4.1 Guest opens Wi-Fi from the table QR

1. Guest scans the existing table QR and lands on `GET /menu/table/{qr_token}`.
2. When the plan allows guest Wi-Fi, the menu shows a Wi-Fi strip linking to `GET /wifi/table/{qr_token}`.
3. `WifiPortalController::index` resolves the token with `WifiTableResolver`, checks:
   - the token exists and the table is active,
   - `saas_plans.allow_guest_wifi = 1`,
   - the branch Wi-Fi settings are enabled.
4. It asks the provider for capabilities and computes eligibility (capacity, blocks, limits).
5. If the browser already holds an active session ref for that branch, it redirects to the status page.
6. Otherwise it renders `public/wifi_portal.php`.

### 4.2 Guest submits the portal

1. `POST /wifi/table/{qr_token}/authenticate` (CSRF protected).
2. Consent is required.
3. For `voucher`/`radius` auth the voucher is validated against the same restaurant and branch.
4. `WifiSessionService::startSession` inserts a `pending` session, calls the provider, then:
   - on provider failure: marks `failed`, records an event and returns no active session,
   - on success: consumes the voucher atomically, marks `active`, sets `started_at` / `expires_at`, records `session.started`.
5. The guest is redirected to `GET /wifi/table/{qr_token}/session/{session_ref}`.

### 4.3 Guest status polling

- `GET /wifi/table/{qr_token}/session/{session_ref}/status` returns JSON:
  - `status`, `remaining_seconds`, `expires_at`, `server_time`,
  - `controller` health and `controller_state`,
  - a `network_note` that never claims the device joined the network.
- Expiry is applied on read via `expireDue`, so a browser poll cannot keep an expired session "active".
- The status page polls every `Config\Wifi::$sessionPollSeconds` (default 15s).

### 4.4 Waiter / water / bill / feedback

- `POST /menu/table/{qr_token}/service` with `type` in `waiter|water|bill|feedback`.
- Non-feedback requests are de-duplicated per table/type for 5 minutes.
- Feedback stores `rating` (1-5) and `comment`, and is completed immediately.
- Staff in scope receive a `notifications` row. The owner dashboard lists open requests and can acknowledge, complete or cancel them.

### 4.5 Owner dashboard

- `/admin/wifi` shows live sessions, usage, blocked devices, vouchers, service requests and connectors.
- `/admin/wifi/settings` edits branch settings and provider credentials.
- Every action is scoped by `session('restaurant_id')` and `session('branch_id')`, and requires `wifi.manage`.
- Plan-gated: without `allow_guest_wifi` the controller renders the existing `feature_locked` view.

### 4.6 Edge connector

1. Owner registers a connector in the dashboard. The server returns a UID and a one-time secret.
2. Connector calls `POST /api/v1/wifi/connector/heartbeat` with `X-Connector-Uid` and `X-Connector-Secret`.
3. Connector polls `GET /api/v1/wifi/connector/commands`. Each command is delivered once, signed, TTL-bound and attempt-capped.
4. Connector acknowledges with `POST /api/v1/wifi/connector/ack`.
5. Connector pushes accounting/health events to `POST /api/v1/wifi/connector/events`, signed with `HMAC-SHA256(timestamp + "." + payload)`.

---

## 5. Session state model

```
                 provider accepts
   pending  ------------------------>  active
      |                                  |
      | provider fails                   | duration reached (auto_expire)
      v                                  v
   failed                            expired
                                         |
                                         | staff disconnect
                                         v
                                   disconnected

   active --staff block--> blocked
```

`unavailable` exists in the schema for connector/provider states that must not be confused with a real disconnect.

Rules:

- A provider failure **must not** create an `active` session.
- An unreachable controller during reconciliation leaves local sessions untouched and returns `controller_unavailable`.
- Accounting events are idempotent on `event_key`; usage snapshots are unique on `(session_id, recorded_at)`.

---

## 6. Provider model

Every adapter implements `WifiProviderInterface`:

- `getProviderCapabilities(): ProviderCapabilities`
- `testConnection(): ControllerHealth`
- `getControllerHealth(): ControllerHealth`
- `authenticateGuest(GuestAuthRequest): GuestAuthResult`
- `disconnectDevice(string $sessionRef): OperationResult`
- `blockDevice(string $mac, string $reason): OperationResult`
- `unblockDevice(string $mac): OperationResult`
- `getActiveSessions(): WifiSession[]`
- `getSessionDetails(string $sessionRef): ?WifiSession`
- `getUsageStatistics(string $from, string $to): UsageStatistics`

Capabilities are enum values (`WifiCapability`). `ProviderCapabilities` also reports `controllerIntegration` and free-text `notes`, so the UI can say "local authorisation only" without hiding the truth.

Registration is one config entry plus one class:

```php
// app/Config/Wifi.php
'myvendor' => [
    'label'                => 'My Vendor Controller',
    'class'                => \App\Libraries\Wifi\Providers\MyVendorProvider::class,
    'requires_credentials' => true,
],
```

No controller or service needs to change.

---

## 7. Configuration

`app/Config/Wifi.php`:

| Setting | Default | Meaning |
|---|---|---|
| `defaultProvider` | `voucher` | Provider used when a branch has none selected |
| `providers` | 5 entries | Code => label/class/requires_credentials |
| `sessionPollSeconds` | `15` | Guest status poll interval |
| `healthCacheSeconds` | `60` | Controller health cache |
| `connectorCommandTtlSeconds` | `300` | Command delivery window |
| `connectorCommandMaxAttempts` | `5` | Delivery attempt ceiling |
| `connectorHeartbeatGraceSeconds` | `180` | Offline threshold |
| `connectorEventSkewSeconds` | `300` | Accepted signed-event clock skew |
| `connectorSecretEnv` | `wifi.connector_pepper` | Env var mixed into secret hashes |

---

## 8. Why polling, not websockets or queues

The existing application uses request/response and a cron-driven maintenance command. Guest Wi-Fi follows the same operational model:

- The browser polls a small JSON endpoint.
- `php spark wifi:maintenance` (or the secret-gated `/cron/wifi`) expires sessions and optionally reconciles.
- The connector polls commands.

This keeps deployment compatible with ordinary shared/VPS hosting and avoids introducing Redis, a queue worker or a websocket service just for Wi-Fi.

---

## 9. Related documents

- [WIFI_DATABASE.md](WIFI_DATABASE.md) - schema, indexes, retention
- [WIFI_API.md](WIFI_API.md) - public, dashboard and connector contracts
- [WIFI_PROVIDERS.md](WIFI_PROVIDERS.md) - capability matrix and per-provider setup
- [WIFI_DEPLOYMENT.md](WIFI_DEPLOYMENT.md) - migration, env, cron and connector install
- [WIFI_SECURITY.md](WIFI_SECURITY.md) - threat model and controls
- [WIFI_USER_GUIDE.md](WIFI_USER_GUIDE.md) - owner and guest instructions
