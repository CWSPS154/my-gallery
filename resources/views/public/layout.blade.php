{{--
    Wraps every public page. config('my-gallery.public.layout'):
      null                                            -> this standalone HTML page
      'component-name'                                -> <x-component-name> with the page in its slot
      ['view' => ..., 'section' => ..., 'head' => ?]  -> that view, with the page in that section
    With a site layout the head tags (SEO + assets) are pushed to the stack named by the array's 'head' key or
    config('my-gallery.public.head_stack'), and component layouts also get them as a `head` slot.
    With no stack configured they fall back to the top of the page content.
--}}
@php
    $layout = config('my-gallery.public.layout');
    $headStack = (is_array($layout) ? ($layout['head'] ?? null) : null) ?? config('my-gallery.public.head_stack');
    $headStack = is_string($headStack) && $headStack !== '' ? $headStack : null;
@endphp

@section('my-gallery-head-tags')
    @yield('my-gallery-head')
    <x-my-gallery::assets />
@endsection

@section('my-gallery-body')
    <div class="mg">
        <nav class="mg-nav" aria-label="{{ __('my-gallery::public.title') }}">
            <a href="{{ route('my-gallery.index') }}" @if(request()->routeIs('my-gallery.index')) aria-current="page" @endif>{{ __('my-gallery::public.all_galleries') }}</a>
            <a href="{{ route('my-gallery.albums') }}" @if(request()->routeIs('my-gallery.albums')) aria-current="page" @endif>{{ __('my-gallery::public.albums') }}</a>
        </nav>
        @yield('my-gallery-content')
    </div>
@endsection

@if ($layout && $headStack)
    @push($headStack)
        @yield('my-gallery-head-tags')
    @endpush
@endif

@if (is_array($layout))
    @section($layout['section'] ?? 'content')
        @unless ($headStack)
            @yield('my-gallery-head-tags')
        @endunless
        @yield('my-gallery-body')
    @endsection
    @include($layout['view'])
@elseif (is_string($layout) && $layout !== '')
    <x-dynamic-component :component="$layout">
        @if ($headStack)
            <x-slot:head>@yield('my-gallery-head-tags')</x-slot:head>
        @else
            @yield('my-gallery-head-tags')
        @endif
        @yield('my-gallery-body')
    </x-dynamic-component>
@else
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @yield('my-gallery-head-tags')
</head>
<body class="mg-page">
    <main>
        @yield('my-gallery-body')
    </main>
</body>
</html>
@endif
