<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class StorageSnapshotSeeder extends Seeder
{
    private const DIRECTORIES = ['public', 'proofs'];

    public function run(): void
    {
        $source = database_path('seeders/data/storage/app');
        $target = storage_path('app');

        foreach (self::DIRECTORIES as $directory) {
            $sourceDirectory = $source.'/'.$directory;
            $targetDirectory = $target.'/'.$directory;

            if (! is_dir($sourceDirectory)) {
                continue;
            }

            File::ensureDirectoryExists($targetDirectory);

            foreach (File::allFiles($sourceDirectory) as $file) {
                if ($file->getFilename() === '.gitignore') {
                    continue;
                }

                $destination = $targetDirectory.'/'.$file->getRelativePathname();

                if (File::exists($destination)) {
                    continue;
                }

                File::ensureDirectoryExists(dirname($destination));
                File::copy($file->getPathname(), $destination);
            }
        }
    }
}
