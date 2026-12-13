@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Manage Sessions')
@section('subtitle', 'Review session requests and track accepted, completed or cancelled sessions.')

@section('content')
  <form class="toolbar" method="GET" action="{{ route('admin.sessions.index') }}" role="search">
    <label class="sr-only" for="sessionStatus">Session status</label>
    <select id="sessionStatus" name="status" class="inp">
      <option value="">All statuses</option>
      @foreach(\App\Models\ExchangeSession::STATUSES as $status)
        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
      @endforeach
    </select>
    <button class="b by" type="submit">Filter</button>
  </form>

  <section class="panel" aria-labelledby="sessionsHeading">
    <div class="panel-head">
      <h3 id="sessionsHeading"><i class="fa-solid fa-calendar-check"></i> Skill sessions</h3>
      <span class="small mu">{{ $sessions->total() }} sessions</span>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>When</th><th>Skill</th><th>Learner → provider</th><th>Exchange</th><th>Status</th><th class="sr-only">Actions</th></tr></thead>
        <tbody>
          @forelse($sessions as $session)
            <tr>
              <td>{{ $session->scheduled_at->format('M j, Y H:i') }}<small>{{ $session->duration_minutes }} min</small></td>
              <td>{{ $session->skill?->name ?? '—' }}</td>
              <td>{{ $session->learner?->name ?? 'Deleted user' }} → {{ $session->teacher?->name ?? 'Deleted user' }}</td>
              <td>{{ $session->exchange?->listing?->title ?? '—' }}</td>
              <td><x-badge :status="$session->status" /></td>
              <td><a class="b sm" href="{{ route('admin.sessions.show', $session) }}">Review</a></td>
            </tr>
          @empty
            <tr><td colspan="6" class="mu">No sessions found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <nav class="cluster mt" aria-label="Session pagination">{{ $sessions->links() }}</nav>
  </section>
@endsection
