# CodeIgniter 4 Application Starter

## What is CodeIgniter?

CodeIgniter is a PHP full-stack web framework that is light, fast, flexible and secure.
More information can be found at the [official site](https://codeigniter.com).

This repository holds a composer-installable app starter.
It has been built from the
[development repository](https://github.com/codeigniter4/CodeIgniter4).

More information about the plans for version 4 can be found in [CodeIgniter 4](https://forum.codeigniter.com/forumdisplay.php?fid=28) on the forums.

You can read the [user guide](https://codeigniter.com/user_guide/)
corresponding to the latest version of the framework.

## Installation & updates

`composer create-project codeigniter4/appstarter` then `composer update` whenever
there is a new release of the framework.

When updating, check the release notes to see if there are any changes you might need to apply
to your `app` folder. The affected files can be copied or merged from
`vendor/codeigniter4/framework/app`.

## Setup

Copy `env` to `.env` and tailor for your app, specifically the baseURL
and any database settings.

## Important Change with index.php

`index.php` is no longer in the root of the project! It has been moved inside the *public* folder,
for better security and separation of components.

This means that you should configure your web server to "point" to your project's *public* folder, and
not to the project root. A better practice would be to configure a virtual host to point there. A poor practice would be to point your web server to the project root and expect to enter *public/...*, as the rest of your logic and the
framework are exposed.

**Please** read the user guide for a better explanation of how CI4 works!

## Repository Management

We use GitHub issues, in our main repository, to track **BUGS** and to track approved **DEVELOPMENT** work packages.
We use our [forum](http://forum.codeigniter.com) to provide SUPPORT and to discuss
FEATURE REQUESTS.

This repository is a "distribution" one, built by our release preparation script.
Problems with it can be raised on our forum, or as issues in the main repository.

## Server Requirements

PHP version 8.2 or higher is required, with the following extensions installed:

- [intl](http://php.net/manual/en/intl.requirements.php)
- [mbstring](http://php.net/manual/en/mbstring.installation.php)

> [!WARNING]
> - The end of life date for PHP 7.4 was November 28, 2022.
> - The end of life date for PHP 8.0 was November 26, 2023.
> - The end of life date for PHP 8.1 was December 31, 2025.
> - If you are still using below PHP 8.2, you should upgrade immediately.
> - The end of life date for PHP 8.2 will be December 31, 2026.

Additionally, make sure that the following extensions are enabled in your PHP:

- json (enabled by default - don't turn it off)
- [mysqlnd](http://php.net/manual/en/mysqlnd.install.php) if you plan to use MySQL
- [libcurl](http://php.net/manual/en/curl.requirements.php) if you plan to use the HTTP\CURLRequest library

---

# DinoviX Restaurant CRM

Multi-restaurant, multi-branch restaurant SaaS built on CodeIgniter 4. It includes QR table ordering, POS, kitchen display, billing, inventory, staff/roles, SaaS plans and a native Android API.

## Guest Wi-Fi

The existing table QR now also offers guest Wi-Fi and a waiter/water/bill/feedback dock, without a second QR code and without exposing router management ports.

- Plan feature: `saas_plans.allow_guest_wifi` (default on).
- Permission: `wifi.manage`.
- Dashboard: `/admin/wifi` and `/admin/wifi/settings`.
- Providers: voucher (local reference), FreeRADIUS SQL, MikroTik, UniFi and Omada, selected per branch through `app/Config/Wifi.php`.
- Edge connector: outbound-only HTTPS with revocable credentials, signed commands and replay-protected events.

The portal authorises a guest visit; it never claims the browser joined the network. Unsupported provider operations are shown as unsupported, and a failed controller is never reported as a successful connection.

Documentation:

- [Wi-Fi audit and plan](docs/WIFI_AUDIT.md)
- [Architecture and ERD](docs/WIFI_ARCHITECTURE.md)
- [Database reference](docs/WIFI_DATABASE.md)
- [HTTP and connector API](docs/WIFI_API.md)
- [Provider compatibility](docs/WIFI_PROVIDERS.md)
- [Deployment and operations](docs/WIFI_DEPLOYMENT.md)
- [Security](docs/WIFI_SECURITY.md)
- [User guide](docs/WIFI_USER_GUIDE.md)

## Tests

```bash
php vendor/phpunit/phpunit/phpunit --no-coverage --colors=never
```

The suite covers provider contracts, credential encryption, tenant/branch isolation, session lifecycle, expiry, limits, router failure, accounting idempotency, connector auth/signature/replay, plan gating, QR resolution, the public portal and the connector API.
