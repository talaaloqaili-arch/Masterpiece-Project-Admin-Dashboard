{{-- Session create/edit form. Needs $session (or null), $action, $method, $skills. --}}
@php($key = $session ? 's'.$session->id : 'new')
@php($useOld = old('_form') === ($session ? 'session-'.$session->id : 'new-session'))
<form method="POST" action="{{ $action }}" class="stack mt" novalidate>
  @csrf
  @if($method !== 'POST') @method($method) @endif
  <input type="hidden" name="_form" value="{{ $session ? 'session-'.$session->id : 'new-session' }}">
  <div class="form-grid">
    @if(!$session || !$session->teacher_id)
      <div class="field full">
        <label for="role-{{ $key }}">Your role in this session <span class="req">*</span></label>
        <select id="role-{{ $key }}" name="session_role" class="inp" @required(!$session)>
          <option value="">Choose your role</option>
          <option value="teaching" @selected(($useOld ? old('session_role') : null) === 'teaching')>I'm teaching — earn 1 credit after completion and approval</option>
          <option value="learning" @selected(($useOld ? old('session_role') : null) === 'learning')>I'm learning — spend 1 credit when scheduled</option>
        </select>
        @if($useOld)<x-error name="session_role" />@endif
      </div>
    @else
      @php($myRole = $session->teacher_id === auth()->id() ? 'teaching' : 'learning')
      <div class="field full"><span class="label">Your role</span><p class="inp" aria-readonly="true">{{ $myRole === 'teaching' ? 'Teaching (earns 1 credit after approval)' : 'Learning (costs 1 credit)' }}</p></div>
    @endif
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
      <label for="skill-{{ $key }}">Skill focus</label>
      <select id="skill-{{ $key }}" name="skill_id" class="inp">
        <option value="">General</option>
        @foreach($skills as $skill)
          <option value="{{ $skill->id }}" @selected(($useOld ? old('skill_id') : $session?->skill_id) == $skill->id)>{{ $skill->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="link-{{ $key }}">Meeting link</label>
      <input id="link-{{ $key }}" type="url" name="meeting_link" class="inp" maxlength="255" placeholder="https://meet.google.com/…"
             value="{{ $useOld ? old('meeting_link') : $session?->meeting_link }}">
      @if($useOld)<x-error name="meeting_link" />@endif
    </div>
    <div class="field full">
      <label for="notes-{{ $key }}">Notes / agenda</label>
      <textarea id="notes-{{ $key }}" name="notes" class="inp" rows="2" maxlength="2000">{{ $useOld ? old('notes') : $session?->notes }}</textarea>
    </div>
  </div>
  <div class="form-actions"><button class="b by" type="submit">{{ $session ? 'Save changes' : 'Schedule session' }}</button></div>
</form>
