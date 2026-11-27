@props(['icon' => 'fa-box-open', 'title'])
<div {{ $attributes->class(['empty']) }}>
  <div class="ic"><i class="fa-solid {{ $icon }}"></i></div>
  <h3>{{ $title }}</h3>
  @if($slot->isNotEmpty())<p>{{ $slot }}</p>@endif
  {{ $action ?? '' }}
</div>
