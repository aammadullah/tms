<?php

namespace App\Services;

use App\Models\Translation;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TranslationExportService
{
    public function streamExport(string $locale, array $tags = []): StreamedResponse
    {
        $cacheKey = $this->cacheKey($locale, $tags);
        $json = Cache::tags(['translations', $locale])->get($cacheKey);

        if ($json !== null) {
            return response()->stream(function () use ($json) {
                echo $json;
            }, 200, [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Cache-Control' => 'no-store',
            ]);
        }

        return response()->stream(function () use ($locale, $tags, $cacheKey) {
            $first = true;
            $buffer = '{';

            $query = Translation::query()
                ->select(['t_key','content','id'])
                ->forLocale($locale)
                ->when(!empty($tags), fn($q) => $q->whereHas('tags', fn($t) => $t->whereIn('name', $tags)))
                ->orderBy('id');

            $query->chunkById(2000, function ($rows) use (&$buffer, &$first) {
                foreach ($rows as $row) {
                    if (!$first) {
                        $buffer .= ',';
                    }
                    $first = false;
                    $k = json_encode($row->t_key, JSON_UNESCAPED_UNICODE);
                    $v = json_encode($row->content, JSON_UNESCAPED_UNICODE);
                    $buffer .= $k . ':' . $v;

                    if (strlen($buffer) > 65536) {
                        echo $buffer;
                        $buffer = '';
                        @ob_flush(); @flush();
                    }
                }
            }, 'id');

            $buffer .= '}';
            echo $buffer;

            Cache::tags(['translations', $locale])->put($cacheKey, $buffer, now()->addMinutes((int)config('translation.export_cache_minutes', 10)));
        }, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function cacheKey(string $locale, array $tags): string
    {
        return 'export:' . $locale . ':' . md5(implode(',', $tags));
    }
}
