{{-- Session request form. Needs $session (or null), $action, $method, and the provider's active skill offers. --}}
@php($key = $session ? 's'.$session->id : 'new')
@php($useOld = old('_form') === ($session ? 'session-'.$session->id : 'new-session'))
<form method="POST" action="{{ $action }}" class="stack mt" novalidate>
  @csrf
  @if($method !== 'POST') @method($method) @endif
  <input type="hidden" name="_form" value="{{ $session ? 'session-'.$session->id : 'new-session' }}">
  <div class="form-grid">
    <div class="field full">
      <label for="skill-{{ $key }}">Skill to learn <span class="req">*</span></label>
      <select id="skill-{{ $key }}" name="skill_id" class="inp" required>
        <option value="">Choose a skill</option>
        @foreach($skills as $offer)
          <option value="{{ $offer->skill_id }}" @selected(($useOld ? old('skill_id') : $session?->skill_id) == $offer->skill_id)>
            {{ $offer->skill->name }} · {{ ucfirst($offer->proficiency_level) }}
          </option>
        @endforeach
      </select>
      @if($useOld)<x-error name="skill_id" />@endif
    </div>
    <div class="field">
      <label for="at-{{ $key }}">Date &amp; time <span class="req">*</span></label>
      <input id="at-{{ $key }}" type="datetime-local" name="scheduled_at" class="inp" required
             min="{{ now()->format('Y-m-d\TH:i') }}"
             value="{{ $useOld ? old('scheduled_at') : ($session?->scheduled_at->format('Y-m-d\TH:i') ?? now()->addDays(2)->setTime(18, 0)->format('Y-m-d\TH:i')) }}">
      @if($useOld)<x-error name="scheduled_at" />@endif
    </div>
    <div class="field">
      <label for="dur-{{ $key }}">Duration (minutes) <span class="req">*</span></label>
      <input id="dur-{{ $key }}" type="number" name="duration_minutes" class="inp" min="15" max="480" step="5" required
             value="{{ $useOld ? old('duration_minutes') : ($session?->duration_minutes ?? 60) }}">
      @if($useOld)<x-error name="duration_minutes" />@endif
    </div>
    <div class="field">
      <label for="link-{{ $key }}">Meeting link</label>
      <input id="link-{{ $key }}" type="url" name="meeting_link" class="inp" maxlength="255" placeholder="https://meet.google.com/…"
             value="{{ $useOld ? old('meeting_link') : $session?->meeting_link }}">
      @if($useOld)<x-error name="meeting_link" />@endif
    </div>
    <div class="field full">
      <label for="notes-{{ $key }}">Optional message</label>
      <textarea id="notes-{{ $key }}" name="notes" class="inp" rows="2" maxlength="2000">{{ $useOld ? old('notes') : $session?->notes }}</textarea>
    </div>
  </div>
  <div class="form-actions"><button class="b by" type="submit">{{ $session ? 'Update request' : 'Request session' }}</button></div>
</form>
