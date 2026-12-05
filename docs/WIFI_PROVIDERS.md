# DinoviX Guest Wi-Fi - Provider Compatibility

DinoviX selects a provider per branch via `wifi_settings.provider_code`. Adapters are registered in `app/Config/Wifi.php`. Business logic never checks a vendor name.

**Honesty rule:** an adapter must report only what it can actually do. The UI reads `ProviderCapabilities` and disables or explains unsupported actions.

---

## 1. Capability matrix

`Y` = implemented and reported, `-` = not reported, `SQL` = requires a reachable FreeRADIUS SQL schema, `local` = no external system is contacted.

| Capability | Voucher | RADIUS SQL | MikroTik | UniFi | Omada |
|---|---|---|---|---|---|
| Test connection | Y | Y | Y | Y | Y |
| Controller health | Y (local) | Y (SQL) | Y | Y | Y |
| Authenticate guest | Y (local) | Y (SQL) | Y | - | - |
| Disconnect device | Y (local) | Y (SQL) | Y | Y | Y |
| Block device | Y (local) | Y (SQL) | Y | Y | Y |
| Unblock device | Y (local) | Y (SQL) | Y | Y | Y |
| Active sessions | Y (local) | Y (SQL) | Y | Y | Y |
| Session details | Y | Y | Y | Y | Y |
| Usage statistics | Y (local) | Y (SQL) | - | - | - |
| `controllerIntegration` | false | false | true | true | true |
| Network enforced by adapter | false | false | MAC bypass mode only | false | false |
| Certification status | Reference | Implemented | Implemented, not hardware-certified | Implemented, not hardware-certified | Implemented, not hardware-certified |

Notes:

- **Voucher** is the fully working reference. It authorises the visit locally. The guest still associates with the SSID and may need the network's captive portal.
- **RADIUS** writes standard `radcheck` / `radreply` / `radacct` rows. It only advertises capabilities when all three tables are reachable. It does not certify a particular NAS.
- **MikroTik** creates a hotspot `ip-binding` bypass when a MAC is known (network enforced), or a hotspot user otherwise (guest must log in). It does not expose historical usage through the REST endpoints used.
- **UniFi** and **Omada** own guest sign-in. DinoviX monitors and manages clients but does not claim to authenticate them. Selecting them for a branch makes the portal explain that sign-in happens in the vendor portal.

---

## 2. Voucher (local reference)

**Requirements:** none.

**Credentials:** none.

**Behaviour:**

- `authenticateGuest` returns success with `networkEnforced = false` and a message telling the guest to connect to the SSID.
- Sessions, blocks, disconnects and usage are all local `wifi_*` rows.
- This is the default provider and the recommended starting point for pilots.

**Guest flow:** scan QR -> accept terms -> enter voucher (if configured) -> status page -> connect to the SSID.

---

## 3. FreeRADIUS / RADIUS (SQL)

**Requirements:**

- A MySQL/MariaDB database containing `radcheck`, `radreply` and `radacct` (names configurable).
- A NAS (access point or router) configured to authenticate against that RADIUS server.
- Optionally a separate DB group in `app/Config/Database.php`.

**Credentials:**

| Key | Default | Meaning |
|---|---|---|
| `db_group` | default group | CI4 database group name |
| `radcheck_table` | `radcheck` | Authorisation attributes |
| `radreply_table` | `radreply` | Reply attributes |
| `radacct_table` | `radacct` | Accounting |
| `username_prefix` | `dnx_` | Prefix for DinoviX-issued users |

**What it writes:**

- `radcheck`: `Cleartext-Password` for the session user.
- `radreply`: `Session-Timeout` = duration in seconds.
- Block: `Auth-Type := Reject` for the MAC-derived username.
- Disconnect: sets `acctstoptime` and `acctterminatecause = Admin-Reset`.

**Limits:**

- DinoviX does not configure the NAS. If the NAS does not point at this RADIUS server, the guest will not be authorised on the network.
- Capabilities are downgraded to test/health only when the schema is missing.

---

## 4. MikroTik RouterOS 7 (REST)

**Requirements:**

- RouterOS 7 with the REST API enabled over HTTPS.
- A user with permission to manage hotspot users, active sessions and IP bindings.
- The DinoviX server must be able to reach the router. Prefer a VPN or the Edge Connector, never a public router port.

