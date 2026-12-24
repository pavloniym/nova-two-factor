# Nova Two Factor

Add time-based one-time passwords (TOTP) to **Laravel Nova 4**. Users can connect an authenticator app, recover access with a single recovery code, and change devices from inside Nova. You can also require a fresh code on selected Nova routes.

This fork started from [Visanduma's 2.2.15 release](https://github.com/pavloniym/nova-two-factor/tree/2.2.15). It keeps the original Composer name and PHP namespace so existing applications can switch by adding a VCS repository.

[Installation](#installation) · [Upgrading](#upgrading-from-2215) · [Configuration](#configuration) · [Screenshots](#screenshots)

![Two-factor setup in Nova with a QR code and a six-digit input](docs/screenshots/setup.png)

## Installation

The package requires PHP 8.x and Laravel Nova 4. Start with an application that already has Nova installed.

**Add this GitHub repository before requiring the package.** The [original Packagist listing](https://packagist.org/packages/visanduma/nova-two-factor) tracks a different repository. Composer reads the releases of this fork directly from GitHub.

```bash
composer config repositories.nova-two-factor vcs https://github.com/pavloniym/nova-two-factor
composer require "visanduma/nova-two-factor:^2.3"
php artisan vendor:publish --provider="Visanduma\NovaTwoFactor\ToolServiceProvider"
```

1. Check `user_model`, `user_table` and `user_id_column` in `config/nova-two-factor.php`. The bundled migrations expect an unsigned big integer user ID. Adjust the published migration before running it if your key type differs.
2. Run `php artisan migrate`.
3. Add the trait to the user model that authenticates with Nova.

```php
use Visanduma\NovaTwoFactor\ProtectWith2FA;

class User extends Authenticatable
{
    use ProtectWith2FA;
}
```

4. Append the middleware to the existing `middleware` array in `config/nova.php`. Keep the existing Nova middleware in place.

```php
\Visanduma\NovaTwoFactor\Http\Middleware\TwoFa::class,
```

5. Add the tool to the array returned by `tools()` in your `NovaServiceProvider`.

```php
new \Visanduma\NovaTwoFactor\NovaTwoFactor(),
```

Open **Two FA** in the Nova sidebar. With the default Nova path, the setup page is at `/nova/nova-two-factor`. Each user activates 2FA individually.

## Upgrading from 2.2.15

Existing confirmed users keep their authenticator keys and recovery codes. Version 2.3.0 requires no new database migration.

If the application already points to this fork and its version constraint accepts 2.3.0, run the following command. Otherwise, use the two Composer commands in [Installation](#installation) first.

```bash
composer update visanduma/nova-two-factor
```

- Deploy the PHP code and the bundled Nova assets together. Rebuild any application-level asset bundle that includes this tool.
- Review your published configuration. Set `use_offline_qr` to `true` for local QR generation. Existing published values take precedence over package defaults.
- If you customized the setup UI, read `secret` from the registration page and `recovery` from the successful confirmation response. Refresh any setup page opened before the upgrade.

## Configuration

See [config/nova-two-factor.php](config/nova-two-factor.php) for all options.

| Option | Default | Effect |
| --- | --- | --- |
| `use_offline_qr` | `true` | Generates the QR image locally. Setting this to `false` sends the setup URI, including the secret, to an external QR service. |
| `showin_sidebar` | `true` | Shows the tool in the Nova sidebar. |
| `enable_max_attempts` | `false` | Enables the attempt limit for the Nova sign-in code. |
| `max_attempts_per_minute` | `3` | Sets the per-user sign-in limit when enabled. Successful verification clears the counter. |
| `reauthorize_urls` | `[]` | Requests a fresh code on matching paths relative to Nova, for example `resources/users/*/edit`. |
| `reauthorize_timeout` | `5` | Sets the time in minutes between verification prompts on matching paths. |

The Vue screens include English and Russian translations. Override individual strings in `lang/vendor/nova-two-factor/{locale}.json`. Keep your existing translations when upgrading.

## Screenshots

All screenshots use demo data. The interface follows the Nova theme and adapts to the width of the content area.

### Connect an authenticator

Scan the [setup QR code](#nova-two-factor) or select manual setup and copy the key into your authenticator. Choose TOTP with SHA-1, six digits and a 30-second period. Enter the code from the app to activate 2FA.

![Manual setup showing the key and TOTP settings in dark mode](docs/screenshots/manual-setup.png)

### Save the recovery code

After confirmation, copy or download the recovery code and store it somewhere safe. The code appears only once. Using it to recover access removes the current 2FA setup.

<img src="docs/screenshots/recovery-code.png" width="520" alt="Recovery code with copy and download actions">

### Manage access

Disabling the sign-in prompt keeps the app linked. To change devices, reset 2FA with your current password and pair the new device. Resetting also invalidates the previous recovery code.

![Settings with two-factor authentication enabled](docs/screenshots/settings.png)

<details>
<summary>Confirm a change to the sign-in setting</summary>

![Unsaved change with cancel and disable actions](docs/screenshots/confirm-change.png)

</details>

| Confirm a protected action | Reset with the current password |
| --- | --- |
| ![Six-digit verification prompt](docs/screenshots/prompt.png) | ![Reset confirmation with password field](docs/screenshots/reset.png) |

<details>
<summary>Mobile screens</summary>

| Setup | Recovery | Settings |
| --- | --- | --- |
| ![Mobile setup](docs/screenshots/mobile-setup.png) | ![Mobile recovery](docs/screenshots/mobile-recovery.png) | ![Mobile settings](docs/screenshots/mobile-settings.png) |

| Invalid code | Reset |
| --- | --- |
| <img src="docs/screenshots/mobile-prompt-error.png" width="320" alt="Inline error after an invalid code"> | <img src="docs/screenshots/mobile-reset.png" width="320" alt="Mobile reset confirmation"> |

</details>

## License

MIT. Based on `visanduma/nova-two-factor` by Visanduma.
