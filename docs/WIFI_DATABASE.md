# DinoviX Guest Wi-Fi - Database Reference

**Migrations**

| Version | File | Purpose |
|---|---|---|
| `2026-12-05-100000` | `CreateWifiDomain` | All Wi-Fi tables, `table_service_requests`, provider seed rows |
| `2026-12-05-101000` | `AddGuestWifiPlanFeature` | Adds `saas_plans.allow_guest_wifi` (default 1) |
| `2026-12-05-102000` | `AddTableServiceFeedbackFields` | Idempotent `rating` / `comment` guard |

All Wi-Fi tables are created with `IF NOT EXISTS` semantics (`createTable(..., true)`) and the migrations are safe to re-run. `down()` drops tables in reverse dependency order.

Every tenant-owned table has `restaurant_id` and `branch_id` foreign keys with `ON DELETE CASCADE`. Deleting a restaurant removes all of its Wi-Fi data.

---

## 1. `wifi_providers` (global catalogue)

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED PK | |
| `code` | VARCHAR(50) UNIQUE | `voucher`, `radius`, `mikrotik`, `unifi`, `omada` |
| `name` | VARCHAR(100) | Human label |
| `driver` | VARCHAR(150) | Fully-qualified adapter class |
| `is_enabled` | TINYINT(1) | Catalogue visibility |
| `capabilities_json` | JSON NULL | Optional cached report |
| `created_at`, `updated_at` | DATETIME NULL | |

Seeded with five rows. Capabilities are computed by each driver at runtime, so this table records availability only. It has no tenant FK.

---

## 2. `wifi_settings` (one row per branch)

Unique key: `(restaurant_id, branch_id)`.

| Column | Type | Default | Notes |
|---|---|---|---|
| `id` | INT UNSIGNED PK | | |
| `restaurant_id` | INT UNSIGNED FK | | `restaurants.id`, cascade |
| `branch_id` | INT UNSIGNED FK | | `branches.id`, cascade |
| `is_enabled` | TINYINT(1) | 0 | Master switch for the branch |
| `ssid` | VARCHAR(100) NULL | | Guest SSID shown to guests |
| `provider_code` | VARCHAR(50) NULL | `voucher` | Registry key |
| `session_duration_min` | INT | 60 | Clamped 1-1440 |
| `max_concurrent_connections` | INT | 50 | Clamped 1-10000 |
| `per_device_limit` | INT | 1 | Clamped 1-20 |
| `reconnection_policy` | ENUM(`allow`,`deny`,`limited`) | `limited` | |
| `speed_limit_down_kbps` | INT NULL | | Advisory; provider must support it |
| `speed_limit_up_kbps` | INT NULL | | Advisory |
| `daily_time_limit_min` | INT NULL | | Enforced for known MACs |
| `auth_type` | ENUM(`voucher`,`radius`,`click_through`,`provider_managed`) | `voucher` | |
| `voucher_policy` | ENUM(`one_time`,`multi_use`,`time_limited`) | `one_time` | |
| `terms_text` | TEXT NULL | | Guest consent copy |
| `privacy_text` | TEXT NULL | | Guest privacy copy |
| `auto_expire` | TINYINT(1) | 1 | When 0, `expireDue` leaves sessions active |
| `created_at`, `updated_at` | DATETIME NULL | | |

`WifiSettingsService::get()` merges these rows over `WifiSettingsService::DEFAULTS`, so a branch without a row still behaves predictably.

---

## 3. `wifi_credentials`

Unique key: `(branch_id, provider_code, label)`.

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED PK | |
| `restaurant_id`, `branch_id` | INT UNSIGNED FK | Cascade |
| `provider_code` | VARCHAR(50) | |
| `label` | VARCHAR(100) | Default `default` |
| `credentials_encrypted` | TEXT | Base64-wrapped CI4 ciphertext of a JSON object |
| `is_active` | TINYINT(1) | |
| `last_tested_at` | DATETIME NULL | |
| `last_test_status` | ENUM(`unknown`,`ok`,`failed`) | |
| `last_test_message` | VARCHAR(255) NULL | |
| `created_at`, `updated_at` | DATETIME NULL | |

