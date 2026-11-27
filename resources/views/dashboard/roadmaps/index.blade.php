@extends('layouts.dashboard')
@section('eyebrow', 'Learn with AI')
@section('title', 'AI Learning Roadmaps')
@section('subtitle', 'Generate an ordered, step-by-step plan for a skill and keep it on your dashboard.')

@section('content')
  <div class="cols-wide">
    <div class="panel">
      <div class="panel-head"><h3><i class="fa-solid fa-route"></i> My roadmaps ({{ $roadmaps->count() }})</h3></div>
      @forelse($roadmaps as $roadmap)
        <div class="list-item">
          <div class="ic" style="margin:0;width:40px;height:40px;font-size:16px"><i class="fa-solid fa-route"></i></div>
          <div class="grow">
            <a class="strong" href="{{ route('roadmaps.show', $roadmap) }}">{{ $roadmap->title }}</a>
            <small>{{ $roadmap->skill->name }} · {{ count($roadmap->steps ?? []) }} steps · {{ $roadmap->created_at->diffForHumans() }}</small>
          </div>
          <a class="b sm" href="{{ route('roadmaps.show', $roadmap) }}">Open</a>
        </div>
      @empty
        <x-empty icon="fa-map" title="No roadmaps yet">Pick a skill on the right and generate your first learning plan.</x-empty>
      @endforelse
    </div>

    <form method="POST" action="{{ route('roadmaps.store') }}" class="panel stack" novalidate>
      @csrf
      <div class="panel-head"><h3><i class="fa-solid fa-wand-magic-sparkles"></i> Generate a roadmap</h3></div>
      <div class="field">
        <label for="skill_id">Skill <span class="req">*</span></label>
        <x-skill-select id="skill_id" :categories="$categories" :selected="$wantedIds->first()" :highlight="$wantedIds->all()" />
        <span class="help">★ = on your “want to learn” list</span>
        <x-error name="skill_id" />
      </div>
      <div class="form-grid">
        <div class="field">
          <label for="level">Current level <span class="req">*</span></label>
          <select id="level" name="level" class="inp" required>
            @foreach(['beginner', 'intermediate', 'advanced'] as $l)<option value="{{ $l }}" @selected(old('level') === $l)>{{ ucfirst($l) }}</option>@endforeach
          </select>
          <x-error name="level" />
        </div>
        <div class="field">
          <label for="weeks">Duration (weeks) <span class="req">*</span></label>
          <input id="weeks" name="weeks" type="number" min="1" max="52" value="{{ old('weeks', 6) }}" @class(['inp', 'is-invalid' => $errors->has('weeks')]) required>
          <x-error name="weeks" />
        </div>
      </div>
      <div class="field">
        <label for="goal">Goal (optional)</label>
        <input id="goal" name="goal" class="inp" maxlength="300" value="{{ old('goal') }}" placeholder="e.g. Build my portfolio website">
      </div>
      <button class="b by" type="submit" data-loading-text="Generating…"><i class="fa-solid fa-wand-magic-sparkles"></i>Generate roadmap</button>
      <p class="xs mu">
        Provider: <b>{{ $driver === 'ollama' ? 'Ollama (local AI)' : 'Built-in template' }}</b>.
        @if($driver === 'ollama') If Ollama is unreachable, a template roadmap is created instead. @endif
      </p>
    </form>
  </div>
@endsection
