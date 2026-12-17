@extends('layouts.admin')

@section('title', __('Products'))

@section('content')
    <x-status />
    <header class="page-header">
        <h2 class="page-header__title">{{ __('Products') }} ({{ $products->total() }})</h2>
        <a class="button" href="{{ route('admin.products.create') }}">{{ __('New product') }}</a>
    </header>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('Title') }}</th>
                    <th scope="col">{{ __('Photos') }}</th>
                    <th scope="col">{{ __('Price') }}</th>
                    <th scope="col">{{ __('Author share') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td><a href="{{ route('admin.products.edit', $product) }}">{{ $product->title }}</a></td>
                        <td>{{ $product->photos_count > 1 ? __('Bundle of :count', ['count' => $product->photos_count]) : $product->photos_count }}</td>
                        <td>{{ $product->price() }}</td>
                        <td>{{ $product->author_share_percent }}%</td>
                        <td><span class="badge badge--{{ $product->active ? 'published' : 'draft' }}">{{ $product->active ? __('On sale') : __('Hidden') }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5">{{ __('No products yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pager', ['paginator' => $products])
@endsection
