# DinoviX Guest Wi-Fi - HTTP and Connector API

All Wi-Fi endpoints are additive. Existing ordering, order status, payment and Android `/api/v1` behaviour is unchanged.

**Conventions**

- JSON responses use `Content-Type: application/json`.
- Public portal and service routes are CSRF protected (except the existing `menu/table*` exemption, which the service endpoint inherits).
- Connector routes are under `/api/v1` and are CSRF-exempt like the rest of the API.
- Connector authentication uses `X-Connector-Uid` and `X-Connector-Secret` headers, not a staff bearer token.
- All session, voucher, block and service queries are scoped by restaurant and branch.

---

## 1. Guest portal (public)

### `GET /wifi/table/{qr_token}`

Renders the mobile-first portal.

- `200` with `public/wifi_portal.php` when the token is valid, the plan allows Wi-Fi, and the branch is enabled.
- `200` with `public/wifi_error.php` for an invalid token, a plan without Wi-Fi, or a disabled branch.
- `302` to the session page when this browser already has an active session for the branch.

The page states that it **authorises the visit** and does not itself join the network.

### `POST /wifi/table/{qr_token}/authenticate`

Form fields:

| Field | Required | Notes |
|---|---|---|
| `consent` | Yes | Any truthy value |
| `voucher_code` | For `voucher` / `radius` auth | Case-insensitive |
| `guest_name` | No | Stored on the session |
| `guest_phone` | No | Stored on the session |

Behaviour:

- Invalid token: `302` to `/menu/table/{qr_token}`.
- Plan disabled: redirect back with a flash error.
- Provider has no `authenticate` capability: redirect back with "use the network sign-in page".
- Missing consent: redirect back with a flash error.
- Ineligible (capacity, block, device limit, daily limit): redirect back with the reason.
- Invalid/expired/used voucher: redirect back with the reason.
- Provider failure: redirect back with the provider message. **No active session is created.**
- Success: `302` to `/wifi/table/{qr_token}/session/{session_ref}`.

### `GET /wifi/table/{qr_token}/session/{session_ref}`

Renders `public/wifi_status.php` with the session, settings and capabilities. Returns the error page if the token or session is unknown.

### `GET /wifi/table/{qr_token}/session/{session_ref}/status`

Returns JSON used by the status page poller.

```json
{
  "ok": true,
  "status": "active",
  "remaining_seconds": 3540,
  "expires_at": "2026-12-05 18:30:00",
  "server_time": "2026-12-05T17:31:00+05:30",
  "controller": {
    "reachable": true,
    "latency_ms": 12,
    "message": "Controller reachable.",
    "status": "up",
    "checked_at": "2026-12-05T17:31:00+05:30"
  },
  "controller_state": "up",
  "network_note": "Authorised. If your device is not online yet, connect to the Wi-Fi network and complete the network sign-in page if prompted.",
  "poll_seconds": 15
}
```

- Expiry is applied before the response is built.
- If the controller is unreachable, `controller_state` is `down` and `network_note` says the last known session is shown and is **not** a confirmed disconnect.
- `404` for an invalid token or unknown session.

### `POST /wifi/table/{qr_token}/session/{session_ref}/disconnect`

Closes the session through the provider (if supported) and redirects to the portal with a flash message. If the provider cannot disconnect, the guest is told so; the local session is not silently marked closed.

---

## 2. Table service dock (public)

### `POST /menu/table/{qr_token}/service`

Form fields:

| Field | Required | Notes |
|---|---|---|
| `type` | Yes | `waiter`, `water`, `bill`, `feedback` |
| `note` | No | Max 255 characters |
| `rating` | For `feedback` | Clamped 1-5 |
| `comment` | No | Max 2000 characters |

Responses:

| Case | Status | Body |
|---|---|---|
| Invalid token | `404` | `{"success":false,"message":"Invalid QR code."}` |
| Unknown type | `422` | `{"success":false,"message":"Unknown request type."}` |
| Duplicate waiter/water/bill within 5 min | `200` | `{"success":true,"message":"Your request is already with the staff."}` |
| Success | `200` | `{"success":true,"message":"Staff have been notified. Someone will be with you shortly."}` |
| Feedback success | `200` | `{"success":true,"message":"Thank you for your feedback."}` |

