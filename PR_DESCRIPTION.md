Title: chore(seed): role→permission mapping, Owner account, destructive-permission restrictions, smoke test

Description

This PR centralizes role→permission mapping, tightens destructive-permission scope, and adds a small smoke test to prevent regressions.

What changed

- Role seeder
  - Added resource-based mapping to assign permissions to roles via `RoleSeeder`.
  - Restricted destructive actions (`delete`, `force-delete`) so only the following roles receive them: Owner, Super Admin, Purchasing Manager, Inventory Manager, Finance Manager.
  - Removed `Admin` from the default destructive-permission list to reduce blast radius.

- User seeder
  - Added an `Owner` user seeded by default:
    - email: `owner@example.com`
    - password: `owner123`
  - Note: change this password before deploying to staging/production.

- Permissions seeder
  - Permissions are generated from `HelperController::listPermission()` as `<action> <resource>` by `PermissionSeeder` — unchanged but required to be seeded before `RoleSeeder`.

- Docs
  - `docs/ROLE_PERMISSION_MAP.md` describing the role→resource mapping.

- Tests
  - `tests/Unit/RolePermissionMappingTest.php` — verifies role→permission mapping logic.
  - `tests/Unit/Smoke/DestructivePermissionSmokeTest.php` — quick smoke test to ensure only allowed roles have destructive permissions.

- Local verification
  - Ran full `DatabaseSeeder` locally and verified seeding completed successfully.
  - Ran smoke test locally — passed.

How to test locally

1. Seed permissions and roles (or full DB):

```bash
php artisan db:seed --class=PermissionSeeder
php artisan db:seed --class=RoleSeeder
# or full seeder
php artisan db:seed
```

2. Run the smoke test:

```bash
./vendor/bin/pest --filter DestructivePermissionSmokeTest
```

Security notes / follow-ups

- Change the seeded Owner password before using in any shared/staging/production environment.
- Consider finer-grained control if you want to restrict `delete`/`force-delete` to per-resource rather than per-role.
- There are deprecation warnings about doc-comment metadata in other tests; it's recommended to convert them to PHP 8 attributes in a follow-up.

CI

- CI already runs `./vendor/bin/pest` (see `.github/workflows/tests.yml`) so the new tests will be executed by the pipeline once a PR is opened.

Suggested PR checklist (for reviewer)

- [ ] Confirm `PermissionSeeder` and `RoleSeeder` are idempotent and safe to run on staging.
- [ ] Review the list of roles that received destructive permissions.
- [ ] Confirm Owner account creation is acceptable for staging (or remove if not desired).
- [ ] Run smoke test locally.

Notes

If you'd like I can create the PR automatically if you install and authenticate `gh` locally. Otherwise, open this link to create a PR from the branch we pushed:

https://github.com/ridho15/Duta-Tunggal-ERP/pull/new/feature/roles-permissions-seed-mapping


