# DinoviX Guest Wi-Fi - User Guide

This guide is for restaurant owners, branch managers and guests. It does not require technical knowledge.

---

## 1. What guests get

The same table QR code that opens the menu now also offers:

- **Free guest Wi-Fi** (when your plan and branch enable it).
- **Call waiter**.
- **Water**.
- **Bill**.
- **Feedback** with a star rating and an optional comment.

Guests never scan a second QR code.

Important: the Wi-Fi page **authorises the visit**. It does not magically connect the phone to the network. The guest still chooses the Wi-Fi name (SSID) in their phone settings and, on some networks, completes the network's own sign-in page.

---

## 2. Turn on guest Wi-Fi

1. Sign in as restaurant admin or branch manager.
2. Open **Setup -> Guest Wi-Fi**.
3. Click **Settings**.
4. Choose a provider:
   - **DinoviX Voucher** is the simplest option. It works without a router connection and is ideal for a pilot.
   - **RADIUS**, **MikroTik**, **UniFi** or **Omada** connect to your network equipment. See [WIFI_PROVIDERS.md](WIFI_PROVIDERS.md) for what each one can and cannot do.
5. Enter the guest Wi-Fi name (SSID) exactly as guests will see it.
6. Set the session length, maximum guests and per-device limit.
7. Enter provider credentials if the provider asks for them.
8. Save, then click **Test connection**.
9. Switch **Enabled** on and save again.

If your plan does not include Guest Wi-Fi, the page shows an upgrade message. Ask your DinoviX administrator to enable it for your plan.

---

## 3. The Wi-Fi dashboard

Open **Setup -> Guest Wi-Fi** (`/admin/wifi`).

### Summary cards

- **Connected now** - active sessions at this branch.
- **Connections** - sessions created in the selected date range.
- **Expired** - sessions that reached their time limit.
- **Blocked devices** - currently blocked MAC addresses.
- **Data used** - bytes in/out recorded from real sessions.

### Sessions table

- Search by MAC, guest name, IP, session reference or table.
- Filter by status.
- **Disconnect** closes a session through the provider (if supported).
- **Export CSV** downloads the filtered list.

If the controller is unreachable, the dashboard says so. It does not pretend the guests are disconnected.

### Vouchers

- Create a voucher with a use limit, duration and expiry.
- The code is shown **once** when created. Copy it before leaving the page.
- Revoke a voucher to stop further use.

Voucher codes look like `DNX-ABCD-2345`.

### Blocked devices

- Block a device by MAC address with an optional reason.
- Blocking also closes that device's active sessions at this branch.
- Unblock to allow the device again.
- Blocks apply only to the selected branch.

### Service requests

Waiter, water and bill requests appear here. You can:

- **Acknowledge** - staff are handling it.
- **Complete** - done.
- **Cancel** - no longer needed.

Staff also receive a notification in the app.

### Connectors

Use this only if you are installing the DinoviX Edge Connector on your network. Register a connector, copy the UID and secret immediately, and give them to the connector installer. Revoke a connector if it is lost or replaced.

---

## 4. Guest instructions

You can print or show these steps:

1. Scan the QR code on the table.
2. Tap the **Wi-Fi** strip at the top of the menu.
3. Read the terms and privacy notice and tick the box.
4. If staff gave you a voucher, type the code.
5. Tap **Connect**.
6. On your phone, open Wi-Fi settings and join the network name shown on the page.
7. If the network asks you to sign in again, complete that page.
8. Return to the DinoviX page to see your remaining time.

If the page says the network uses its own sign-in page, join the Wi-Fi and follow the network's instructions. DinoviX will still show the session status when it can.

---

## 5. Common questions

**Does the QR code connect the phone automatically?**
No. Browsers cannot join Wi-Fi. The page authorises the visit; the guest joins the network in phone settings.

**Why does the page say "not included in this restaurant's plan"?**
Guest Wi-Fi is a plan feature. Ask the owner or DinoviX support to enable it.

**Why can't I block or disconnect?**
Some providers handle guest sign-in themselves or do not expose that operation. The dashboard tells you when an action is unsupported instead of pretending it worked.

**Why do sessions not expire?**
Check that **Auto expire** is on and that `php spark wifi:maintenance` (or `/cron/wifi`) is scheduled. See [WIFI_DEPLOYMENT.md](WIFI_DEPLOYMENT.md).

**A guest changed phones. Can they reconnect?**
It depends on the reconnection policy and per-device limit. "Deny" prevents the same MAC from reconnecting the same day. "Limited" and "Allow" permit it within the limits.

**Where are the router passwords stored?**
Encrypted in the database. They are never shown back in the browser. See [WIFI_SECURITY.md](WIFI_SECURITY.md).

**Does this affect the Android app or the POS?**
No. The Wi-Fi work is additive. Existing ordering, POS, kitchen and Android endpoints are unchanged.

---

## 6. Quick troubleshooting

| What you see | What to do |
|---|---|
| Wi-Fi strip missing on the menu | Plan flag off, branch disabled, or QR token invalid |
| "Guest Wi-Fi is currently switched off" | Enable the branch in Wi-Fi settings |
| "This provider handles sign-in in its own portal" | Use the vendor's Wi-Fi page, or switch provider |
| "The guest Wi-Fi is at capacity" | Raise the maximum or wait for sessions to expire |
| "This device already has an active session" | Disconnect the old session or raise the per-device limit |
| Test connection fails | Check base URL, username/password/API key, TLS and network reachability |
| Sessions stay active after the time limit | Turn on auto-expire and schedule maintenance |
| Connector shows offline | Check the heartbeat, secret and outbound HTTPS access |

For technical details, see:

- [WIFI_ARCHITECTURE.md](WIFI_ARCHITECTURE.md)
- [WIFI_DEPLOYMENT.md](WIFI_DEPLOYMENT.md)
- [WIFI_PROVIDERS.md](WIFI_PROVIDERS.md)
- [WIFI_SECURITY.md](WIFI_SECURITY.md)
