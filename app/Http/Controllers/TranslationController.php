<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class TranslationController extends Controller
{
    public function index(Request $request)
    {
        $query = Translation::query()
            ->with('tags:name')
            ->when($request->filled('locale'), fn($q) => $q->where('locale', (string)$request->query('locale')))
            ->when($request->filled('key'), fn($q) => $q->where('t_key', 'like', (string)$request->query('key') . '%'))
            ->when($request->filled('q'), fn($q) => $q->where('content', 'like', '%' . (string)$request->query('q') . '%'))
            ->when($request->filled('tags'), function ($q) use ($request) {
                $tags = array_filter(array_map('trim', explode(',', (string)$request->query('tags'))));
                $q->whereHas('tags', fn($t) => $t->whereIn('name', $tags));
            })
            ->orderBy('t_key')
            ->limit(min(1000, (int)$request->query('limit', 100)))
            ->offset((int)$request->query('offset', 0));

        return response()->json($query->get(['id','t_key','locale','content','updated_at']));
    }

    public function show(Translation $translation)
    {
        return response()->json($translation->load('tags:name'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            't_key'   => ['required','string','max:255'],
            'locale'  => ['required','string','max:10'],
            'content' => ['required','string'],
            'tags'    => ['array'],
            'tags.*'  => ['string','max:50'],
        ]);

        return DB::transaction(function () use ($data) {
            $translation = Translation::updateOrCreate(
                ['t_key' => $data['t_key'], 'locale' => $data['locale']],
                ['content' => $data['content']]
            );

            if (!empty($data['tags'])) {
                $tagIds = collect($data['tags'])->unique()->map(
                    fn($name) => Tag::firstOrCreate(['name' => $name])->id
                )->all();
                $translation->tags()->sync($tagIds);
            }

            Cache::tags(['translations', $translation->locale])->flush();
            return response()->json($translation->load('tags:name'), 201);
        });
    }

    public function update(Request $request, Translation $translation)
    {
        $data = $request->validate([
            'content' => ['sometimes','required','string'],
            't_key'   => ['sometimes','required','string','max:255'],
            'locale'  => ['sometimes','required','string','max:10'],
            'tags'    => ['sometimes','array'],
            'tags.*'  => ['string','max:50'],
        ]);

        return DB::transaction(function () use ($data, $translation) {
            $translation->fill($data)->save();
            if (array_key_exists('tags', $data)) {
                $tagIds = collect($data['tags'] ?? [])->unique()->map(
                    fn($name) => Tag::firstOrCreate(['name' => $name])->id
                )->all();
                $translation->tags()->sync($tagIds);
            }
            Cache::tags(['translations', $translation->locale])->flush();
            return response()->json($translation->load('tags:name'));
        });
    }

    public function destroy(Translation $translation)
    {
        $locale = $translation->locale;
        $translation->tags()->detach();
        $translation->delete();
        Cache::tags(['translations', $locale])->flush();
        return response()->json(['deleted' => true]);
    }
}
