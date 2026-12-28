# LBA Linear Hybrid Foundation (overlay)

This is an additive foundation package for the existing `k0d0k/tailadmin-filament` repository. It is not a standalone Laravel installation and does not include vendor dependencies or a generated Composer lockfile.

## Apply

1. Back up the working tree and create a feature branch.
2. Copy the files in this archive into the matching paths in your Laravel project.
3. Replace `app/Providers/ModuleServiceProvider.php`. It preserves legacy `Modules/` discovery and adds `app/Modules/` discovery.
4. In `resources/css/app.css`, add `@import './lba-linear.css';` immediately after `@import 'tailwindcss';`. Change the `--font-sans` value in the existing `@theme` block from `Inter` to `Instrument Sans`.
5. In `resources/views/layouts/tailadmin.blade.php`, change the Google Fonts URL to load Instrument Sans and Noto Sans Arabic, and change the fallback product label from `TailAdmin` to `LBA Admin`. Keep the existing theme bootstrap script and `@vite` calls.
6. Replace `resources/css/filament/admin/theme.css` and `app/Providers/Filament/AdminPanelProvider.php` with the versions in this archive.
7. Review the included `app/Models/User.php` before replacing the current model. Its Filament access rule is stricter: a user needs at least one explicit Spatie permission or the `super_admin` role to enter `/admin`.
8. `App\Providers\ModuleServiceProvider::class` is already registered in `bootstrap/providers.php` in the inspected repository. Do not register it a second time.
9. Build and test:

   ```bash
   composer dump-autoload
   php artisan optimize:clear
   npm run build
   php artisan route:list
   php artisan test
   ```

## Example module

The sample module is available at `/panel/examples` for an authenticated user with the existing `view_any_user` permission and a valid tenant context. The permission is used only to demonstrate server-side route authorization.

## Important

The inspected repository currently uses Laravel 12, Filament 4, and Spatie Permission 6 in its committed `composer.json`. This overlay intentionally does not change dependency constraints or claim a Laravel 13 / Filament 5 upgrade. Perform that major-version upgrade separately, regenerate `composer.lock` with Composer, and run the full test suite before deploying.
