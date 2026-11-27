@extends('layouts.dashboard')
@php($editing = $listing->exists)
@section('eyebrow', 'My skill listings')
@section('title', $editing ? 'Edit listing' : 'Create a listing')
@section('subtitle', 'A clear title and a specific description get more exchange requests.')

@section('content')
  <form method="POST" action="{{ $editing ? route('listings.update', $listing) : route('listings.store') }}" class="panel stack" style="max-width:780px" novalidate>
    @csrf
    @if($editing) @method('PUT') @endif

    <fieldset class="field" style="border:0">
      <legend class="label mb">Listing type <span class="req">*</span></legend>
      <div class="cluster">
        @foreach(['offer' => ['fa-chalkboard-user', 'I can teach this'], 'request' => ['fa-magnifying-glass', 'I want to learn this']] as $value => [$icon, $label])
          <label class="check panel" style="padding:12px 16px">
            <input type="radio" name="listing_type" value="{{ $value }}" @checked(old('listing_type', $listing->listing_type) === $value) required>
            <i class="fa-solid {{ $icon }}"></i> {{ $label }}
          </label>
        @endforeach
      </div>
      <x-error name="listing_type" />
    </fieldset>

    <div class="form-grid">
      <div class="field">
        <label for="cat-filter">Category</label>
        <select id="cat-filter" class="inp" data-skill-filter="#skill_id">
          <option value="">All categories</option>
          @foreach($categories as $c)<option value="{{ $c->id }}" @selected($listing->skill?->category_id === $c->id)>{{ $c->name }}</option>@endforeach
        </select>
      </div>
      <div class="field">
        <label for="skill_id">Skill <span class="req">*</span></label>
        <x-skill-select id="skill_id" :categories="$categories" :selected="$listing->skill_id" />
        <x-error name="skill_id" />
      </div>
    </div>

    <div class="field">
      <label for="proficiency_level">Proficiency level</label>
      <select id="proficiency_level" name="proficiency_level" class="inp">
        <option value="">Not specified</option>
        @foreach(\App\Models\UserSkillListing::KNOWN_LEVELS as $level)
          <option value="{{ $level }}" @selected(old('proficiency_level', $listing->proficiency_level) === $level)>{{ ucfirst($level) }}</option>
        @endforeach
      </select>
      <x-error name="proficiency_level" />
    </div>

    <div class="field">
      <label for="title">Title <span class="req">*</span></label>
      <input id="title" name="title" value="{{ old('title', $listing->title) }}" required minlength="5" maxlength="255"
             placeholder="e.g. Python essentials — from first lines to a small project" @class(['inp', 'is-invalid' => $errors->has('title')])>
      <x-error name="title" />
    </div>

    <div class="field">
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="6" minlength="20" maxlength="3000" data-count="3000"
                placeholder="What will you cover (or what do you need)? What level is it for? What would you like in return?"
                @class(['inp', 'is-invalid' => $errors->has('description')])>{{ old('description', $listing->description) }}</textarea>
      <x-error name="description" />
    </div>

    <div class="field">
      <span class="label">Weekly availability <span class="req">*</span></span>
      @include('dashboard.listings._schedule-fields', ['schedule' => $listing])
    </div>

    <div class="field">
      <label class="check"><input type="hidden" name="status" value="inactive"><input type="checkbox" name="status" value="active" @checked(old('status', $listing->status) === 'active')> Publish now (active listings are visible to everyone)</label>
      <x-error name="status" />
    </div>

    <div class="form-actions">
      <a class="b" href="{{ route('listings.mine') }}">Cancel</a>
      <button class="b by" type="submit" data-loading-text="Saving…"><i class="fa-solid fa-floppy-disk"></i>{{ $editing ? 'Save changes' : 'Publish listing' }}</button>
    </div>
  </form>
@endsection
