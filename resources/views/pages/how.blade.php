@extends('layouts.app')
@section('title', 'How It Works')

@php
  $faq = [
      ['Do I need to be an expert to teach?', 'Not at all. Share something you understand well enough to help a peer get started. Be clear about your proficiency level and learn together along the way.'],
      ['What kinds of skills can I exchange?', 'Programming, UI/UX design, digital marketing, data analysis, languages, video editing and more. An administrator curates the skill catalog so listings stay organised.'],
      ['How does an exchange work?', 'Find a listing, send a request with a short message and the skill you offer in return. When the owner accepts, the exchange becomes active and you can schedule sessions and message each other.'],
      ['Can we learn online or meet in person?', 'Plan a format that works for both of you. Add a meeting link to online sessions. For in-person sessions, choose a public place and keep your boundaries clear.'],
      ['What happens after we finish?', 'Either partner marks the exchange as completed. You can then review each other with a 1–5 star rating and a comment.'],
      ['How do I report a problem?', 'Use the “Report” button on a profile, listing or message. Our administrators review every report.'],
  ];
@endphp

@section('content')
  <section class="wrap">
    <span class="tag">How It Works</span>
    <h2>Three simple steps. A two-way win.</h2>
    <p class="mu">No one-way lectures. Just students helping students move forward.</p>
    @include('pages._steps')
    <div class="row" style="margin-top:40px">
      <a class="b by lg" href="{{ route('explore.skills') }}">Start exploring <i class="fa-solid fa-arrow-right"></i></a>
    </div>
  </section>

  <section class="alt" id="faq">
    <div class="wrap faq">
      <div>
        <span class="tag">A Few Things To Know</span>
        <h2>Curious? You’re in good company.</h2>
        <p class="mu">A little clarity before your first exchange.</p>
      </div>
      <div id="faqList">
        @foreach($faq as $i => [$q, $a])
          <div @class(['fi', 'on' => $i === 0])>
            <button class="fq" type="button" aria-expanded="{{ $i === 0 ? 'true' : 'false' }}">
              {{ $q }} <span class="fx"><i class="fa-solid fa-chevron-down"></i></span>
            </button>
            <div class="fa">{{ $a }}</div>
          </div>
        @endforeach
      </div>
    </div>
  </section>

  @include('pages._join')
@endsection
