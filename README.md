<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" height="100" srcset="packages/Blueraiz/Admin/src/Resources/assets/images/dark-logo.svg">
        <source media="(prefers-color-scheme: light)" height="100" srcset="packages/Blueraiz/Admin/src/Resources/assets/images/logo.svg">
        <img alt="Blueraiz CRM" height="100" src="packages/Blueraiz/Admin/src/Resources/assets/images/logo.svg">
    </picture>
</p>

# Blueraiz CRM

Blueraiz CRM is a Laravel CRM for managing the whole customer lifecycle: leads and pipelines,
contacts and organizations, activities, quotes, products, email, web forms and automation.

It is built on an open-source, MIT-licensed CRM by Webkul. See [Credits](#credits).

## Contents

1. [Requirements](#requirements)
2. [Installation](#installation)
3. [Configuration](#configuration)
4. [Sign in with NoAuth](#sign-in-with-noauth)
5. [Development](#development)
6. [Upgrading an existing installation](#upgrading-an-existing-installation)
7. [Credits](#credits)
8. [License](#license)
9. [Security vulnerabilities](#security-vulnerabilities)

## Requirements

- **Server**: Apache 2 or NGINX
- **RAM**: 3 GB or more
- **PHP**: 8.3 or higher
- **Composer**: 2.5 or higher
- **MySQL**: 8.0.32 or higher, or **MariaDB**: 11.4 LTS or higher (11.8 LTS recommended)

## Installation

```bash
composer install
cp .env.example .env        # then set APP_URL, the database and mail settings
php artisan blueraiz-crm:install
```

Log in at `http(s)://your-domain/admin/login` with the administrator you created during
installation.

Before going to production, drop the development dependencies:

```bash
composer install --no-dev
```

## Configuration

| Variable | Purpose |
|----------|---------|
| `APP_NAME` | Product name shown in the browser title and emails (`Blueraiz CRM`). |
| `BLUERAIZ_URL` | Base URL for the links on the Help page (`https://blueraiz.com`). |
| `BLUERAIZ_SUPPORT_URL`, `BLUERAIZ_DOCS_URL`, … | Override a single Help page link. See `packages/Blueraiz/Admin/src/Config/support.php`. |

The logo, favicon, footer text and brand color can also be changed at runtime from
**Admin → Configuration → General**.

## Sign in with NoAuth

The admin login page can offer **Sign in with NoAuth**, using OpenID Connect.

1. In NoAuth's admin dashboard, create an OIDC client for the CRM with:
   - redirect URI `<APP_URL>/<APP_ADMIN_PATH>/login/noauth/callback`
   - post-logout redirect URI `<APP_URL>/<APP_ADMIN_PATH>/login`
   - backchannel logout URI `<APP_URL>/<APP_ADMIN_PATH>/noauth/backchannel-logout`
   - app key `crm`, if sign-ins should be for an organization
2. Set `NOAUTH_ENABLED=true`, `NOAUTH_ISSUER` (NoAuth's issuer, ending in `/oidc`),
   `NOAUTH_CLIENT_ID` and `NOAUTH_CLIENT_SECRET`, then run `php artisan migrate`.

A NoAuth user signs in as the CRM user with the same **verified** email address. The first
sign-in links the two accounts by NoAuth's user ID, so later email changes don't move the link.

| Variable | Purpose |
|----------|---------|
| `NOAUTH_INTERNAL_ISSUER` | How the CRM server reaches NoAuth when that differs from the public issuer, for example `http://noauth-backend:3000/oidc` in Docker. |
| `NOAUTH_TOKEN_AUTH_METHOD` | `client_secret_post` (default) or `client_secret_basic`, as registered in NoAuth. |
| `NOAUTH_TENANT_ID`, `NOAUTH_ORGANIZATION_ID` | Only accept users of this NoAuth tenant or organization. |
| `NOAUTH_AUTO_CREATE_USERS` | Create a CRM user on first sign-in, with role `NOAUTH_DEFAULT_ROLE_ID` and data scope `NOAUTH_DEFAULT_VIEW_PERMISSION`. Off by default. |
| `NOAUTH_PASSWORD_LOGIN` | `false` allows only NoAuth sign-in: the login page goes to NoAuth, and password sign-in and reset are refused. |
| `NOAUTH_SINGLE_SIGN_OUT` | Signing out of the CRM also signs out of NoAuth (default `true`). |

Signing out of NoAuth or of another app ends the CRM session through the backchannel logout
URI. This needs a session driver the server can delete from: `file`, `database` or `redis`,
not `cookie`.

## Development

```bash
php artisan test --compact   # run the Pest test suite
./vendor/bin/pint            # format the code
```

Modules live in `packages/Blueraiz/{Module}/src` under the `Blueraiz\{Module}` namespace.

## Upgrading an existing installation

The code moved from the `Webkul\` namespace to `Blueraiz\`. For an installation still running the original `Webkul\` code:

1. Let the queue drain (`jobs` must be empty). Queued jobs hold serialized `Webkul\` class names
   and cannot run after the upgrade.
2. Deploy the code, then run `composer dump-autoload` and `php artisan optimize:clear`.
3. Run `php artisan migrate`. It moves stored class names, such as API token owners, to the
   `Blueraiz\` namespace.
4. Rebuild the front-end assets if you serve them from source.

Sessions are named after `APP_NAME`, so users will be asked to log in again.

## Credits

Blueraiz CRM is built on an open-source CRM project by [Webkul](https://webkul.com). Thanks to
its team and contributors.

## License

Blueraiz CRM is open-sourced software licensed under the [MIT license](LICENSE). The original
Webkul copyright notice is kept in the license file, as the MIT license requires.

## Security vulnerabilities

Please do not open public issues for security problems. Email **support@blueraiz.com** instead.
See [SECURITY.md](SECURITY.md).
