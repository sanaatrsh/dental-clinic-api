<?php

namespace App\Console\Commands;

use App\Services\BackupImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('clinic:import {file : Path to the backup JSON exported by the frontend}')]
#[Description('Import a dental clinic backup JSON export into the database')]
class ImportClinicBackup extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(BackupImporter $importer): int
    {
        $path = (string) $this->argument('file');

        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $backup = json_decode((string) file_get_contents($path), true);

        if (! is_array($backup)) {
            $this->error('Invalid backup file: could not decode JSON.');

            return self::FAILURE;
        }

        $counts = $importer->import($backup);

        $this->info('Import complete:');
        foreach ($counts as $entity => $count) {
            $this->line("  - {$entity}: {$count}");
        }

        return self::SUCCESS;
    }
}
