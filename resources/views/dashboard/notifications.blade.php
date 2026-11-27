@extends('layouts.dashboard')
@section('eyebrow', 'Account')
@section('title', 'Notifications')
@section('subtitle', 'Exchange requests, responses, messages and sessions.')
@section('actions')
  @if(auth()->user()->unreadNotifications()->exists())
    <form method="POST" action="{{ route('notifications.read-all') }}">
      @csrf
      <button class="b" type="submit"><i class="fa-solid fa-check-double"></i>Mark all as read</button>
    </form>
  @endif
@endsection

@section('content')
  <div class="panel">
    @forelse($notifications as $n)
      <div class="list-item" @if($n->isUnread()) style="background:var(--cy);margin:0 -12px;padding:12px;border-radius:10px" @endif>
        <div class="ic" style="margin:0;width:40px;height:40px;font-size:16px"><i class="fa-solid {{ $n->data['icon'] ?? 'fa-bell' }}"></i></div>
        <a class="grow" href="{{ route('notifications.open', $n) }}">
          <b>{{ $n->data['title'] ?? 'Notification' }} @if($n->isUnread())<span class="badge badge-yellow">new</span>@endif</b>
          <small class="break">{{ $n->data['body'] ?? '' }} · {{ $n->created_at->diffForHumans() }}</small>
        </a>
        <form method="POST" action="{{ route('notifications.destroy', $n) }}" data-no-loading>
          @csrf @method('DELETE')
          <button class="b sm b-ghost" type="submit" aria-label="Remove notification"><i class="fa-solid fa-xmark"></i></button>
        </form>
      </div>
    @empty
      <x-empty icon="fa-bell-slash" title="No notifications">You'll be notified about new requests, messages and sessions.</x-empty>
    @endforelse
  </div>
  {{ $notifications->links() }}
@endsection