Staff notifications are inserted for active users with role `restaurant_admin`, `branch_manager`, `cashier` or `waiter` at the branch (or with no branch).

---

## 3. Owner dashboard (authenticated)

Prefix: `/admin/wifi`. Filter: `auth:restaurant_admin,branch_manager,super_admin`. Permission: `wifi.manage`. Plan: `allow_guest_wifi`.

| Method | Path | Action |
|---|---|---|
| `GET` | `/admin/wifi` | Dashboard |
| `GET` | `/admin/wifi/settings` | Branch settings form |
| `POST` | `/admin/wifi/settings/save` | Save settings and credentials |
| `POST` | `/admin/wifi/test-connection` | JSON controller health + credential test status |
| `POST` | `/admin/wifi/disconnect/{id}` | Disconnect a session |
| `POST` | `/admin/wifi/block` | Block a MAC (`device_mac`, `reason`) |
| `POST` | `/admin/wifi/unblock` | Unblock a MAC (`device_mac`) |
| `POST` | `/admin/wifi/expire` | Expire due sessions for the branch |
| `POST` | `/admin/wifi/reconcile` | Reconcile against the controller |
| `GET` | `/admin/wifi/export` | CSV export (`from`, `to`, `status`, `search`) |
| `POST` | `/admin/wifi/vouchers` | Create a voucher (`max_uses`, `duration_min`, `expires_at`) |
| `POST` | `/admin/wifi/vouchers/revoke/{id}` | Revoke a voucher |
| `POST` | `/admin/wifi/service/{id}` | Update a service request (`status`) |
| `POST` | `/admin/wifi/connectors/register` | Register a connector (`name`, `version`) |
| `POST` | `/admin/wifi/connectors/revoke/{id}` | Revoke a connector |

Dashboard filters (`GET /admin/wifi`): `from`, `to` (`YYYY-MM-DD`), `status`, `search`.

CSV columns: `session_ref, status, device_mac, device_name, guest_name, table, auth_method, started_at, expires_at, ended_at, bytes_in, bytes_out`.

Credential POST fields are whitelisted per provider and prefixed `cred_`:

| Provider | Fields |
|---|---|
| `radius` | `db_group`, `radcheck_table`, `radreply_table`, `radacct_table`, `username_prefix` |
| `mikrotik` | `base_url`, `username`, `password`, `hotspot_server`, `hotspot_profile`, `verify_tls` |
| `unifi` | `base_url`, `api_key`, `username`, `password`, `site`, `verify_tls` |
| `omada` | `base_url`, `username`, `password`, `site_id`, `controller_id`, `verify_tls` |
| `voucher` | none |

Blank `password` / `api_key` fields keep the stored value.

`test-connection` response:

```json
{
  "success": true,
  "health": {
    "reachable": true,
    "latency_ms": 18,
    "message": "Controller reachable.",
    "status": "up",
    "checked_at": "2026-12-05T17:31:00+05:30"
  }
}
```

`success` is true only when `health.reachable === true`. A failed test is reported honestly and updates `wifi_credentials.last_test_status`.

---

## 4. Edge connector API

Base path: `/api/v1/wifi/connector`. No staff token, no inbound router port.

### Authentication

Every request sends:

```
X-Connector-Uid: conn_...
X-Connector-Secret: <one-time secret>
```

Invalid, missing or revoked credentials return:

```json
{"success":false,"error":"connector_unauthorized","message":"Invalid or revoked connector credentials"}
```

with status `401`.

### `POST /heartbeat`

```json
{
  "version": "1.0.0",
  "capabilities": {"block": true, "disconnect": true}
}
```

Response:

```json
{
  "success": true,
  "data": {
    "connector_uid": "conn_...",
    "server_time": "2026-12-05T17:31:00+05:30",
    "next_poll_seconds": 15,
    "command_ttl": 300
  }
}
```

