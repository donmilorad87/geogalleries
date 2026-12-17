<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Services\TranslationCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Languages and their translations (admin portal). English is the source language: its keys are the terms. */
class LanguageController extends Controller
{
    public function __construct(private readonly TranslationCatalog $catalog) {}

    public function index(): View
    {
        $total = count($this->catalog->terms());
        $languages = Language::orderByRaw('code = ? desc', [Language::SOURCE])->orderBy('code')->get()
            ->each(fn (Language $language) => $language->setAttribute('progress', $language->code === Language::SOURCE
                ? 100 : (int) floor(100 * $this->translatedCount($language->code) / max(1, $total))));

        return view('admin.languages.index', ['languages' => $languages, 'total' => $total]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^[a-z]{2,3}(-[A-Z]{2})?$/', 'unique:languages,code'],
            'name' => ['required', 'string', 'max:60'],
        ]);
        Language::create($data + ['is_active' => false]); // activate once translated

        return redirect()->route('admin.languages.edit', $data['code'])->with('status', __('Language added. Translate its terms, then activate it.'));
    }

    public function edit(Request $request, Language $language): View
    {
        abort_if($language->code === Language::SOURCE, 404);
        $missingOnly = $request->boolean('missing');
        $rows = collect($this->catalog->terms())
            ->map(fn (string $english, string $key) => ['key' => $key, 'hash' => sha1($key), 'english' => $english,
                'value' => $this->catalog->translationFor($language->code, $key)])
            ->when($missingOnly, fn ($rows) => $rows->whereNull('value'))
            ->values();

        return view('admin.languages.edit', ['language' => $language, 'rows' => $rows, 'missingOnly' => $missingOnly]);
    }

    public function update(Request $request, Language $language): RedirectResponse
    {
        abort_if($language->code === Language::SOURCE, 404);
        $data = $request->validate([
            'translations' => ['required', 'array'],
            'translations.*' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->catalog->save($language->code, $data['translations']);

        return back()->with('status', __('Translations saved.'));
    }

    public function toggle(Language $language): RedirectResponse
    {
        abort_if($language->code === Language::SOURCE, 422, 'The source language is always active.');
        $language->update(['is_active' => ! $language->is_active]);

        return back()->with('status', __('Language saved.'));
    }

    public function destroy(Language $language): RedirectResponse
    {
        abort_if(in_array($language->code, [Language::SOURCE, config('app.locale')], true), 422, 'The source and default languages cannot be deleted.');
        $language->delete(); // its translations cascade

        return redirect()->route('admin.languages.index')->with('status', __('Language deleted.'));
    }

    private function translatedCount(string $locale): int
    {
        return collect(array_keys($this->catalog->terms()))->filter(fn (string $key) => $this->catalog->translationFor($locale, $key) !== null)->count();
    }
}
