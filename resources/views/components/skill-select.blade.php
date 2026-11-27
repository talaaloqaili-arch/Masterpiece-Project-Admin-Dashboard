@props(['categories', 'name' => 'skill_id', 'selected' => null, 'placeholder' => 'Choose a skill…', 'required' => true, 'highlight' => []])
{{-- Grouped <select> of skills by category. $categories must have skills eager loaded. --}}
<select name="{{ $name }}" {{ $attributes->class(['inp', 'is-invalid' => $errors->has($name)]) }} @required($required)
        @if($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>
  <option value="">{{ $placeholder }}</option>
  @foreach($categories as $category)
    @if($category->skills->isNotEmpty())
      <optgroup label="{{ $category->name }}" data-category="{{ $category->id }}">
        @foreach($category->skills as $skill)
          <option value="{{ $skill->id }}" @selected((string) old($name, $selected) === (string) $skill->id)>
            {{ $skill->name }}{{ in_array($skill->id, (array) $highlight) ? ' ★' : '' }}
          </option>
        @endforeach
      </optgroup>
    @endif
  @endforeach
</select>
