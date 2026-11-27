@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Platform Settings')
@section('subtitle', 'Site-wide options. Changes apply immediately.')

@section('content')
  <div id="settingsManager" data-api-url="{{ url('/api/settings') }}">
  <div id="settingsMessage" class="flash" role="status" aria-live="polite" hidden></div>
  <form method="POST" action="{{ route('admin.settings.update') }}" id="settingsForm" class="panel stack" style="max-width:760px" novalidate>
    @csrf @method('PUT')
    <div class="form-grid">
      <div class="field">
        <label for="site_name">Site name <span class="req">*</span></label>
        <input id="site_name" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" required maxlength="60" @class(['inp', 'is-invalid' => $errors->has('site_name')])>
        <x-error name="site_name" />
      </div>
      <div class="field">
        <label for="contact_email">Contact e-mail <span class="req">*</span></label>
        <input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $settings['contact_email']) }}" required @class(['inp', 'is-invalid' => $errors->has('contact_email')])>
        <x-error name="contact_email" />
      </div>
      <div class="field full">
        <label for="tagline">Tagline <span class="req">*</span></label>
        <input id="tagline" name="tagline" value="{{ old('tagline', $settings['tagline']) }}" required maxlength="150" @class(['inp', 'is-invalid' => $errors->has('tagline')])>
        <x-error name="tagline" />
      </div>
      <div class="field">
        <label for="max_active_listings">Max active listings per student <span class="req">*</span></label>
        <input id="max_active_listings" name="max_active_listings" type="number" min="1" max="100" value="{{ old('max_active_listings', $settings['max_active_listings']) }}" required @class(['inp', 'is-invalid' => $errors->has('max_active_listings')])>
        <x-error name="max_active_listings" />
      </div>
      <div class="field" style="justify-content:flex-end">
        <input type="hidden" name="allow_registration" value="0">
        <label class="check"><input type="checkbox" name="allow_registration" value="1" @checked(old('allow_registration', $settings['allow_registration']))> Allow new student registrations</label>
      </div>
      <div class="field full">
        <label for="announcement">Announcement banner</label>
        <input id="announcement" name="announcement" value="{{ old('announcement', $settings['announcement']) }}" maxlength="300" class="inp" placeholder="Shown at the top of every page. Leave empty to hide.">
        <x-error name="announcement" />
      </div>
    </div>
    <div class="form-actions"><button class="b by" type="submit" data-loading-text="Saving…"><i class="fa-solid fa-floppy-disk"></i>Save settings</button></div>
  </form>
  </div>
  @push('scripts')
    <script src="{{ asset('js/admin/settings.js') }}"></script>
  @endpush
@endsection
