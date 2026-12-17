<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthorEarning;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** What Geo Galleries owes each author from photo sales; paid out by hand (bank transfer), then marked here. */
class EarningController extends Controller
{
    public function index(): View
    {
        return view('admin.earnings.index', [
            'owed' => AuthorEarning::whereNull('paid_out_at')->whereNotNull('author_id')
                ->selectRaw('author_id, currency, SUM(amount_cents) AS total_cents, COUNT(*) AS sales, MAX(id) AS up_to_id')
                ->groupBy('author_id', 'currency')->with('author:id,username,email')->get(),
            'history' => AuthorEarning::whereNotNull('paid_out_at')->with('order:id,product_title')->latest('paid_out_at')->limit(50)->get(),
        ]);
    }

    /** Only the row the admin saw (its currency, up to its newest earning): a sale recorded since stays owed. */
    public function payout(Request $request, User $author): RedirectResponse
    {
        $data = $request->validate(['currency' => ['required', Rule::in(Setting::CURRENCIES)], 'up_to_id' => ['required', 'integer', 'min:1']]);
        $count = AuthorEarning::whereNull('paid_out_at')->where('author_id', $author->id)
            ->where('currency', $data['currency'])->where('id', '<=', $data['up_to_id'])->update(['paid_out_at' => now()]);

        return back()->with('status', trans_choice(':count earning marked as paid out.|:count earnings marked as paid out.', $count, ['count' => $count]));
    }
}