Plaintext credentials are never stored. See [WIFI_SECURITY.md](WIFI_SECURITY.md).

---

## 4. `wifi_access_policies`

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED PK | |
| `restaurant_id`, `branch_id` | INT UNSIGNED FK | Cascade |
| `name` | VARCHAR(100) | |
| `policy_type` | ENUM(`speed`,`time`,`device`,`access`) | |
| `rules_json` | JSON NULL | Policy-specific rules |
| `is_active` | TINYINT(1) | |
| `priority` | INT | Lower = evaluated first by consumers |
| `created_at`, `updated_at` | DATETIME NULL | |

Index: `(branch_id, is_active)`. This table is the extension point for future per-policy enforcement; the current UI writes branch-level settings directly.

---

## 5. `wifi_vouchers`

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED PK | |
| `restaurant_id`, `branch_id` | INT UNSIGNED FK | Cascade |
| `code_hash` | CHAR(64) UNIQUE | SHA-256 of upper-cased code |
| `code_prefix` | VARCHAR(12) NULL | First 8 chars for display |
| `code_encrypted` | TEXT NULL | Encrypted plaintext for reprint |
| `max_uses` | INT | Default 1 |
| `used_count` | INT | Default 0 |
| `duration_min` | INT NULL | Optional per-voucher duration |
| `data_limit_mb` | INT NULL | Optional |
| `expires_at` | DATETIME NULL | |
| `is_active` | TINYINT(1) | |
| `created_by` | INT UNSIGNED FK NULL | `users.id`, `SET NULL` |
| `created_at`, `updated_at` | DATETIME NULL | |

Index: `(branch_id, is_active)`.

Code format: `DNX-XXXX-XXXX`, alphabet `ABCDEFGHJKLMNPQRSTUVWXYZ23456789` (no ambiguous 0/O/1/I). Consumption is a single conditional `UPDATE ... WHERE used_count < max_uses AND is_active = 1`, so two concurrent redemptions cannot both succeed.

---

## 6. `wifi_access_sessions`

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED PK | |
| `restaurant_id`, `branch_id` | INT UNSIGNED FK | Cascade |
| `table_id` | INT UNSIGNED FK NULL | `tables.id`, `SET NULL` |
| `provider_code` | VARCHAR(50) | |
| `credential_id` | INT UNSIGNED NULL | Reserved |
| `session_ref` | VARCHAR(64) UNIQUE | `wfs_` + 32 hex chars |
| `provider_session_id` | VARCHAR(191) NULL | Controller-side identifier |
| `device_mac` | VARCHAR(32) NULL | Normalised `aa:bb:cc:dd:ee:ff` |
| `device_ip` | VARCHAR(45) NULL | |
| `device_name` | VARCHAR(150) NULL | |
| `guest_name`, `guest_phone` | VARCHAR | Optional |
| `auth_method` | VARCHAR(30) | Copied from settings |
| `status` | ENUM(`pending`,`active`,`expired`,`disconnected`,`blocked`,`failed`,`unavailable`) | |
| `started_at`, `expires_at`, `ended_at`, `last_seen_at` | DATETIME NULL | |
| `bytes_in`, `bytes_out` | BIGINT UNSIGNED | Default 0 |
| `disconnect_reason` | VARCHAR(255) NULL | |
| `created_at`, `updated_at` | DATETIME NULL | |

Indexes: `(branch_id, status)`, `(restaurant_id, created_at)`, `device_mac`, `expires_at`.

`unavailable` is used when a controller state must be represented without claiming a disconnect. The normal failure path for a provider error is `failed`, and it never becomes `active`.

---

## 7. `wifi_session_events`