Updates `version`, `capabilities_json`, `last_heartbeat_at` and `last_ip`.

### `GET /commands`

Returns due commands and marks them `delivered` (each command is delivered once per attempt):

```json
{
  "success": true,
  "data": {
    "commands": [
      {
        "command_ref": "cmd_...",
        "type": "block_device",
        "payload": {"mac": "AA:BB:CC:DD:EE:10"},
        "expires_at": "2026-12-05 17:36:00",
        "signature": "hex-hmac"
      }
    ],
    "server_time": "2026-12-05T17:31:00+05:30",
    "next_poll_seconds": 15
  }
}
```

The connector should verify:

```
HMAC-SHA256(secret, command_ref + "|" + type + "|" + payloadJson + "|" + expires_at)
```

where `payloadJson` is the exact JSON encoding of `payload` using unescaped slashes, matching the server.

Expired commands and commands at the attempt ceiling are not delivered; they are marked `expired` / `failed`.

### `POST /ack`

```json
{
  "command_ref": "cmd_...",
  "status": "acked",
  "result": {"ok": true}
}
```

- `status` is `acked` or `failed` (anything else becomes `acked`).
- Unknown or foreign `command_ref`: `404` `command_not_found`.
- Success: `{"success":true,"data":{"message":"Command acknowledged."}}`.

### `POST /events`

```json
{
  "event_key": "evt_...",
  "event_type": "accounting",
  "payload": "{\"session_ref\":\"wfs_...\",\"bytes_in\":42}",
  "signature": "hex-hmac",
  "timestamp": 1764936660
}
```

- `payload` may be a JSON string or an object. If it is an object, the server re-encodes it with `JSON_UNESCAPED_SLASHES` before verification. **Connectors should send a string and sign that exact string.**
- Signature: `HMAC-SHA256(secret, timestamp + "." + payload)`.
- `timestamp` must be within `connectorEventSkewSeconds` (default 300) of server time.
- Invalid signature or stale timestamp: `422` `event_rejected`.
- Replay of an existing `event_key`: `200` with `"duplicate": true`.

Response:

```json
{"success": true, "data": {"duplicate": false, "message": "Event accepted."}}
```

---

## 5. Maintenance

### CLI

```bash
php spark wifi:maintenance
php spark wifi:maintenance --reconcile
php spark wifi:maintenance --branch=3
```

- Always expires due sessions (unless the branch has `auto_expire = 0`).
- `--reconcile` also compares active local sessions with controllers that expose active sessions. Providers without controller integration are skipped.

### HTTP fallback

`GET|POST /cron/wifi`

- Requires `wifi.cron_secret` in `.env`.
- Secret via `X-Cron-Secret` header or `?secret=`.
- If the secret is not configured the endpoint returns `503`.
- Wrong/missing secret returns `401`.
- Success:

```json
{
  "success": true,
  "expired": 2,
  "reconciled": 1,
  "unavailable": 0,
  "ran_at": "2026-12-05T17:31:00+05:30"
}
```

Use this only on hosts without CLI or cron. Prefer `php spark wifi:maintenance`.

---

## 6. Error vocabulary

| Code | Meaning |
|---|---|
| `disabled` | Branch Wi-Fi is off |
| `provider_missing` | Provider code not in the registry |
| `auth_unsupported` | Provider handles sign-in itself |
| `blocked` | Device MAC is blocked at this branch |
| `capacity` | Max concurrent sessions reached |
| `device_limit` | Per-device session limit reached |
| `reconnect_denied` | Reconnection policy denies today |
| `daily_limit` | Daily time limit reached |
| `provider_error` | Provider threw during authorisation |
| `auth_failed` | Provider rejected the guest |
| `voucher_used` | Voucher was already consumed |
| `controller_unavailable` | Health check failed during reconcile |
| `unsupported` | Provider does not expose the operation |
| `connector_unauthorized` | Bad or revoked connector credentials |
| `event_rejected` | Bad signature, stale timestamp or missing fields |
| `command_not_found` | Ack for an unknown/foreign command |
