<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Language;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** FAQ entries per language: list (one language at a time), add, edit, delete; position orders them. */
class FaqController extends Controller
{
    public function index(Request $request): View
    {
        $locale = $request->validate(['locale' => ['nullable', Rule::exists('languages', 'code')]])['locale'] ?? Language::SOURCE;

        return view('admin.faqs.index', [
            'locale' => $locale,
            'languages' => Language::orderBy('name')->pluck('name', 'code'),
            'faqs' => Faq::where('locale', $locale)->ordered()->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.faqs.form', [
            'faq' => new Faq(['locale' => $request->query('locale', Language::SOURCE)]),
            'languages' => Language::orderBy('name')->pluck('name', 'code'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $faq = Faq::create($this->validated($request));

        return redirect()->route('admin.faqs.index', ['locale' => $faq->locale])->with('status', __('Question added.'));
    }

    public function edit(Faq $faq): View
    {
        return view('admin.faqs.form', ['faq' => $faq, 'languages' => Language::orderBy('name')->pluck('name', 'code')]);
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $faq->update($this->validated($request));

        return redirect()->route('admin.faqs.index', ['locale' => $faq->locale])->with('status', __('Question saved.'));
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return redirect()->route('admin.faqs.index', ['locale' => $faq->locale])->with('status', __('Question deleted.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'locale' => ['required', Rule::exists('languages', 'code')],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:10000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);
        $data['position'] ??= 0;

        return $data;
    }
}
