# DinoviX Smart Wi-Fi Gateway — Phase 1 Audit

**Date:** 2026-12-05
**Repository:** `restaurent_crm` (CodeIgniter 4.7 / PHP 8.2+ / MySQL 8)
**Scope:** Existing DinoviX multi-tenant restaurant SaaS, inspected before adding guest Wi-Fi.

---

## 1. Executive summary

DinoviX is a mature multi-tenant, multi-branch CodeIgniter 4 application with
QR table ordering, POS, kitchen display, staff/role management and SaaS plan
gating already in production. The table QR token is a single, opaque
`tables.qr_token` used by the public menu, order status polling and customer
UPI payment pages.

There is **no existing Wi-Fi, captive-portal, RADIUS, router, connector or
service-request module**. There is also **no waiter/water/bill call feature**
in the public menu today (only ordering, order tracking, UPI payment and a
separate restaurant-level feedback form). Those must be added without creating
a second QR system.

The existing architecture supports the requested work well:

* Strong restaurant/branch scoping already exists in controllers, models and
  filters.
* `saas_plans` already carries boolean feature gates consumed by
  `BaseController::getPlanFeature()`.
* Role permissions are centralised in `App\Libraries\Permissions` and enforced
  by `BaseController::_remap()` / `requirePermission()`.
* All schema changes use rollback-safe CI4 migrations, including a browser-based
  migration runner for shared hosting.

**Router selection remains undecided.** Therefore no provider is hardcoded in
business logic. The implementation uses a provider registry, explicit
capability reporting, and honest "unsupported" states.

---

## 2. Existing QR / table token flow

### 2.1 Token creation

`App\Controllers\Manager\TableController`

* `store()` creates `qr_token = bin2hex(random_bytes(20))` (40 hex chars).
* `generateQr($id)` rotates the token and returns
  `base_url('menu/table/' . $token)`.
* Ownership is re-checked through `tables -> branches.restaurant_id`.

### 2.2 Token consumption

`App\Controllers\Public\CustomerMenuController::getTableByToken()`

```sql
tables t
  LEFT JOIN branches b ON b.id = t.branch_id
  LEFT JOIN restaurants r ON r.id = b.restaurant_id
  LEFT JOIN saas_plans p ON p.id = r.plan_id
WHERE t.qr_token = ?
```

It returns table, branch, restaurant and plan flags. This is the single source
of truth for a scanned table QR. The public routes are:

* `GET  menu/table/{token}` — menu
* `POST menu/table/{token}/order` — place order
* `GET  menu/table/{token}/status/{order}` — order status page
* `GET  menu/table/{token}/poll/{order}` — AJAX status polling
* `GET  menu/table/{token}/pay/{order}` — customer UPI payment

The Wi-Fi portal will reuse the same token resolver semantics. **No second QR
code is generated.**

### 2.3 Existing plan gate on QR

`saas_plans.allow_online_ordering` gates menu display and ordering. Wi-Fi will
use a new, separate `saas_plans.allow_guest_wifi` flag, so ordering and Wi-Fi
can be sold independently.

---

## 3. Tenant / branch configuration

* `restaurants` — tenant root, owns `plan_id`, currency, theme, tax and
  subscription state.
* `branches` — restaurant-scoped outlets, own printers and order counters.
* `tables` — branch-scoped, own `qr_token`.
* `settings` — generic `(restaurant_id, branch_id, key)` key/value store with a
  unique constraint. Used for operational preferences.
* `saas_plans` — global plan catalogue with limits and feature booleans.

There is **no dedicated branch settings table** for network configuration. A
new `wifi_settings` table with `UNIQUE (restaurant_id, branch_id)` is the
correct fit and keeps Wi-Fi settings out of the generic settings table.

---

## 4. Authentication, authorization and subscription gates

### 4.1 Web authentication

* `AuthFilter` validates the session or a remember-me cookie.
* It republishes the role's effective permissions into `session('user_perms')`
  on every request.
* It enforces subscription state (`trial`, `active`, `suspended`, `cancelled`,
  `expired`) and destroys the session for inactive tenants.
* Super admin is blocked from POS routes.

### 4.2 Permissions

`App\Libraries\Permissions` is the single source of truth:

* `CATALOG` — module.action keys shown in the role matrix.
* `DEFAULTS` — baseline keys per system role.
* `effective()` / `allows()` — evaluation.

`BaseController::_remap()` maps controller classes to permissions and
`requirePermission()` re-checks server-side. Views use `can_access()`.

**Wi-Fi will add a `wifi.manage` permission** and register the new manager
controller in `CONTROLLER_PERMS`. Defaults: `restaurant_admin` (`*`),
`branch_manager`, and no default for cashier/waiter/kitchen.

### 4.3 Plan gates

`BaseController::getPlanFeature($feature)` joins `restaurants -> saas_plans` and
returns the boolean column. Existing gates include `allow_kitchen_display`,
`allow_upi_qr`, `allow_advanced_billing`, `allow_online_ordering`.

**Wi-Fi will add `saas_plans.allow_guest_wifi` (default 1 for existing tenants,
so migration is non-breaking).**

### 4.4 Mobile API

`ApiAuthFilter` validates bearer tokens, reloads role/permissions/tenant from
the database, enforces the same subscription gate, and populates the same
session shape. Routes live in `Config/RoutesApi.php` and are namespaced
`App\Controllers\API\V1`.

The Android app contract is **not modified**. New connector/portal endpoints are
additive and use separate paths. Existing API response envelopes are preserved.

---

## 5. Database and migration history

* 25 migrations are applied in the local database (batch 2–4), including the
  baseline schema and the SaaS plan feature pack.