Append-only, idempotent event log.

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED PK | |
| `restaurant_id`, `branch_id` | INT UNSIGNED FK | Cascade |
| `session_id` | INT UNSIGNED FK NULL | `wifi_access_sessions.id`, `SET NULL` |
| `event_key` | VARCHAR(191) UNIQUE | Idempotency key |
| `event_type` | VARCHAR(50) | `session.started`, `session.expired`, `session.failed`, etc. |
| `source` | VARCHAR(30) | `dinovix` or `provider` |
| `payload_json` | JSON NULL | |
| `processed_at` | DATETIME NULL | |
| `created_at` | DATETIME NULL | |

Index: `(branch_id, event_type)`.

`WifiSessionService::recordEvent()` uses `INSERT IGNORE`; `affectedRows() === 1` means the event was fresh.

---

## 8. `wifi_blocked_devices`

Unique key: `(branch_id, device_mac)`.

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED PK | |
| `restaurant_id`, `branch_id` | INT UNSIGNED FK | Cascade |
| `device_mac` | VARCHAR(32) | Normalised |
| `device_name` | VARCHAR(150) NULL | |
| `reason` | VARCHAR(255) NULL | |
| `blocked_by` | INT UNSIGNED FK NULL | `users.id`, `SET NULL` |
| `blocked_at`, `unblocked_at` | DATETIME NULL | |
| `is_active` | TINYINT(1) | |
| `created_at`, `updated_at` | DATETIME NULL | |

Index: `(branch_id, is_active)`. A block is branch-scoped, so the same MAC can still be allowed at another branch.

---

## 9. `wifi_usage_logs`

Accounting snapshots used for reporting and reconciliation.

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED PK | |
| `restaurant_id`, `branch_id` | INT UNSIGNED FK | Cascade |
| `session_id` | INT UNSIGNED FK | `wifi_access_sessions.id`, cascade |
| `recorded_at` | DATETIME | |
| `bytes_in`, `bytes_out` | BIGINT UNSIGNED | |
| `duration_seconds` | INT UNSIGNED | |
| `source` | ENUM(`accounting`,`poll`,`manual`) | |
| `created_at` | DATETIME NULL | |

Unique key: `(session_id, recorded_at)`. Index: `(branch_id, recorded_at)`.

Combined with the `event_key` uniqueness, a connector can safely retry an accounting POST.

---

## 10. `wifi_connector_devices`

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED PK | |
| `restaurant_id`, `branch_id` | INT UNSIGNED FK | Cascade |
| `name` | VARCHAR(150) | |
| `connector_uid` | VARCHAR(64) UNIQUE | `conn_` + 20 hex chars |
| `secret_hash` | VARCHAR(255) | HMAC-SHA256 of secret with server pepper |
| `secret_encrypted` | TEXT NULL | Encrypted secret for command signing |
| `version` | VARCHAR(30) NULL | Last reported connector version |
| `status` | ENUM(`pending`,`active`,`revoked`) | |
| `capabilities_json` | JSON NULL | Last heartbeat capabilities |
| `last_heartbeat_at` | DATETIME NULL | |
| `last_ip` | VARCHAR(45) NULL | |
| `created_at`, `updated_at`, `revoked_at` | DATETIME NULL | |

Index: `(branch_id, status)`.

The secret is shown once at registration. Authentication compares `hash_equals(secret_hash, HMAC(secret, pepper))`. Revocation sets `status = revoked`, which makes `authenticate()` return null immediately.

---

## 11. `wifi_connector_commands`

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED PK | |
| `connector_id` | INT UNSIGNED FK | `wifi_connector_devices.id`, cascade |
| `restaurant_id`, `branch_id` | INT UNSIGNED FK | Cascade |
| `command_ref` | VARCHAR(64) UNIQUE | `cmd_` + 24 hex chars |
| `type` | VARCHAR(50) | e.g. `block_device`, `disconnect_device` |
| `payload_json` | JSON NULL | |
| `status` | ENUM(`queued`,`delivered`,`acked`,`failed`,`expired`) | |
| `attempts` | INT | Default 0 |
| `available_at`, `expires_at` | DATETIME | |
| `delivered_at`, `acked_at` | DATETIME NULL | |
| `result_json` | JSON NULL | Connector acknowledgement |
| `created_at`, `updated_at` | DATETIME NULL | |

