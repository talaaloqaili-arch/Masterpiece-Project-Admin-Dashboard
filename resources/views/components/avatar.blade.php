@props(['user', 'size' => null])
<span {{ $attributes->class(['av', 'av-'.$size => $size]) }} aria-hidden="true">
  @if($user->photoUrl())
    <img src="{{ $user->photoUrl() }}" alt="" loading="lazy">
  @else
    {{ $user->initials() }}
  @endif
</span>
