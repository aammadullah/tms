<?php

namespace App\Console\Commands;

use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateTranslations extends Command
{
    protected $signature = 'translations:seed {count=100000} {--locales=en,fr,es} {--tags=web,mobile,desktop}';
    protected $description = 'Populate database with a large translation dataset';

    public function handle(): int
    {
        $count = (int)$this->argument('count');
        $locales = array_filter(array_map('trim', explode(',', (string)$this->option('locales'))));
        $tags = array_filter(array_map('trim', explode(',', (string)$this->option('tags'))));

        $tagIds = collect($tags)->map(fn($n) => Tag::firstOrCreate(['name'=>$n])->id)->values()->all();

        $batch = 1000;
        $created = 0;

        DB::disableQueryLog();
        while ($created < $count) {
            $rows = [];
            for ($i = 0; $i < $batch && $created < $count; $i++, $created++) {
                $rows[] = [
                    't_key' => 'key.' . $created,
                    'locale' => $locales[array_rand($locales)],
                    'content' => 'Value #' . $created,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            Translation::insert($rows);
        }

        Translation::query()->select('id')->orderBy('id')
            ->chunkById(5000, function ($rows) use ($tagIds) {
                foreach ($rows as $row) {
                    $pick = array_rand($tagIds, rand(1, min(3, count($tagIds))));
                    $pick = is_array($pick) ? $pick : [$pick];
                    foreach ($pick as $idx) {
                        \DB::table('tag_translation')->insert([
                            'translation_id' => $row->id,
                            'tag_id' => $tagIds[$idx],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            });

        $this->info('Done');
        return self::SUCCESS;
    }
}
