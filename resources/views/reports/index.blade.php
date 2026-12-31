@extends('layouts.app')

@section('title', 'Reports - Ajath Workspace')

@section('content')
<div class="max-w-[920px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] px-7 sm:px-12 pt-8 pb-16">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-5 border-b border-[#ece9e2]">
            <div>
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">Reports</h1>
                <p class="text-[14.5px] text-[#6d6a65] mt-0.5">
                    @if(!empty($isClient))
                        Reports across your shared projects in <strong>{{ $org->name ?? 'your workspace' }}</strong>.
                    @else
                        All 10 Ajath Workspace reports across <strong>{{ $org->name ?? 'your workspace' }}</strong>.
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2 text-[12.5px]">
                <span class="px-2.5 py-1 rounded-full bg-[#f6f4f0] border border-[#e5e2dc] font-semibold">{{ $stats['active_projects'] }} active projects</span>
                @if($stats['overdue'] > 0)
                    <a href="{{ route('reports.overdue') }}" class="px-2.5 py-1 rounded-full bg-[#fef2f2] border border-[#fca5a5] text-[#b91c1c] font-bold">{{ $stats['overdue'] }} overdue</a>
                @endif
            </div>
        </div>

        <div class="mt-7 grid grid-cols-1 md:grid-cols-2 gap-4">
            @if(empty($isClient))
            <a href="{{ route('reports.lineup') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="flex items-center justify-between">
                    <span class="text-[17px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">📅 The Lineup</span>
                    <span class="text-[12px] text-[#6d6a65]">{{ $stats['active_projects'] }} projects</span>
                </div>
                <p class="text-[13.5px] text-[#6d6a65] mt-1">Bird&rsquo;s-eye timeline of all active projects with start and end dates.</p>
            </a>

            <a href="{{ route('reports.gauges') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="flex items-center justify-between">
                    <span class="text-[17px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">🧭 Mission Control (Gauges)</span>
                    <span class="text-[12px] text-[#6d6a65]">Live status</span>
                </div>
                <p class="text-[13.5px] text-[#6d6a65] mt-1">See how far along every project is with live needles and progress gauges.</p>
            </a>

            <a href="{{ route('reports.hill_chart') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="flex items-center justify-between">
                    <span class="text-[17px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">⛰️ Hilltop View (Hill Charts)</span>
                    <span class="text-[12px] text-[#6d6a65]">{{ $stats['hill_lists'] }} tracked</span>
                </div>
                <p class="text-[13.5px] text-[#6d6a65] mt-1">All Hill-Chart-tracked to-do lists across your active projects in one view.</p>
            </a>
            @endif

            <a href="{{ route('reports.upcoming') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="flex items-center justify-between">
                    <span class="text-[17px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">🗓️ Upcoming Dates</span>
                    <span class="text-[12px] text-[#6d6a65]">{{ $stats['upcoming'] }} scheduled</span>
                </div>
                <p class="text-[13.5px] text-[#6d6a65] mt-1">Deadlines grouped by Today, Tomorrow, This Week, Next Week, and Later.</p>
            </a>

            <a href="{{ route('reports.overdue') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="flex items-center justify-between">
                    <span class="text-[17px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">⏰ What&rsquo;s Overdue</span>
                    <span class="text-[12px] {{ $stats['overdue'] > 0 ? 'text-[#b91c1c] font-bold' : 'text-[#6d6a65]' }}">{{ $stats['overdue'] }} overdue</span>
                </div>
                <p class="text-[13.5px] text-[#6d6a65] mt-1">Past-due to-dos and cards across projects, filterable by person or project.</p>
            </a>

            <a href="{{ route('reports.unassigned') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="flex items-center justify-between">
                    <span class="text-[17px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">📥 Unassigned Tasks</span>
                    <span class="text-[12px] text-[#6d6a65]">{{ $stats['unassigned'] }} open</span>
                </div>
                <p class="text-[13.5px] text-[#6d6a65] mt-1">Open to-dos and cards without an owner, with quick inline assignment.</p>
            </a>

            <a href="{{ route('reports.todos_progress') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="flex items-center justify-between">
                    <span class="text-[17px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">✅ Tasks Added &amp; Completed</span>
                    <span class="text-[12px] text-[#198744] font-semibold">{{ $stats['completed_30d'] }} done (30d)</span>
                </div>
                <p class="text-[13.5px] text-[#6d6a65] mt-1">Track team velocity and completed work over the last 7, 30, or 90 days.</p>
            </a>

            <a href="{{ route('reports.assignments') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="flex items-center justify-between">
                    <span class="text-[17px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">👤 Someone&rsquo;s Tasks</span>
                    <span class="text-[12px] text-[#6d6a65]">{{ $people->count() }} people</span>
                </div>
                <p class="text-[13.5px] text-[#6d6a65] mt-1">See everything currently assigned to any teammate across all projects.</p>
            </a>

            <a href="{{ route('reports.activity') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="flex items-center justify-between">
                    <span class="text-[17px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">📜 Someone&rsquo;s Activity</span>
                    <span class="text-[12px] text-[#6d6a65]">Timeline</span>
                </div>
                <p class="text-[13.5px] text-[#6d6a65] mt-1">Inspect a specific person&rsquo;s recent messages, comments, files, and completions.</p>
            </a>

            @if(empty($isClient))
            <a href="{{ route('reports.daylight') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="flex items-center justify-between">
                    <span class="text-[17px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">☀️ Daylight (Team Timezones)</span>
                    <span class="text-[12px] text-[#6d6a65]">Live local times</span>
                </div>
                <p class="text-[13.5px] text-[#6d6a65] mt-1">See who is currently in working hours and each teammate&rsquo;s local timezone.</p>
            </a>
            @endif
        </div>
    </div>
</div>
@endsection
