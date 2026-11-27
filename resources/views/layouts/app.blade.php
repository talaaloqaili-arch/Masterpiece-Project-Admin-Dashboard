<!DOCTYPE html>
<html lang="en">
  <head>
    @include('partials.head')
    @stack('head')
  </head>
  <body @class([
    'auth-page' => request()->routeIs('login', 'register'),
    'registration-page' => request()->routeIs('register'),
  ])>
    @include('partials.header')

    <main id="app">
      @if(session('success') || session('error'))
        <div class="wrap" style="padding-bottom:0;padding-top:24px">@include('partials.flash', ['hideErrorSummary' => true])</div>
      @endif
      @yield('content')
    </main>

    @include('partials.footer')

    <dialog id="dlg" aria-modal="true"></dialog>
    <script src="{{ asset('js/skillbridge.js') }}"></script>
    @stack('scripts')
  </body>
</html>
