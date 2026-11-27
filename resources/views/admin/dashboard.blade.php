@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Dashboard Statistics')
@section('subtitle', 'A live overview of the SkillBridge community.')

@section('content')
  <div id="adminDashboard" data-api-url="{{ url('/api/dashboard') }}">
    <div id="dashboardMessage" class="flash" role="status" aria-live="polite" hidden></div>
    <div class="stats">
      <x-stat icon="fa-user-graduate" label="Students ({{ $stats['active_students'] }} active)" :value="$stats['students']" :href="route('admin.users.index')" data-stat-key="students" data-stat-label="Students" data-stat-active-key="active_students" />
      <x-stat icon="fa-layer-group" label="Categories" :value="$stats['categories']" :href="route('admin.categories.index')" data-stat-key="categories" data-stat-label="Categories" />
      <x-stat icon="fa-toolbox" label="Skills" :value="$stats['skills']" :href="route('admin.skills.index')" data-stat-key="skills" data-stat-label="Skills" />
      <x-stat icon="fa-bullhorn" label="Listings ({{ $stats['active_listings'] }} active)" :value="$stats['listings']" :href="route('admin.listings.index')" data-stat-key="listings" data-stat-label="Listings" data-stat-active-key="active_listings" />
      <x-stat icon="fa-right-left" label="Exchanges" :value="$stats['exchanges']" :href="route('admin.exchanges.index')" data-stat-key="exchanges" data-stat-label="Exchanges" />
      <x-stat icon="fa-calendar-days" label="Sessions" :value="$stats['sessions']" data-stat-key="sessions" data-stat-label="Sessions" />
      <x-stat icon="fa-star" label="Reviews (avg {{ $stats['avg_rating'] ?: '—' }})" :value="$stats['reviews']" data-stat-key="reviews" data-stat-label="Reviews" data-stat-average-key="avg_rating" />
      <x-stat icon="fa-flag" label="Pending reports" :value="$stats['pending_reports']" :href="route('admin.reports.index')" data-stat-key="pending_reports" data-stat-label="Pending reports" />
    </div>

    <div class="cols">
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-chart-bar"></i> Exchanges by status</h3></div>
        @php($max = max(1, $byStatus->max()))
        <div class="bars" id="dashboardStatuses">
          @foreach($byStatus as $status => $count)
            <div class="bar-row">
              <span class="strong" style="text-transform:capitalize">{{ $status }}</span>
              <div class="bar-track" role="img" aria-label="{{ $status }}: {{ $count }}"><div class="bar-fill" style="width: {{ round($count / $max * 100) }}%"></div></div>
              <span class="strong" style="text-align:right">{{ $count }}</span>
            </div>
          @endforeach
        </div>
      </div>
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-fire"></i> Most listed skills</h3></div>
        <div id="dashboardTopSkills">
          @forelse($topSkills as $skill)
            <div class="list-item"><div class="grow"><b>{{ $skill->name }}</b></div><span class="badge badge-yellow">{{ $skill->listings_count }} {{ \Illuminate\Support\Str::plural('listing', $skill->listings_count) }}</span></div>
          @empty
            <p class="mu small">No skills yet.</p>
          @endforelse
        </div>
      </div>
    </div>

    <div class="cols mt">
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-user-plus"></i> Newest members</h3><a class="small link" href="{{ route('admin.users.index') }}">Manage users</a></div>
        <div id="dashboardUsers">
          @foreach($latestUsers as $user)
            <div class="list-item">
              <x-avatar :user="$user" />
              <div class="grow"><b class="truncate">{{ $user->name }}</b><small class="truncate">{{ $user->email }} · {{ $user->created_at->diffForHumans() }}</small></div>
              <x-badge :status="$user->role" />
            </div>
          @endforeach
        </div>
      </div>
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-right-left"></i> Latest exchanges</h3><a class="small link" href="{{ route('admin.exchanges.index') }}">All exchanges</a></div>
        <div id="dashboardExchanges">
          @forelse($latestExchanges as $exchange)
            <div class="list-item">
              <div class="grow"><b class="truncate">{{ $exchange->listing->title }}</b><small>{{ $exchange->requester->name }} → {{ $exchange->recipient->name }}</small></div>
              <x-badge :status="$exchange->status" />
            </div>
          @empty
            <p class="mu small">No exchanges yet.</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>

  @push('scripts')
    <script src="{{ asset('js/admin/dashboard.js') }}"></script>
  @endpush
@endsection
