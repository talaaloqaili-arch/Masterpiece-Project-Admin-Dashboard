@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Manage Reports')
@section('subtitle', 'Content and users reported by the community.')

@section('content')
  @php($current = $filters['status'] ?? 'pending')
  <div id="reportManager" data-api-url="{{ url('/api/reports') }}">
    <div id="reportsMessage" class="flash" role="status" aria-live="polite" hidden></div>
    <div class="toolbar">
      <label class="sr-only" for="reportStatusFilter">Filter reports by status</label>
      <select id="reportStatusFilter" class="inp">
        @foreach(\App\Models\Report::STATUSES as $status)
          <option value="{{ $status }}" @selected($current === $status)>{{ ucfirst($status) }}</option>
        @endforeach
      </select>
      <span id="reportsCount" class="small mu">{{ $reports->total() }} reports</span>
    </div>
    <div id="reportsList">
      @forelse($reports as $report)
        @php($target = $report->reportable)
        <div class="panel mb">
          <div class="panel-head"><h3><i class="fa-solid fa-flag"></i> {{ ucfirst($report->reason) }} — {{ ucfirst($report->reportable_type) }} #{{ $report->reportable_id }}</h3><x-badge :status="$report->status" /></div>
          <p class="small mu mb">Reported by <b>{{ $report->reporter->name }}</b> · {{ $report->created_at->diffForHumans() }}</p>
          @if($report->description)<p class="small break mb">{{ $report->description }}</p>@endif
          @if(! $target)
            <div class="wants mb">The reported content has already been deleted.</div>
          @endif
        </div>
      @empty
        <x-empty icon="fa-shield-halved" title="No {{ $current }} reports">Nothing needs your attention here.</x-empty>
      @endforelse
    </div>
    <nav id="reportsPagination" class="cluster mt" aria-label="Reports pagination">{{ $reports->links() }}</nav>
  </div>

  @push('scripts')
    <script src="{{ asset('js/admin/reports.js') }}"></script>
  @endpush
@endsection
