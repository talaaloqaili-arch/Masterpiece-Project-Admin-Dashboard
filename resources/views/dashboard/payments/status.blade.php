@extends('layouts.dashboard')
@section('eyebrow', 'Payments')
@section('title', $title)
@section('subtitle', 'Secure Stripe payment status')

@section('content')
  <div class="panel" style="max-width:620px">
    @if($type === 'pending')
      <div class="flash flash-info"><i class="fa-solid fa-clock"></i><span>{{ $message }}</span></div>
    @elseif($type === 'cancelled')
      <div class="flash flash-warning"><i class="fa-solid fa-circle-exclamation"></i><span>{{ $message }}</span></div>
    @else
      <div class="flash"><i class="fa-solid fa-circle-info"></i><span>{{ $message }}</span></div>
    @endif
    <a class="b by mt" href="{{ route('exchanges.requests') }}"><i class="fa-solid fa-right-left"></i>View exchange requests</a>
  </div>
@endsection
