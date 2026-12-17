@extends('layouts.admin')

@section('title', __('Author earnings'))

@section('content')
    <x-status />
    <section class="card" aria-labelledby="owed-title">
        <h2 class="card__title" id="owed-title">{{ __('Owed to authors') }}</h2>
        <p class="field__hint">{{ __('Pay each author (e.g. by bank transfer), then mark their earnings as paid out.') }}</p>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('Author') }}</th>
                        <th scope="col">{{ __('E-mail') }}</th>
                        <th scope="col">{{ __('Sales') }}</th>
                        <th scope="col">{{ __('Owed') }}</th>
                        <th scope="col">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($owed as $row)
                        <tr>
                            <td><a href="{{ route('admin.users.show', $row->author) }}">{{ $row->author->username }}</a></td>
                            <td>{{ $row->author->email }}</td>
                            <td>{{ $row->sales }}</td>
                            <td>{{ \App\Support\Money::format((int) $row->total_cents, $row->currency) }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.earnings.payout', $row->author) }}" data-confirm="{{ __('Mark everything owed to :author as paid out?', ['author' => $row->author->username]) }}">
                                    @csrf
                                    <input type="hidden" name="currency" value="{{ $row->currency }}">
                                    <input type="hidden" name="up_to_id" value="{{ $row->up_to_id }}">
                                    <button class="button button--success button--small" type="submit">{{ __('Mark paid out') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">{{ __('Nothing is owed.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card" aria-labelledby="history-title">
        <h2 class="card__title" id="history-title">{{ __('Recently paid out') }}</h2>
        <ul class="row-list">
            @forelse ($history as $earning)
                <li class="row-list__item">
                    <div class="row-list__main">
                        <span class="row-list__title">{{ $earning->author_name }} · {{ $earning->amount() }}</span>
                        <span class="row-list__meta">{{ $earning->order->product_title }} · {{ $earning->paid_out_at->format('Y-m-d') }}</span>
                    </div>
                </li>
            @empty
                <li>{{ __('Nothing paid out yet.') }}</li>
            @endforelse
        </ul>
    </section>
@endsection