**Credentials:**

| Key | Default | Meaning |
|---|---|---|
| `base_url` | | `https://router-or-ip` |
| `username` | | RouterOS API user |
| `password` | | RouterOS API password |
| `verify_tls` | `0` | Verify the router certificate |
| `hotspot_server` | | Optional hotspot server name |
| `hotspot_profile` | `default` | Profile for created hotspot users |

**Endpoints used:**

- `GET /rest/system/resource` (health)
- `POST /rest/ip/hotspot/ip-binding` (MAC bypass / block)
- `DELETE /rest/ip/hotspot/ip-binding/{id}`
- `POST /rest/ip/hotspot/user` (no-MAC fallback)
- `GET /rest/ip/hotspot/active`
- `DELETE /rest/ip/hotspot/active/{id}`

**Limits:**

- Historical usage is not exposed by these endpoints; the adapter returns `UsageStatistics::unsupported`.
- Hardware certification is pending. Test against the target RouterOS version before a production rollout.

---

## 5. Ubiquiti UniFi

**Requirements:**

- UniFi Network Controller reachable over HTTPS.
- Either an API key (preferred) or a local/remote admin account.
- Site name (default `default`).

**Credentials:**

| Key | Default | Meaning |
|---|---|---|
| `base_url` | | `https://controller:8443` |
| `api_key` | | Preferred; sent as `X-API-KEY` |
| `username` / `password` | | Used only when no API key |
| `site` | `default` | UniFi site |
| `verify_tls` | `0` | Verify the controller certificate |

**Endpoints used:**

- `GET /api/s/{site}/stat/sta`
- `POST /api/s/{site}/cmd/stamgr` with `kick-sta`, `block-sta`, `unblock-sta`
- `POST /api/login` when using username/password

**Limits:**

- UniFi handles guest authorisation in its own portal. DinoviX does not report `AUTHENTICATE`.
- Usage history is not exposed by the adopted-site API used here.
- Hardware certification is pending.

---

## 6. TP-Link Omada

**Requirements:**

- Omada Controller v5 API reachable over HTTPS.
- A local admin account and the target `site_id`.
- Optional `controller_id` (OmadacId header) for multi-controller deployments.

**Credentials:**

| Key | Default | Meaning |
|---|---|---|
| `base_url` | | `https://omada-controller:8043` |
| `username` / `password` | | Controller admin |
| `site_id` | | Omada site identifier |
| `controller_id` | | Optional `OmadacId` |
| `verify_tls` | `0` | Verify the controller certificate |
| `api_prefix` | `/api/v2` | API prefix |

**Endpoints used:**

- `GET /api/v2/sites/{site_id}/clients`
- `POST /api/v2/sites/{site_id}/clients/{mac}/disconnect`
- `POST /api/v2/sites/{site_id}/clients/{mac}/block` with `{"block": true|false}`
- `POST /api/v2/login`

**Limits:**

- Omada handles guest authorisation in its own portal. DinoviX does not report `AUTHENTICATE`.
- Endpoint variants differ between Omada releases; health is reported truthfully.
- Hardware certification is pending.

---

## 7. Adding a new provider

1. Create `app/Libraries/Wifi/Providers/MyVendorProvider.php` extending `AbstractWifiProvider`.
2. Implement `WifiProviderInterface`. Report only the capabilities you truly support.
3. Register it in `app/Config/Wifi.php`.
4. Optionally seed a `wifi_providers` row (visibility only; capabilities are computed at runtime).
5. Add credential fields to `WifiController::credentialsFromPost()` if the provider needs secrets.
6. Add tests using the injectable `WifiHttpClientInterface` so no real hardware is required.

No existing controller, service or view needs a vendor-specific branch.

---

## 8. Certification checklist before production

For each hardware provider:

- [ ] Health check succeeds against the target firmware/controller version.
- [ ] Authenticate (if supported) creates a real, working network authorisation.
- [ ] Disconnect actually removes the client.
- [ ] Block actually prevents reconnection.
- [ ] Unblock restores access.
- [ ] Active sessions match the controller.
- [ ] Accounting/usage numbers match the controller.
- [ ] Failure modes (timeout, TLS error, bad credentials) return honest errors.
- [ ] No router management port is exposed to the internet.
