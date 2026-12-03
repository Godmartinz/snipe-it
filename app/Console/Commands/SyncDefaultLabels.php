<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use App\Models\DefaultLabel;
use Illuminate\Support\Facades\DB;

class SyncDefaultLabels extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'snipeit:sync-default-labels';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize default label templates with the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $path = database_path('data/default_labels.json');

        if (!file_exists($path)) {
            $this->error('Default Labels JSON file not found.');

            return self::FAILURE;
        }

        try {
            $labels = json_decode(file_get_contents($path), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->error('Invalid JSON. ' . json_last_error_msg());
            }
        } catch (\JsonException $e) {
            $this->error('Invalid Default labels JSON: ' . $e->getMessage());

            return self::FAILURE;
        }
        if (!is_array($labels) || !array_is_list($labels) || empty($labels)) {
            $this->error('Default Labels JSON file is empty.');

            return self::FAILURE;
        }
        if (!collect($labels)->contains(fn($label) => $label['id'] == 1 && $label['name'] === 'DefaultLabel')) {

            $this->error('The Default Label template (ID 1) is missing.');

            return self::FAILURE;
        }

        $validator = Validator::make($labels, [
            '*.id' => 'required|integer|min:1|distinct',
            '*.name' => 'required|string|max:255',
            '*.brand' => 'nullable|string|max:255',
            '*.type' => 'required|in:sheet,tape',
            '*.config_snapshot' => 'required|array',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $created = 0;
        $updated = 0;
        $unchanged = 0;

        DB::transaction(function () use ($labels, &$created, &$updated, &$unchanged) {
            foreach ($labels as $label) {
                $defaultLabel = DefaultLabel::updateOrCreate(
                    ['id' => $label['id']],
                    [
                        'name' => $label['name'],
                        'brand' => $label['brand'],
                        'type' => $label['type'],
                        'config_snapshot' => $label['config_snapshot'],
                    ],
                );

                if ($defaultLabel->wasRecentlyCreated) {
                    $created++;
                } elseif ($defaultLabel->wasChanged()) {
                    $updated++;
                } else {
                    $unchanged++;
                }
            }
        });

        $this->info('Default label templates synchronized.');
        $this->info('Created: ' . $created);
        $this->info('Updated: ' . $updated);
        $this->info('Unchanged: ' . $unchanged);

        return self::SUCCESS;
    }
}
