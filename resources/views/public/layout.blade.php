{{--
    Wraps every public page. config('my-gallery.public.layout'):
      null                                   -> this standalone HTML page
      'component-name'                       -> <x-component-name> with the page in its slot
      ['view' => ..., 'section' => ...]      -> that view, with the page in that section
    In the last two modes the SEO tags and assets are rendered at the top of the page content;
    sites that want them in <head> can place <x-my-gallery::seo> / <x-my-gallery::assets /> there themselves.
--}}
@php($layout = config('my-gallery.public.layout'))

@section('my-gallery-body')
    <div class="mg">
        <nav class="mg-nav" aria-label="{{ __('my-gallery::public.title') }}">
            <a href="{{ route('my-gallery.index') }}" @if(request()->routeIs('my-gallery.index')) aria-current="page" @endif>{{ __('my-gallery::public.all_galleries') }}</a>
            <a href="{{ route('my-gallery.albums') }}" @if(request()->routeIs('my-gallery.albums')) aria-current="page" @endif>{{ __('my-gallery::public.albums') }}</a>
        </nav>
        @yield('my-gallery-content')
    </div>
@endsection

@if (is_array($layout))
    @section($layout['section'] ?? 'content')
        <x-my-gallery::assets />
        @yield('my-gallery-head')
        @yield('my-gallery-body')
    @endsection
    @include($layout['view'])
@elseif (is_string($layout) && $layout !== '')
    <x-dynamic-component :component="$layout">
        <x-my-gallery::assets />
        @yield('my-gallery-head')
        @yield('my-gallery-body')
    </x-dynamic-component>
@else
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @yield('my-gallery-head')
    <x-my-gallery::assets />
</head>
<body class="mg-page">
    <main>
        @yield('my-gallery-body')
    </main>
</body>
</html>
@endif
