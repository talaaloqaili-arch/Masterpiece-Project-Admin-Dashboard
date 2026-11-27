@props(['icon', 'label', 'value', 'href' => null])
@if($href)
  <a href="{{ $href }}" {{ $attributes->class(['stat']) }}>
@else
  <div {{ $attributes->class(['stat']) }}>
@endif
  <div class="ic"><i class="fa-solid {{ $icon }}"></i></div>
  <div><b>{{ $value }}</b><span>{{ $label }}</span></div>
@if($href)</a>@else</div>@endif
