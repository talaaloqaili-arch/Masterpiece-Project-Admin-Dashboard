@extends('layouts.dashboard')
@section('eyebrow', 'Profile')
@section('title', 'My Profile')
@section('subtitle', 'This is what other students see when they view your profile.')
@section('actions')
  <a class="b" href="{{ route('students.show', $user) }}"><i class="fa-solid fa-eye"></i>Preview public profile</a>
@endsection

@section('content')
  <div class="cols-wide">
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="panel stack" novalidate>
      @csrf @method('PUT')
      <div class="panel-head"><h3><i class="fa-solid fa-id-card"></i> Personal details</h3></div>

      <div class="detail-hero" style="margin:0">
        <x-avatar :user="$user" size="xl" id="profile-photo-preview" />
        <div class="field photo-picker-content" style="flex:1;min-width:220px">
          <label for="profile_photo">Profile photo</label>
          <input id="profile_photo" name="profile_photo" type="file" accept="image/png,image/jpeg,image/webp"
                 class="sr-only" data-photo-preview="profile-photo-preview" aria-describedby="profile-photo-help">
          <div class="photo-picker-actions">
            <label @class(['b sm photo-select', 'is-invalid' => $errors->has('profile_photo')]) for="profile_photo">
              <i class="fa-solid fa-camera"></i> Choose photo
            </label>
            @if($user->profile_photo)
              <label class="check xs"><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label>
            @endif
          </div>
          <span class="help" id="profile-photo-help">JPG, PNG or WebP, up to 2 MB.</span>
          <span class="help photo-filename" data-photo-name aria-live="polite">{{ $user->profile_photo ? 'Current photo' : 'No photo selected' }}</span>
          <x-error name="profile_photo" />
        </div>
      </div>

      <div class="field">
        <label for="name">Full name <span class="req">*</span></label>
        <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="100" @class(['inp', 'is-invalid' => $errors->has('name')])>
        <x-error name="name" />
      </div>
      <div class="field">
        <label for="bio">About me</label>
        <textarea id="bio" name="bio" rows="5" maxlength="1000" data-count="1000" @class(['inp', 'is-invalid' => $errors->has('bio')])
                  placeholder="What are you studying? What do you enjoy teaching? What are your learning goals?">{{ old('bio', $user->bio) }}</textarea>
        <x-error name="bio" />
      </div>
      <div class="form-actions"><button class="b by" type="submit" data-loading-text="Saving…"><i class="fa-solid fa-floppy-disk"></i>Save profile</button></div>
    </form>

    <div class="stack">
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-chart-simple"></i> At a glance</h3></div>
        <dl class="kv">
          <dt>Member since</dt><dd>{{ $user->created_at->format('M Y') }}</dd>
          <dt>Listings</dt><dd>{{ $user->listings_count }}</dd>
          <dt>Reviews</dt><dd>{{ $user->reviews_received_count }}</dd>
          <dt>Rating</dt><dd>@if($user->reviews_received_avg_rating)<x-stars :rating="$user->reviews_received_avg_rating" /> {{ number_format($user->reviews_received_avg_rating, 1) }}@else — @endif</dd>
        </dl>
      </div>
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-toolbox"></i> Skills I teach</h3><a class="small link" href="{{ route('my-skills.index') }}">Manage</a></div>
        <div class="chips">
          @forelse($known as $skill)
            <span class="chipx teach">{{ $skill->name }} <small>{{ $skill->pivot->proficiency_level }}</small></span>
          @empty
            <span class="mu small">No skills added yet.</span>
          @endforelse
        </div>
      </div>
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-graduation-cap"></i> Skills I want to learn</h3><a class="small link" href="{{ route('my-skills.learning') }}">Manage</a></div>
        <div class="chips">
          @forelse($wanted as $skill)
            <span class="chipx">{{ $skill->name }}</span>
          @empty
            <span class="mu small">Nothing yet.</span>
          @endforelse
        </div>
      </div>
    </div>
  </div>
@endsection