* `app/Database/SQL/baseline_schema.sql` is the authoritative snapshot.
* Migrations are idempotent where practical (`fieldExists`, `createTable(...,
  true)`) and have `down()` methods.
* Shared hosting has no SSH; `super/migrate` runs `MigrationRunner::latest()`.

Conventions observed:

* `INT UNSIGNED` ids, `DATETIME` timestamps, `utf8mb4`.
* Explicit indexes and foreign keys, usually `ON DELETE CASCADE` for tenant
  data and `SET NULL` for optional actors.
* Boolean columns as `TINYINT(1)`.
* JSON columns for flexible payloads.

---

## 6. Real-time / polling infrastructure

There is **no WebSocket or queue worker**. The product uses short-interval
AJAX polling:

* customer order status: `menu/table/{token}/poll/{order}`
* POS live orders and kitchen state
* rider location/feed

Therefore the Wi-Fi portal will poll a local session-status endpoint. Provider
health and usage are refreshed on demand and cached briefly. No long-running
daemon is assumed on shared hosting.

Existing CLI commands (`PaymentReminderScheduler`,
`SubscriptionRenewalScheduler`) show the project already supports `spark`
commands for cron-driven jobs. Wi-Fi expiry/reconciliation will follow the same
pattern and also be runnable from a protected HTTP cron endpoint for shared
hosting.

---

## 7. Deployment constraints

* Shared hosting, PHP 8.2+, MySQL, no guaranteed Redis/queue/websocket.
* `.env` holds the DB and a 32-byte encryption key. `app.encryptionKey` is set,
  so CI4 `Encryption` can protect provider credentials at rest.
* Public web root is `public/`; `writable/` is writable.
* No inbound router management ports may be required. The Edge Connector is
  therefore **outbound-only** (HTTPS polling + HMAC-signed commands/events).

---

## 8. Reusable components identified

| Need | Existing component to reuse |
|---|---|
| Table QR resolution | `CustomerMenuController::getTableByToken()` semantics |
| Tenant scoping | `session('restaurant_id')`, `session('branch_id')`, join through `branches` |
| Permissions | `App\Libraries\Permissions`, `BaseController::requirePermission()` |
| Plan gate | `BaseController::getPlanFeature()` |
| Encryption | CI4 `Encryption` service (`Config\Encryption`, `.env` key) |
| HTTP client | CI4 `CURLRequest` service |
| Audit trail | `activity_logs` pattern; new `wifi_audit_logs` for Wi-Fi specifics |
| CLI jobs | existing `app/Commands/*Scheduler.php` pattern |
| Migration runner | `super/migrate` |
| UI shell | `layouts/main.php`, `admin/*` view conventions |

---

## 9. Gaps and risks

1. **No service-request module** — waiter/water/bill calls need a new table and
   endpoints. This is additive, not a duplicate of ordering.
2. **No provider can be certified without hardware.** The compatibility matrix
   must distinguish "implemented" from "hardware-tested". No provider may claim
   a successful connection that was not observed.
3. **Router management APIs must never be exposed.** Direct adapters are for
   on-prem/edge use; cloud deployments should use the Edge Connector.
4. **RADIUS accounting is asynchronous.** Session status must tolerate delayed
   or duplicate accounting records. Event handling must be idempotent.
5. **Provider capabilities differ.** Disconnect, block, usage statistics and
   health are optional. UI must show "Not supported by this provider".
6. **No network enforcement in the portal itself.** Opening a browser page does
   not join Wi-Fi. The portal authorises the guest through the provider; the
   device must still associate with the SSID / captive portal.

---

## 10. Implementation plan (phased, reviewable)

### Phase A — Domain and schema

* Provider contracts, capability enum, DTOs, registry, config.
* Migrations: Wi-Fi tables, connector tables, service requests, plan flag.
* Encryption vault for credentials.

### Phase B — Providers

* `VoucherProvider` — fully working reference (local voucher authorisation,
  honest capabilities, no router control).
* `RadiusSqlProvider` — FreeRADIUS SQL integration with table detection.
* `MikroTikProvider`, `UniFiProvider`, `OmadaProvider` — real HTTP adapters with
  explicit capability matrices and injectable HTTP clients for tests.

### Phase C — Services

* `WifiManager`: settings, eligibility, session creation, expiry,
  reconciliation, duplicate event handling, audit.
* `ConnectorService`: registration, revocable credentials, heartbeat, signed
  commands/events, timeouts/retries.
* CLI commands for expiry/reconciliation.

### Phase D — Guest portal and QR integration

* `Public\WifiPortalController` + mobile-first views.
* Wi-Fi tile and service-request buttons on the existing table QR menu.
* Polling status endpoint with provider-unavailable handling.

### Phase E — Owner dashboard and settings

* `Manager\WifiController` + responsive dashboard and branch settings.
* Disconnect/block/unblock, filters, date range, CSV export, health panel.
* Plan gate + permission + sidebar link + plan form checkbox.

### Phase F — Tests and documentation

* Contract, provider, tenant/branch isolation, auth, session, expiry, duplicate
  events, disconnect/block, router failure, connector auth, QR token, permission
  and plan-gate tests.
* Audit/architecture/ERD/API/DB/deployment/compatibility/connector/security/user
  documentation.

---

## 11. Explicit non-goals / limitations carried forward

* No claim of universal router compatibility.
* No fabricated live sessions or health.
* No automatic Wi-Fi association from a browser.
* No public exposure of router admin ports.
* No replacement of the existing auth, QR, ordering or Android API.
* Hardware certification is documented as pending for MikroTik/UniFi/Omada.
