@props(['status'])
@php
  $color = match ($status) {
      'pending', 'scheduled', 'learning' => 'yellow',
      'active', 'accepted', 'completed', 'resolved', 'offer', 'expert', 'advanced' => 'green',
      'rejected', 'cancelled', 'suspended' => 'red',
      'request', 'reviewed', 'admin', 'intermediate' => 'blue',
      default => 'gray',
  };
  $label = $status === 'learning' ? 'wants to learn' : $status;
@endphp
<span {{ $attributes->class(['badge', 'badge-'.$color]) }}>{{ $slot->isEmpty() ? $label : $slot }}</span>
