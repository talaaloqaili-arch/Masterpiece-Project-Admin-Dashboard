@props(['name', 'bag' => 'default'])
@error($name, $bag)
  <span class="field-error" id="{{ $name }}-error" role="alert"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}</span>
@enderror
