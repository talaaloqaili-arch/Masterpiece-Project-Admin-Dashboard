@php($me = auth()->user())
@if($platform['announcement'])
  <div class="announcement" role="note"><i class="fa-solid fa-bullhorn"></i> {{ $platform['announcement'] }}</div>
@endif
<header>
  <div class="cluster" style="gap:12px">
    @isset($withSidebar)
      <button class="b sm side-toggle" type="button" data-side-toggle aria-label="Open dashboard menu"><i class="fa-solid fa-bars-staggered"></i></button>
    @endisset
    <a class="logo" href="{{ route('home') }}">
      <span class="logo-mark" aria-hidden="true">
        <img class="logo-image" src="{{ asset('images/logo-footer.png') }}" alt="">
      </span>
      <span class="logo-copy">
        <b>{{ $platform['site_name'] }}</b>
        <small>Teach. Learn. Grow.</small>
      </span>
    </a>
  </div>
  <nav id="nav" aria-label="Main">
    <ul>
      <li><a href="{{ request()->routeIs('home') ? '#top' : route('home') }}" @class(['on' => request()->routeIs('home')])>Home</a></li>
      <li><a href="{{ request()->routeIs('home') ? '#explore' : route('explore.skills') }}" @class(['on' => request()->routeIs('explore.skills')])>Explore Skills</a></li>
      <li><a href="{{ request()->routeIs('home') ? '#listings' : route('listings.browse') }}" @class(['on' => request()->routeIs('listings.browse', 'listings.show')])>Browse Listings</a></li>
      <li><a href="{{ request()->routeIs('home') ? '#how-it-works' : route('how') }}" @class(['on' => request()->routeIs('how')])>How It Works</a></li>
      <li><a href="{{ request()->routeIs('home') ? '#about' : route('about') }}" @class(['on' => request()->routeIs('about')])>About Us</a></li>
      @auth
        <li class="nav-auth"><a href="{{ $me->isAdmin() ? route('admin.dashboard') : route('dashboard') }}">My dashboard</a></li>
      @else
        <li class="nav-auth"><a href="{{ route('login') }}">Sign in</a></li>
        <li class="nav-auth"><a href="{{ route('register') }}">Create an account</a></li>
      @endauth
    </ul>
  </nav>
  <div class="nb" id="nb">
    @auth
      @php($unread = $me->unreadNotifications()->count())
      <a class="b theme-toggle bell" href="{{ route('notifications.index') }}" aria-label="Notifications{{ $unread ? " ($unread unread)" : '' }}" title="Notifications">
        <i class="fa-solid fa-bell"></i>
        @if($unread)<span class="dot">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
      </a>
      <a class="b" href="{{ $me->isAdmin() ? route('admin.dashboard') : route('dashboard') }}">
        <i class="fa-solid {{ $me->isAdmin() ? 'fa-user-shield' : 'fa-user' }}"></i>{{ $me->isAdmin() ? 'Admin Panel' : \Illuminate\Support\Str::of($me->name)->before(' ') }}
      </a>
    @else
      <a class="b" href="{{ route('login') }}">Sign in</a>
      @unless(request()->routeIs('register'))
        <a class="b by" href="{{ route('register') }}">Sign Up</a>
      @endunless
    @endauth
    <button class="b theme-toggle" type="button" data-theme-toggle aria-label="Toggle dark mode"><i class="fa-solid fa-moon"></i></button>
    @auth
      <form method="POST" action="{{ route('logout') }}" data-no-loading>
        @csrf
        <button class="b by" type="submit">Logout</button>
      </form>
    @endauth
  </div>
  <button id="mm" type="button" aria-label="Menu" aria-controls="nav"><i class="fa-solid fa-bars"></i></button>
</header>
