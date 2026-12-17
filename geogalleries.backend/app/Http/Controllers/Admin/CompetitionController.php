<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\CompetitionEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompetitionController extends Controller
{
    public function index(): View
    {
        return view('admin.competitions.index', [
            'competitions' => Competition::withCount('entries')->orderByDesc('ends_at')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.competitions.form', ['competition' => new Competition]);
    }

    public function store(Request $request): RedirectResponse
    {
        $competition = Competition::create($this->validated($request));

        return redirect()->route('admin.competitions.show', $competition)->with('status', __('Competition created.'));
    }

    public function edit(Competition $competition): View
    {
        return view('admin.competitions.form', ['competition' => $competition]);
    }

    /** Dates can change at any time (e.g. extend voting); votes and entries are kept. */
    public function update(Request $request, Competition $competition): RedirectResponse
    {
        $competition->update($this->validated($request));

        return redirect()->route('admin.competitions.show', $competition)->with('status', __('Competition saved.'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);
    }

    /** Every entry with its live vote count, whatever the gallery's status. */
    public function show(Competition $competition): View
    {
        return view('admin.competitions.show', [
            'competition' => $competition,
            'entries' => $competition->entries()->with(['gallery' => fn ($query) => $query->withCover()->with('user:id,username,is_site')])
                ->withCount('votes')->orderByDesc('votes_count')->orderBy('id')->get(),
        ]);
    }

    public function destroy(Competition $competition): RedirectResponse
    {
        $competition->delete();

        return redirect()->route('admin.competitions.index')->with('status', __('Competition deleted.'));
    }

    public function destroyEntry(Competition $competition, CompetitionEntry $entry): RedirectResponse
    {
        abort_unless($entry->competition_id === $competition->id, 404);
        $entry->delete(); // its votes cascade

        return back()->with('status', __('Entry removed.'));
    }
}
