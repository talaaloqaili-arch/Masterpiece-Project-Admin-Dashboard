@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Credit Requests')
@section('subtitle', 'Review teaching-session credit requests from students.')

@section('content')
  <div id="creditManager" data-api-url="{{ url('/api/credit-requests') }}">
    <div id="creditsMessage" class="flash" role="status" aria-live="polite" hidden></div>
    <div class="toolbar">
      <label class="sr-only" for="creditStatusFilter">Filter credit requests by status</label>
      <select id="creditStatusFilter" class="inp">
        @foreach(\App\Models\CreditRequest::STATUSES as $filterStatus)
          <option value="{{ $filterStatus }}" @selected($status === $filterStatus)>{{ ucfirst($filterStatus) }}</option>
        @endforeach
      </select>
      <span id="creditsCount" class="small mu">{{ $requests->total() }} requests</span>
    </div>
    <div id="creditsList">
      @forelse($requests as $creditRequest)
        <div class="panel mb">
          <div class="panel-head"><h3><i class="fa-solid fa-coins"></i> +1 credit · {{ $creditRequest->user?->name ?? 'Unknown user' }}</h3><x-badge :status="$creditRequest->status" /></div>
          <p class="small mu mb">{{ $creditRequest->user?->email ?? '' }} · Requested {{ $creditRequest->created_at->diffForHumans() }}</p>
        </div>
      @empty
        <x-empty icon="fa-coins" title="No {{ $status }} credit requests">There are no requests to review here.</x-empty>
      @endforelse
    </div>
    <nav id="creditsPagination" class="cluster mt" aria-label="Credit request pagination">{{ $requests->links() }}</nav>
  </div>

  @push('scripts')
    <script src="{{ asset('js/admin/credits.js') }}"></script>
  @endpush
@endsection
