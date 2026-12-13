@extends('layouts.app')
@section('title', $listing->title)

@section('content')
  @php($me = auth()->user())
  <section class="wrap">
    <a class="mu small" href="{{ route('listings.browse') }}"><i class="fa-solid fa-arrow-left"></i> Back to listings</a>

    <div class="cols-wide mt">
      <div class="stack">
        <div class="panel">
          <div class="cluster mb">
            <x-badge :status="$listing->listing_type">{{ $listing->isOffer() ? 'Offering to teach' : 'Looking to learn' }}</x-badge>
            <span class="badge"><i class="fa-solid {{ $listing->skill->category->icon() }}"></i> {{ $listing->skill->category->name }}</span>
            @unless($listing->isActive())<x-badge status="inactive" />@endunless
          </div>
          <h2>{{ $listing->title }}</h2>
          <div class="wants mb"><i class="fa-solid fa-tag"></i> SKILL: {{ $listing->skill->name }}</div>
          <p class="mu break" style="white-space:pre-line">{{ $listing->description }}</p>
          <p class="xs mu mt">Posted {{ $listing->created_at->diffForHumans() }} · updated {{ $listing->updated_at->diffForHumans() }}</p>
        </div>

        @auth
          @if($me->id !== $listing->user_id && ! $me->isAdmin())
            <div class="panel">
              <details>
                <summary class="mu small" style="cursor:pointer"><i class="fa-solid fa-flag"></i> Report this listing</summary>
                @include('partials.report-form', ['type' => 'listing', 'id' => $listing->id])
              </details>
            </div>
          @endif
        @endauth
      </div>

      <aside class="stack">
        <div class="panel">
          <div class="detail-hero" style="margin-bottom:12px">
            <x-avatar :user="$listing->user" size="lg" />
            <div>
              <b style="font-size:18px">{{ $listing->user->name }}</b><br>
              @if($listing->user->reviews_received_count)
                <x-stars :rating="$listing->user->reviews_received_avg_rating" />
                <span class="xs mu">{{ number_format($listing->user->reviews_received_avg_rating, 1) }} · {{ $listing->user->reviews_received_count }} {{ \Illuminate\Support\Str::plural('review', $listing->user->reviews_received_count) }}</span>
              @else
                <span class="xs mu">No reviews yet</span>
              @endif
            </div>
          </div>
          @if($listing->user->bio)<p class="mu small">{{ \Illuminate\Support\Str::limit($listing->user->bio, 180) }}</p>@endif
          @auth
            @unless($me->isAdmin())
              <a class="b mt b-block" href="{{ route('students.show', $listing->user) }}">View full profile</a>
            @endunless
          @endauth
        </div>

        <div class="panel" id="request">
          <h3><i class="fa-solid fa-right-left"></i> Request an exchange</h3>
          @guest
            <p class="mu small mb">Sign in to send {{ $listing->user->name }} an exchange request.</p>
            <a class="b by b-block" href="{{ route('login') }}">Sign in to request</a>
            <p class="xs mu center mt">New here? <a class="link" href="{{ route('register') }}">Create a free account</a></p>
          @else
            @if($me->id === $listing->user_id)
              <p class="mu small mb">This is your listing.</p>
              <a class="b b-block" href="{{ route('listings.edit', $listing) }}"><i class="fa-solid fa-pen"></i>Edit listing</a>
            @elseif($me->isAdmin())
              <p class="mu small">Administrators cannot request exchanges.</p>
            @elseif($openExchange)
              <div class="flash flash-info"><i class="fa-solid fa-circle-info"></i><span>You already have a <b>{{ $openExchange->status }}</b> exchange for this listing.</span></div>
              <a class="b by b-block" href="{{ route('exchanges.show', $openExchange) }}">Open exchange</a>
            @elseif(! $listing->isActive())
              <p class="mu small">This listing is not accepting requests right now.</p>
            @else
              <form method="POST" action="{{ route('exchanges.store', $listing) }}" class="stack" novalidate>
                @csrf
                <x-error name="listing" />
                <div class="field">
                  <label for="offered_skill_id">Skill you offer in return</label>
                  <select id="offered_skill_id" name="offered_skill_id" required @class(['inp', 'is-invalid' => $errors->has('offered_skill_id')])>
                    <option value="">Choose a skill</option>
                    @foreach($mySkills as $skill)
                      <option value="{{ $skill->id }}" @selected(old('offered_skill_id') == $skill->id)>{{ $skill->name }} ({{ $skill->pivot->proficiency_level }})</option>
                    @endforeach
                  </select>
                  @if($mySkills->isEmpty())
                    <span class="help">Add skills on <a class="link" href="{{ route('my-skills.index') }}">My Skills</a> to offer one in return.</span>
                  @endif
                  <x-error name="offered_skill_id" />
                </div>
                <div class="field">
                  <label for="message">Message <span class="req">*</span></label>
                  <textarea id="message" name="message" rows="4" required minlength="10" maxlength="1000" data-count="1000"
                            @class(['inp', 'is-invalid' => $errors->has('message')])
                            placeholder="Hi {{ $listing->user->name }}! I'd love to learn {{ $listing->skill->name }}…">{{ old('message') }}</textarea>
                  <x-error name="message" />
                </div>
                <div class="flash flash-info"><i class="fa-solid fa-credit-card"></i><span>Platform payment: <b>{{ number_format((float) config('services.stripe.exchange_fee'), config('services.stripe.currency') === 'jod' ? 3 : 2) }} {{ strtoupper(config('services.stripe.currency')) }}</b>. The exchange is unpaid until Stripe confirms payment.</span></div>
                <button class="b by" type="submit" data-loading-text="Sending…"><i class="fa-solid fa-paper-plane"></i>Send request &amp; continue to payment</button>
              </form>
            @endif
          @endguest
        </div>
      </aside>
    </div>
  </section>
@endsection
