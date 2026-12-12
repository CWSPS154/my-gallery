@extends('my-gallery::public.layout')

@section('my-gallery-head')
    <x-my-gallery::seo :title="__('my-gallery::public.title')" :description="__('my-gallery::public.description')" :url="route('my-gallery.index')" />
@endsection

@section('my-gallery-content')
    <header class="mg-header">
        <h1>{{ __('my-gallery::public.title') }}</h1>
    </header>

    @if ($showFeatured)
        <x-my-gallery::featured :limit="6" />
    @endif

    <form class="mg-filters" method="get" action="{{ route('my-gallery.index') }}" role="search">
        <label>
            <span>{{ __('my-gallery::public.search') }}</span>
            <input type="search" name="search" value="{{ $search }}" placeholder="{{ __('my-gallery::public.search_placeholder') }}">
        </label>
        @if ($albums->isNotEmpty())
            <label>
                <span>{{ __('my-gallery::public.album') }}</span>
                <select name="album">
                    <option value="">{{ __('my-gallery::public.all_albums') }}</option>
                    @foreach ($albums as $option)
                        <option value="{{ $option->slug }}" @selected($option->slug === $album)>{{ $option->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label>
            <span>{{ __('my-gallery::public.sort') }}</span>
            <select name="sort">
                @foreach ($sorts as $option)
                    <option value="{{ $option }}" @selected($option === $sort)>{{ __('my-gallery::public.sort.'.$option) }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit">{{ __('my-gallery::public.apply') }}</button>
    </form>

    <x-my-gallery::gallery-grid :galleries="$galleries" />
@endsection
