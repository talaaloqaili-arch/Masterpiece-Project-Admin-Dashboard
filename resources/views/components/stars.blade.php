@props(['rating'])
@php($r = (int) round((float) $rating))
<span {{ $attributes->class(['stars']) }} role="img" aria-label="{{ $rating }} out of 5 stars">@for($i = 1; $i <= 5; $i++)<i class="fa-solid fa-star {{ $i > $r ? 'off' : '' }}"></i>@endfor</span>