Index: `(connector_id, status, available_at)`.

Polling expires stale commands, refuses commands at the attempt ceiling, and marks delivered commands so a second poll does not redeliver them.

---

## 12. `wifi_connector_events`

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED PK | |
| `connector_id` | INT UNSIGNED FK | Cascade |
| `event_key` | VARCHAR(191) UNIQUE | Replay protection |
| `event_type` | VARCHAR(50) | |
| `payload_json` | JSON NULL | |
| `signature` | VARCHAR(255) NULL | HMAC-SHA256 |
| `received_at` | DATETIME | |
| `processed_at` | DATETIME NULL | |

Index: `(connector_id, event_type)`. Replaying the same `event_key` returns `duplicate: true` without side effects.

---

## 13. `wifi_audit_logs`

Append-only operational audit.

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED PK | |
| `restaurant_id`, `branch_id` | INT UNSIGNED FK | Cascade |
| `user_id` | INT UNSIGNED FK NULL | `users.id`, `SET NULL` |
| `connector_id` | INT UNSIGNED NULL | |
| `action` | VARCHAR(100) | `settings.saved`, `session.started`, `device.blocked`, etc. |
| `entity_type` | VARCHAR(50) NULL | |
| `entity_id` | INT UNSIGNED NULL | |
| `details_json` | JSON NULL | |
| `ip_address` | VARCHAR(45) NULL | |
| `created_at` | DATETIME NULL | |

Indexes: `(branch_id, created_at)`, `(restaurant_id, action)`.

`WifiAudit::log()` never throws into the request path; a failed audit write is logged and ignored.

---

## 14. `table_service_requests`

Shared by the QR service dock and the Wi-Fi dashboard.

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED PK | |
| `restaurant_id`, `branch_id` | INT UNSIGNED FK | Cascade |
| `table_id` | INT UNSIGNED FK | `tables.id`, cascade |
| `type` | ENUM(`waiter`,`water`,`bill`,`feedback`) | |
| `status` | ENUM(`pending`,`acknowledged`,`completed`,`cancelled`) | |
| `note` | VARCHAR(255) NULL | Guest note |
| `rating` | TINYINT(1) NULL | 1-5, feedback only |
| `comment` | TEXT NULL | Feedback only |
| `requested_at` | DATETIME | |
| `handled_by` | INT UNSIGNED FK NULL | `users.id`, `SET NULL` |
| `handled_at` | DATETIME NULL | |
| `created_at`, `updated_at` | DATETIME NULL | |

Indexes: `(branch_id, status, type)`, `(table_id, created_at)`.

---

## 15. Plan feature column

`saas_plans.allow_guest_wifi`:

- `TINYINT(1) NOT NULL DEFAULT 1`
- Added after `allow_upi_qr` when that column exists.
- Default 1 is intentional and non-breaking: existing plans keep working and the feature can be switched off per plan.
- The dashboard and portal fail closed when the column is missing or false.

---

## 16. Retention guidance

The migrations do not impose retention. Recommended operational policy:

| Table | Suggested retention |
|---|---|
| `wifi_access_sessions` | 12 months |
| `wifi_session_events` | 12 months |
| `wifi_usage_logs` | 12 months |
| `wifi_audit_logs` | 24 months (compliance) |
| `wifi_connector_events` | 90 days |
| `wifi_connector_commands` | 30 days after terminal status |
| `table_service_requests` | 12 months |

Archive or delete by `created_at`. Because FKs cascade from sessions to events/usage, delete child rows first or rely on the cascade intentionally.

---

## 17. Test database

`tests/_support/Database/Migrations/2026-12-05-110000_CreateWifiTestSchema.php` delegates to `CreateWifiDomain` and adds `allow_guest_wifi` to the isolated test database. This keeps a single source of truth for DDL while allowing `DatabaseTestTrait` to refresh only the `Tests\Support` namespace.
