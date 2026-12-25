# Nova Two Factor

Add time-based one-time passwords (TOTP) to **Laravel Nova 4 and 5**. Users can connect an authenticator app, recover access with a single recovery code, and change devices from inside Nova. You can also require a fresh code on selected Nova routes.

Starting with 3.0.0, this project is distributed as `pavloniym/nova-two-factor` under the `Pavloniym\NovaTwoFactor` PHP namespace. See the [migration guide](#upgrading-from-2x) if you use `visanduma/nova-two-factor`.

[Installation](#installation) · [Upgrading from 3.x](#upgrading-from-3x) · [Upgrading from 2.x](#upgrading-from-2x) · [Configuration](#configuration) · [Screenshots](#screenshots) · [Tests](#tests-and-coverage)

![Two-factor setup in Nova with a QR code and a six-digit input](docs/screenshots/setup.png)

## Installation

Start with an application that already has Laravel Nova installed and Composer access to the licensed Nova repository. The following combinations are tested.

| PHP | Laravel | Nova | Google2FA Laravel | Google2FA | BaconQrCode |
| --- | --- | --- | --- | --- | --- |
| 8.5 | 13 | 5 | 3 | 9 | 3 |
| 8.4 | 12 | 5 | 3 | 9 | 3 |
| 8.3 | 11 | 4 | 2 | 8 | 2 |

Laravel 11 has reached the end of [security support](https://laravel.com/docs/13.x/releases#support-policy). The Nova 4 row covers existing installations. For new projects, use Nova 5 with a supported Laravel release.

Install the package and publish its configuration, migrations and translations.

```bash
composer require "pavloniym/nova-two-factor:^4.0"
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

## Upgrading from 3.x

**Breaking change.** Enabling or disabling 2FA now requires a current authenticator code, even when the session has already passed verification. The bundled settings screen handles this automatically.

If you maintain a custom client, send a boolean `status` and a six-digit `otp` string to `POST /nova-vendor/nova-two-factor/toggle`. For example, `{"status":false,"otp":"012345"}` preserves the leading zero. On success, use the returned `enabled` value and `message`. A missing or incorrect code returns HTTP 422 and leaves the setting unchanged.

```bash
composer require "pavloniym/nova-two-factor:^4.0" --with-all-dependencies
```

Deploy the PHP code and the bundled Nova assets together. Rebuild any application bundle that embeds this tool and refresh cached assets. The PHP namespace, event classes and database schema are unchanged. Existing 16-character secrets and recovery codes keep working without re-enrollment. New setups use 32-character Base32 keys with the same TOTP settings (SHA-1, six digits, 30 seconds).

## Upgrading from 2.x

Applications on [2.2.15](https://github.com/pavloniym/nova-two-factor/tree/2.2.15) or [2.3.0](https://github.com/pavloniym/nova-two-factor/tree/2.3.0) keep their tables, configuration, routes and view overrides. No new migration or re-enrollment is required.

1. Replace the `Visanduma\NovaTwoFactor\` prefix with `Pavloniym\NovaTwoFactor\` in your user model, Nova middleware, tool registration and any custom integrations. Laravel discovers the new service provider automatically.
2. Update any custom settings client to use the [new toggle request](#upgrading-from-3x).
3. Switch Composer packages in one update. They share the same routes and cannot be installed together.

```bash
composer remove visanduma/nova-two-factor --no-update
composer require "pavloniym/nova-two-factor:^4.0" --no-update
composer update pavloniym/nova-two-factor visanduma/nova-two-factor --with-all-dependencies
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
| `enable_max_attempts` | `true` | Enables per-user attempt limits for 2FA verification, recovery and reset. |
| `max_attempts_per_minute` | `3` | Sets the default number of attempts per user and credential in a 60-second window. |
| `attempt_limits` | All entries are `null` | Overrides the default for `otp`, `recovery` or `password`. |
| `reauthorize_urls` | `[]` | Requests a fresh code on matching paths relative to Nova, for example `resources/users/*/edit`. |
| `reauthorize_timeout` | `5` | Sets the time in minutes between verification prompts on matching paths. |

The Vue screens include English and Russian translations. Override individual strings in `lang/vendor/nova-two-factor/{locale}.json`. Keep your existing translations when upgrading.

### Attempt limits

The package enables limits by default. Existing published settings take precedence, including an explicit `enable_max_attempts` of `false`. You can keep an older configuration file. Missing or `null` entries inherit `max_attempts_per_minute`.

For example, set these values in `config/nova-two-factor.php` to allow five OTP attempts, two recovery attempts and three password attempts per minute.

```php
'enable_max_attempts' => true,
'max_attempts_per_minute' => 5,
'attempt_limits' => [
    'otp' => null,
    'recovery' => 2,
    'password' => 3,
],
```

When enabled, sign-in, setup confirmation, reauthorization and changing the sign-in setting share one OTP counter. Recovery codes and password-based resets each have a separate counter. Users can still recover access after reaching the OTP limit. A successful verification clears only the corresponding counter. Opening a form does not use an attempt.

Requests over the limit receive a `Retry-After` header in seconds. JSON requests receive HTTP 429 with a translated `message`. The sign-in and recovery forms redirect back with a validation error. Use a shared cache when running multiple application servers.

## Authentication events

Register Laravel listeners for the following classes in `Pavloniym\NovaTwoFactor\Events`. Each event extends `TwoFactorEvent` and exposes only `$event->user`. Eloquent users are passed without loaded relationships. The package does not include OTPs, recovery codes or request data in these events.

| Event | When it fires |
| --- | --- |
| `TwoFactorAuthenticated` | Nova accepts the sign-in code. |
| `TwoFactorAuthenticationFailed` | Nova rejects the sign-in attempt. |
| `TwoFactorRateLimited` | An attempt limit blocks a request before verification. This is the only 2FA event for that request. |
| `TwoFactorConfirmationFailed` | Setup confirmation fails validation or verification. |
| `TwoFactorRecoveryFailed` | A submitted recovery code is rejected. |
| `TwoFactorPromptVerified` | The user passes a reauthorization prompt. |
| `TwoFactorPromptFailed` | A reauthorization prompt or a request to change the sign-in setting rejects the submitted code. |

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

To turn 2FA on or off, enter the current six-digit code from your authenticator app and confirm the change. Disabling the sign-in prompt keeps the app linked. To change devices, reset 2FA with your current password and pair the new device. Resetting also invalidates the previous recovery code.

![Settings with two-factor authentication enabled](docs/screenshots/settings.png)

<details>
<summary>Confirm a change to the sign-in setting</summary>

![Confirm disabling 2FA with a six-digit code](docs/screenshots/confirm-change.png)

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

## Frontend development

Nova loads the compiled assets from `dist/`. To rebuild them after editing the Vue screens, run `npm ci` and `npm run production` from the package root. The production build runs `vue-tsc` first. Use `npm run typecheck` to check TypeScript and Vue templates separately.

Use `npm run watch` for local rebuilds. The optional Mix hot-reload server pulls in `websocket-driver` with open advisories. Webpack is pinned to 5.105.4 because [Mix depends on an internal Webpack module](https://github.com/laravel-mix/laravel-mix/issues/3413).

[`resources/js/tool.ts`](resources/js/tool.ts) registers the four Inertia pages exported by the [two-factor module](resources/js/modules/two-factor/index.ts). Each feature keeps its components and composables together. The module shares one OTP form and maps HTTP responses to typed values in `transformers/`. Nova supplies Vue and the HTTP client at runtime.

## Tests and coverage

Run the suites from the package root using one of the [tested combinations](#installation), SQLite, Composer access to Nova and Node.js 22.13+ or 24. PHP coverage also requires Xdebug with coverage enabled or PCOV.

```sh
composer install
npm ci

composer test:coverage
npm run lint
npm run format:check
npm run typecheck
npm run test:coverage
```

For quick runs without coverage, use `composer test` and `npm test`.

The [GitHub Actions workflow](.github/workflows/tests.yml) runs frontend checks on pull requests and pushes to `main`. To enable the PHP matrix on trusted pushes and manual runs, set the repository secret `NOVA_COMPOSER_AUTH` to Composer authentication JSON for `nova.laravel.com`. Without it, the workflow reports a warning and skips the licensed downloads and PHP tests.

Only the isolated Nova 4 job allows Composer to install Laravel 11.57.2 despite its existing advisories. Composer still reports them. The package does not change the application's audit policy.

- PHPUnit and Testbench exercise HTTP routes, middleware, session state, events and real TOTP verification against an in-memory SQLite database. The named foreign key migration is checked through Laravel's MySQL SQL generator in pretend mode. No MySQL server is needed.
- Vitest mounts Vue components in happy-dom and replaces the Nova client at the HTTP boundary. Separate tests exercise the inline scripts in the Blade sign-in form and layout.
- The PHP gate requires 100% of executable lines and methods in `src/`, `config/`, `routes/` and `database/migrations/`. The frontend gate requires 100% of statements, branches, functions and lines in `resources/js/`, excluding type-only declarations. Blade templates are outside both coverage counters.

Open `coverage/php/html/index.html` and `coverage/frontend/index.html` for the reports.

## License

[MIT](LICENSE). Based on `visanduma/nova-two-factor` by Visanduma.
