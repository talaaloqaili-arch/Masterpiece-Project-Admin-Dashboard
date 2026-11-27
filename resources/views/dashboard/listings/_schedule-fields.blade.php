@php($prefix = $prefix ?? '')
@php($schedule = $schedule ?? null)
@php($dayField = $prefix === '' ? 'day_of_week' : $prefix.'_day_of_week')
@php($startField = $prefix === '' ? 'start_time' : $prefix.'_start_time')
@php($endField = $prefix === '' ? 'end_time' : $prefix.'_end_time')
@php($timezoneField = $prefix === '' ? 'timezone' : $prefix.'_timezone')
<div class="form-grid">
  <div class="field">
    <label for="{{ $dayField }}">Day <span class="req">*</span></label>
    <select id="{{ $dayField }}" name="{{ $dayField }}" class="inp" required>
      @foreach(\App\Models\UserSkillListing::DAYS as $day => $dayName)
        <option value="{{ $day }}" @selected((string) old($dayField, $schedule?->day_of_week ?? 1) === (string) $day)>{{ $dayName }}</option>
      @endforeach
    </select>
    <x-error :name="$dayField" />
  </div>
  <div class="field">
    <label for="{{ $timezoneField }}">Time zone <span class="req">*</span></label>
    <select id="{{ $timezoneField }}" name="{{ $timezoneField }}" class="inp" required>
      @foreach(timezone_identifiers_list() as $timezone)
        <option value="{{ $timezone }}" @selected(old($timezoneField, $schedule?->timezone ?? 'Asia/Amman') === $timezone)>{{ $timezone }}</option>
      @endforeach
    </select>
    <x-error :name="$timezoneField" />
  </div>
  <div class="field">
    <label for="{{ $startField }}">Start time <span class="req">*</span></label>
    <input id="{{ $startField }}" name="{{ $startField }}" type="time" class="inp" required
           value="{{ old($startField, $schedule ? substr($schedule->start_time, 0, 5) : '18:00') }}">
    <x-error :name="$startField" />
  </div>
  <div class="field">
    <label for="{{ $endField }}">End time <span class="req">*</span></label>
    <input id="{{ $endField }}" name="{{ $endField }}" type="time" class="inp" required
           value="{{ old($endField, $schedule ? substr($schedule->end_time, 0, 5) : '20:00') }}">
    <x-error :name="$endField" />
  </div>
</div>
