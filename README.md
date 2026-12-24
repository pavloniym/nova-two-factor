# Nova Two Factor

Add time-based one-time passwords (TOTP) to **Laravel Nova 4**. Users can connect an authenticator app, recover access with a single recovery code, and change devices from inside Nova. You can also require a fresh code on selected Nova routes.

Starting with 3.0.0, this project is distributed as `pavloniym/nova-two-factor` under the `Pavloniym\NovaTwoFactor` PHP namespace. See the [migration guide](#upgrading-from-2x) if you use `visanduma/nova-two-factor`.

[Installation](#installation) · [Upgrading](#upgrading-from-2x) · [Configuration](#configuration) · [Screenshots](#screenshots)

![Two-factor setup in Nova with a QR code and a six-digit input](docs/screenshots/setup.png)

## Installation

The package requires PHP 8.x and Laravel Nova 4. Start with an application that already has Nova installed.

For a direct installation from GitHub, add this repository to the application's Composer configuration. Skip this step if your Composer registry already lists the package.

```bash
composer config repositories.nova-two-factor vcs https://github.com/pavloniym/nova-two-factor
```

Install the package and publish its configuration, migrations and translations.

```bash
composer require "pavloniym/nova-two-factor:^3.0"
php artisan vendor:publish --provider="Pavloniym\NovaTwoFactor\ToolServiceProvider"
```

1. Check `user_model`, `user_table` and `user_id_column` in `config/nova-two-factor.php`. The bundled migrations expect an unsigned big integer user ID. Adjust the published migration before running it if your key type differs.
2. Run `php artisan migrate`.
3. Add the trait to the user model that authenticates with Nova.

```php
use Illuminate\Foundation\Auth\User as Authenticatable;
use Pavloniym\NovaTwoFactor\ProtectWith2FA;

class User extends Authenticatable
{
    use ProtectWith2FA;
}
```

4. Append the middleware to the existing `middleware` array in `config/nova.php`. Keep the existing Nova middleware in place.

```php
\Pavloniym\NovaTwoFactor\Http\Middleware\TwoFa::class,
```

5. Add the tool to the array returned by `tools()` in your `NovaServiceProvider`.

```php
new \Pavloniym\NovaTwoFactor\NovaTwoFactor(),
```

Open **Two FA** in the Nova sidebar. With the default Nova path, the setup page is at `/nova/nova-two-factor`. Each user activates 2FA individually.

## Upgrading from 2.x

Version 3.0.0 targets **Nova 4**. Applications on [2.2.15](https://github.com/pavloniym/nova-two-factor/tree/2.2.15) or [2.3.0](https://github.com/pavloniym/nova-two-factor/tree/2.3.0) keep their tables, configuration, routes and view overrides. Existing confirmed users keep their authenticator keys and recovery codes. No new migration or re-enrollment is required.

1. Replace the `Visanduma\NovaTwoFactor\` prefix with `Pavloniym\NovaTwoFactor\` in your user model, Nova middleware, tool registration and any custom integrations. Laravel discovers the new service provider automatically.
2. Keep the existing GitHub repository entry if you install via VCS. Follow [Installation](#installation) to add it if needed.
3. Switch Composer packages in one update. They share the same routes and cannot be installed together.

```bash
composer remove visanduma/nova-two-factor --no-update
composer require "pavloniym/nova-two-factor:^3.0" --no-update
composer update pavloniym/nova-two-factor visanduma/nova-two-factor
```

- If you install with `--no-scripts`, run `composer run-script post-autoload-dump` after switching the imports. Laravel's default script clears the old provider manifest and runs package discovery.
- Deploy the PHP code and the bundled Nova assets together. Refresh cached routes and configuration, then rebuild any application-level asset bundle that includes this tool.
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

## Authentication events

Register Laravel listeners for the following classes in `Pavloniym\NovaTwoFactor\Events`. Each event extends `TwoFactorEvent` and exposes only `$event->user`. Eloquent users are passed without loaded relationships. The package does not include OTPs, recovery codes or request data in these events.

| Event | When it fires |
| --- | --- |
| `TwoFactorAuthenticated` | Nova accepts the sign-in code. |
| `TwoFactorAuthenticationFailed` | Nova rejects the sign-in attempt. |
| `TwoFactorRateLimited` | The sign-in limit blocks a request before verification. This is the only event for that request. |
| `TwoFactorConfirmationFailed` | Setup confirmation fails validation or verification. |
| `TwoFactorRecoveryFailed` | A submitted recovery code is rejected. |
| `TwoFactorPromptVerified` | The user passes a reauthorization prompt. |
| `TwoFactorPromptFailed` | The user fails a reauthorization prompt. |

Use Eloquent model events to track changes to the two-factor settings. Successful setup updates the record and successful recovery deletes it.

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

[MIT](LICENSE). Based on `visanduma/nova-two-factor` by Visanduma.
