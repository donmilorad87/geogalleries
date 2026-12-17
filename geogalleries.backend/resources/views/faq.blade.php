@extends('layouts.app')

@section('title', __('Frequently asked questions'))
@section('main-class', 'site-main--narrow')

@section('content')
    <h2>{{ __('Frequently asked questions') }}</h2>
    @forelse ($faqs as $faq)
        <details class="faq">
            <summary class="faq__question">{{ $faq->question }}</summary>
            <div class="faq__answer">
                @foreach (preg_split('/\n\s*\n/', trim($faq->answer)) as $paragraph)
                    <p>{!! nl2br(e($paragraph)) !!}</p>
                @endforeach
            </div>
        </details>
    @empty
        <p>{{ __('No questions yet.') }}</p>
    @endforelse
@endsection
