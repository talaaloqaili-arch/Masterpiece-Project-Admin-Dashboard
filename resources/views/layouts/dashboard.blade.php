<!DOCTYPE html>
<html lang="en">
  <head>
    @include('partials.head')
    @stack('head')
  </head>
  <body>
    @include('partials.header', ['withSidebar' => true])

    <div class="shell">
      @if(auth()->user()->isAdmin())
        @include('partials.sidebar-admin')
      @else
        @include('partials.sidebar-student')
      @endif

      <main class="content" id="app">
        <div class="page-head">
          <div>
            @hasSection('eyebrow')<span class="tag">@yield('eyebrow')</span>@endif
            <h1>@yield('title')</h1>
            @hasSection('subtitle')<p class="mu">@yield('subtitle')</p>@endif
          </div>
          @hasSection('actions')<div class="cluster">@yield('actions')</div>@endif
        </div>

        @include('partials.flash')
        @yield('content')
      </main>
    </div>

    <dialog id="dlg" aria-modal="true"></dialog>
    <script src="{{ asset('js/skillbridge.js') }}"></script>
    @if(auth()->user()->isAdmin())
      <script src="{{ asset('js/admin/api.js') }}"></script>
    @endif
    @stack('scripts')
  </body>
</html>
