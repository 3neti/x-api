# x-api

Work in progress: a Laravel gateway for vendor integrations. Do not enable it for payment traffic before the integration is released and commissioned.

The package supplies a driver registry, named connection resolver, and merchant, machine and product registry. Connections are host configuration; keep provider credentials out of source control. The application chooses and enables its connections explicitly.

The x-IoT registry importer reads the configured source database and writes to an empty x-api registry. Preview with `php artisan x-api:import-iot-registry --source=SOURCE --no-interaction`. Only after reviewing the result, add `--apply` to copy the records. It never deletes or updates the source. Run migrations on an isolated target before testing an import. Import refuses a nonempty target. Imported machines retain the legacy partner-client ID for review but are not commissioned: assign the correct client in the destination before enabling them.

See [the plan](docs/PLAN.md) and [compass](docs/COMPASS.md). The machine-sale adapter and full host commissioning remain under development.
