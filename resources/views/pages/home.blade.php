@extends('layouts.app')
@section('title', 'Student Skill-Exchange Community')

@section('content')
  <section class="wrap hero" id="top">
    <div>
      <div class="tag">Made for curious students</div>
      <h1>Share Your Skills.<br>Learn Something <span class="hero-accent">New.</span></h1>
      <p class="mu">
        Meet university students who want to learn what you know. Swap practical skills,
        build your confidence, and grow together—one exchange at a time.
      </p>
      <div class="row">
        <a class="b by lg" href="#listings">Browse skill listings <i class="fa-solid fa-arrow-right"></i></a>
        <a class="b lg" href="#how-it-works">How it works</a>
      </div>
      <div class="stat-strip" aria-label="Community statistics">
        <div><b>{{ $stats['students'] }}</b><span>Active students</span></div>
        <div><b>{{ $stats['listings'] }}</b><span>Open listings</span></div>
        <div><b>{{ $stats['exchanges'] }}</b><span>Skill exchanges</span></div>
      </div>
    </div>
    <figure class="hv">
      <span class="chip c1"><i class="fa-solid fa-code"></i>Python</span>
      <span class="chip c2"><i class="fa-solid fa-pen-ruler"></i>Figma</span>
      <span class="sw"><i class="fa-solid fa-right-left"></i></span>
      <svg viewBox="0 0 480 440" role="img" aria-label="Two students exchanging skills across a bridge">
        <circle cx="240" cy="230" r="170" style="fill:var(--y)" opacity=".18"/>
        <rect x="62" y="312" width="16" height="128" rx="4" style="fill:var(--tx)" opacity=".15"/>
        <rect x="402" y="312" width="16" height="128" rx="4" style="fill:var(--tx)" opacity=".15"/>
        <path d="M50 300Q240 120 430 300" fill="none" style="stroke:var(--y)" stroke-width="7" stroke-linecap="round"/>
        <g style="stroke:var(--tx)" stroke-width="2" opacity=".3"><path d="M110 252V300M175 221V300M240 210V300M305 221V300M370 252V300"/></g>
        <rect x="20" y="300" width="440" height="12" rx="6" style="fill:var(--tx)"/>
        <path d="M0 365q30-14 60 0t60 0 60 0 60 0 60 0 60 0 60 0 60 0V440H0z" style="fill:var(--y)" opacity=".3"/>
        <path d="M0 400q30-14 60 0t60 0 60 0 60 0 60 0 60 0 60 0 60 0V440H0z" style="fill:var(--y)" opacity=".35"/>
        <path d="M95 300v-44a30 30 0 0 1 30-30 30 30 0 0 1 30 30v44z" style="fill:var(--tx)"/>
        <circle cx="125" cy="190" r="24" fill="#f2c29b"/>
        <path d="M101 186a24 24 0 0 1 48 0c-10-8-30-10-48 0z" fill="#2b2118"/>
        <path d="M325 300v-44a30 30 0 0 1 30-30 30 30 0 0 1 30 30v44z" style="fill:var(--y)"/>
        <circle cx="355" cy="190" r="24" fill="#d9a37a"/>
        <path d="M331 190a24 24 0 0 1 48 0v14c0-16-8-22-24-22s-24 6-24 22z" fill="#5a3a22"/>
      </svg>
      <figcaption>Different strengths. A shared way forward.</figcaption>
    </figure>
    <div class="hero-benefits" aria-label="SkillBridge benefits">
      <div class="hero-benefit">
        <span class="hero-benefit-icon"><i class="fa-solid fa-chalkboard-user"></i></span>
        <div><b>Peer instruction</b><small>Learn from fellow students</small></div>
      </div>
      <div class="hero-benefit">
        <span class="hero-benefit-icon"><i class="fa-solid fa-coins"></i></span>
        <div><b>Fair skill credits</b><small>Teach to earn, learn to spend</small></div>
      </div>
      <div class="hero-benefit">
        <span class="hero-benefit-icon"><i class="fa-solid fa-clock"></i></span>
        <div><b>Learn at your pace</b><small>Sessions that fit your schedule</small></div>
      </div>
      <div class="hero-benefit">
        <span class="hero-benefit-icon"><i class="fa-solid fa-people-group"></i></span>
        <div><b>Community support</b><small>Grow together, skill by skill</small></div>
      </div>
    </div>
  </section>

  <section class="wrap quick-search" id="explore">
    <span class="tag">Discover the community</span>
    <h2>What would you like to learn?</h2>
    <form class="quick-search-form" method="GET" action="{{ route('listings.browse') }}" role="search" data-no-loading>
      <label class="sr-only" for="homeSkillSearch">Search skills and topics</label>
      <input id="homeSkillSearch" name="q" class="inp" placeholder="Try programming, design, languages..." maxlength="100">
      <button class="b by" type="submit">Search skills</button>
    </form>
    @if($categories->isNotEmpty())
      <div class="tabs" aria-label="Popular categories">
        @foreach($categories as $category)
          <a class="tab" href="{{ route('listings.browse', ['category' => $category->slug]) }}">
            <i class="fa-solid {{ $category->icon() }}"></i> {{ $category->name }}
          </a>
        @endforeach
      </div>
    @endif
  </section>

  <section class="concept" id="about">
    <div>
      <span class="tag">A little give. A lot of growth.</span>
      <h2>I teach what I know,<br>and I learn what I need.</h2>
    </div>
    <div class="cbox">
      <p class="mu" style="font-size:15px">
        You don’t have to be an expert to have something worth sharing. Bring a skill,
        a little curiosity, and a willingness to help someone else.
      </p>
      <div class="pills">
        <div class="pill">Your Python</div>
        <span><i class="fa-solid fa-right-left"></i></span>
        <div class="pill">Their Figma</div>
      </div>
    </div>
  </section>

  <section class="wrap" id="how-it-works">
    <span class="tag">How It Works</span>
    <h2>Three simple steps. A two-way win.</h2>
    @include('pages._steps')
  </section>

  <section class="alt ai-promo">
    <div class="wrap">
      <span class="tag">Learn with AI</span>
      <h2>A learning partner for your next step.</h2>
      <p class="mu">Generate a step-by-step learning roadmap for any skill, saved to your dashboard — or ask the local AI assistant a question.</p>
      <div class="row" style="margin-top:20px">
        <a class="b by lg" href="{{ auth()->check() ? route('roadmaps.index') : route('register') }}">Create a roadmap <i class="fa-solid fa-arrow-right"></i></a>
        <a class="b lg" href="{{ route('assistant') }}">Open AI Assistant</a>
      </div>
    </div>
  </section>

  <section class="alt popular-section" id="listings">
    <div class="wrap">
      <span class="tag">Popular right now</span>
      <h2>Your next skill starts with a peer.</h2>
      @if($popular->isEmpty())
        <x-empty icon="fa-seedling" title="No listings yet">Be the first to share a skill with the community.</x-empty>
      @else
        <div class="grid">
          @foreach($popular as $listing)
            <x-listing-card :listing="$listing" />
          @endforeach
        </div>
      @endif
      <div style="text-align:center">
        <a class="b lg" href="{{ route('listings.browse') }}">Explore all listings</a>
      </div>
    </div>
  </section>

  @include('pages._join')
@endsection
