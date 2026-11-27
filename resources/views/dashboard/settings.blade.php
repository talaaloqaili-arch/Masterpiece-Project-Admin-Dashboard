@extends('layouts.dashboard')
@section('eyebrow', 'Account')
@section('title', 'Account Settings')
@section('subtitle', 'Manage your sign-in details.')

@section('content')
  @php($me = auth()->user())
  <div class="cols">
    <form method="POST" action="{{ route('settings.email') }}" class="panel stack" novalidate>
      @csrf @method('PUT')
      <div class="panel-head"><h3><i class="fa-solid fa-envelope"></i> E-mail address</h3></div>
      <div class="field">
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email', $me->email) }}" required @class(['inp', 'is-invalid' => $errors->email->has('email')])>
        <x-error name="email" bag="email" />
      </div>
      <div class="field">
        <label for="email_current_password">Current password</label>
        <input id="email_current_password" name="current_password" type="password" required autocomplete="current-password" @class(['inp', 'is-invalid' => $errors->email->has('current_password')])>
        <x-error name="current_password" bag="email" />
      </div>
      <div class="form-actions"><button class="b by" type="submit">Update e-mail</button></div>
    </form>

    <form method="POST" action="{{ route('settings.password') }}" class="panel stack" novalidate>
      @csrf @method('PUT')
      <div class="panel-head"><h3><i class="fa-solid fa-key"></i> Change password</h3></div>
      <div class="field">
        <label for="current_password">Current password</label>
        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" @class(['inp', 'is-invalid' => $errors->password->has('current_password')])>
        <x-error name="current_password" bag="password" />
      </div>
      <div class="field">
        <label for="new_password">New password</label>
        <div class="pw-wrap">
          <input id="new_password" name="password" type="password" required minlength="8" autocomplete="new-password" @class(['inp', 'is-invalid' => $errors->password->has('password')])>
          <button class="pw-toggle" type="button" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
        </div>
        <span class="help">At least 8 characters with letters and numbers.</span>
        <x-error name="password" bag="password" />
      </div>
      <div class="field">
        <label for="password_confirmation">Confirm new password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="inp">
      </div>
      <div class="form-actions"><button class="b by" type="submit">Change password</button></div>
    </form>
  </div>

  @unless($me->isAdmin())
    <form method="POST" action="{{ route('settings.destroy') }}" class="panel stack mt" style="border-color:color-mix(in srgb, var(--bad) 40%, var(--bd))" novalidate
          data-confirm="This permanently deletes your profile, skills, listings, exchanges, messages and reviews. This cannot be undone." data-confirm-title="Delete your account?" data-confirm-label="Delete my account" data-danger>
      @csrf @method('DELETE')
      <div class="panel-head"><h3 style="color:var(--bad)"><i class="fa-solid fa-triangle-exclamation" style="color:var(--bad)"></i> Delete account</h3></div>
      <p class="mu small">Permanently remove your account and all of your data.</p>
      <div class="field" style="max-width:360px">
        <label for="delete_password">Confirm with your password</label>
        <input id="delete_password" name="delete_password" type="password" required autocomplete="current-password" @class(['inp', 'is-invalid' => $errors->delete->has('delete_password')])>
        <x-error name="delete_password" bag="delete" />
      </div>
      <div><button class="b b-danger" type="submit"><i class="fa-solid fa-trash"></i>Delete my account</button></div>
    </form>
  @endunless
@endsection
