<!DOCTYPE html>
<html lang="en">
  <head>
    @php($platform = app(\App\Services\PlatformSettings::class)->all())
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title inertia>{{ $platform['site_name'] }}</title>
    <meta inertia name="description" content="{{ $platform['site_name'] }} — a student skill-exchange community. {{ $platform['tagline'] }}">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon-black.png') }}?v={{ filemtime(public_path('images/favicon-black.png')) }}">
    <script>
      document.documentElement.classList.add('js');
      try {
        var t = (localStorage.getItem('skillswap_theme') || '').replace(/"/g, '');
        if (t === 'light' || t === 'dark') document.documentElement.dataset.theme = t;
      } catch (e) {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/skillbridge.css') }}?v={{ filemtime(public_path('css/skillbridge.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/emoji-icons.css') }}?v={{ filemtime(public_path('css/emoji-icons.css')) }}">
    @unless(request()->routeIs('login', 'admin.login', 'register'))
      <link rel="stylesheet" href="{{ asset('css/chatbot-widget.css') }}?v={{ filemtime(public_path('css/chatbot-widget.css')) }}">
    @endunless
    @unless(request()->routeIs('admin.*'))
      <link rel="stylesheet" href="{{ asset('css/cookie-consent.css') }}?v={{ filemtime(public_path('css/cookie-consent.css')) }}">
    @endunless
    @if(request()->routeIs('assistant'))
      <script src="{{ asset('js/ollamaService.js') }}"></script>
    @endif
    @inertiaHead
    @vite('resources/js/app.jsx')
  </head>
  <body @class([
    'auth-page' => request()->routeIs('login', 'admin.login', 'register'),
    'registration-page' => request()->routeIs('register'),
  ])>
    @inertia

    @unless(request()->routeIs('login', 'admin.login', 'register'))
      @include('chatbot.widget')
      <script src="{{ asset('js/chatbot-widget.js') }}?v={{ filemtime(public_path('js/chatbot-widget.js')) }}"></script>
    @endunless
    @unless(request()->routeIs('admin.*'))
      @include('partials.cookie-consent')
      <script src="{{ asset('js/cookie-consent.js') }}?v={{ filemtime(public_path('js/cookie-consent.js')) }}"></script>
    @endunless
  </body>
</html>
