@extends('my-gallery::public.layout')

@section('my-gallery-head')
    <x-my-gallery::seo :gallery="$gallery" />
@endsection

@section('my-gallery-content')
    <header class="mg-header">
        @if ($gallery->album)
            <p class="mg-eyebrow"><a href="{{ route('my-gallery.album', $gallery->album) }}">{{ $gallery->album->name }}</a></p>
        @endif
        <h1>{{ $gallery->formated_title }}</h1>
        @if (filled($gallery->date))
            <p class="mg-meta"><time datetime="{{ $gallery->date }}">{{ \Illuminate\Support\Carbon::parse($gallery->date)->translatedFormat('j F Y') }}</time></p>
        @endif
        @if (filled($gallery->description))
            <p class="mg-description">{!! nl2br(e($gallery->description)) !!}</p>
        @endif
    </header>

    <x-my-gallery::gallery :gallery="$gallery" />
@endsection
