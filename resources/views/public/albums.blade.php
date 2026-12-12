@extends('my-gallery::public.layout')

@section('my-gallery-head')
    <x-my-gallery::seo :title="__('my-gallery::public.albums')" :description="__('my-gallery::public.description')" :url="route('my-gallery.albums')" />
@endsection

@section('my-gallery-content')
    <header class="mg-header">
        <h1>{{ __('my-gallery::public.albums') }}</h1>
    </header>

    <x-my-gallery::album-grid :albums="$albums" />
@endsection
