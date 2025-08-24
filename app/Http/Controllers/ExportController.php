<?php

namespace App\Http\Controllers;

use App\Services\TranslationExportService;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    public function __construct(private TranslationExportService $service) {}

    public function export(Request $request)
    {
        $request->validate([
            'locale' => ['required','string','max:10'],
            'tags'   => ['sometimes','string'],
        ]);

        $locale = (string)$request->query('locale');
        $tags = $request->filled('tags')
            ? array_filter(array_map('trim', explode(',', (string)$request->query('tags'))))
            : [];

        return $this->service->streamExport($locale, $tags);
    }
}
