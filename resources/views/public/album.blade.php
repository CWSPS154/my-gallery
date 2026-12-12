@extends('my-gallery::public.layout')

@section('my-gallery-head')
    <x-my-gallery::seo
        :title="$album->name"
        :description="filled($album->description) ? $album->description : __('my-gallery::public.default_description', ['title' => $album->name])"
        :url="route('my-gallery.album', $album)"
        :image="$album->coverUrl()" />
@endsection

@section('my-gallery-content')
    <header class="mg-header">
        <h1>{{ $album->name }}</h1>
        @if (filled($album->description))
            <p class="mg-description">{!! nl2br(e($album->description)) !!}</p>
        @endif
    </header>

    <x-my-gallery::gallery-grid :galleries="$galleries" />
@endsection
