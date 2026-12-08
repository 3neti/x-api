<?php

declare(strict_types=1);

namespace LBHurtado\XApi\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use LBHurtado\XApi\Registry\ImportLegacyRegistry;
use Throwable;

final class ImportLegacyRegistryCommand extends Command
{
    protected $signature = 'x-api:import-iot-registry {--source= : Configured source database connection} {--apply : Write the import; otherwise only preview}';

    protected $description = 'Preview or import an x-IoT registry into an empty x-api registry';

    public function handle(ImportLegacyRegistry $import): int
    {
        $source = $this->option('source');
        if (! is_string($source) || $source === '' || config('database.connections.'.$source) === null) {
            $this->error('Choose an existing source database connection with --source.');

            return self::FAILURE;
        }
        try {
            $result = $import->import(DB::connection($source), ! $this->option('apply'));
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Registry import failed; no partial import should be used. Check the logs.');

            return self::FAILURE;
        }
        $this->info(($this->option('apply') ? 'Imported' : 'Previewed').sprintf(' %d merchants, %d machines and %d products.', $result['merchants'], $result['machines'], $result['products']));

        return self::SUCCESS;
    }
}
