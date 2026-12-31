@extends('layouts.app')

@section('title', 'The Lineup - Reports')

@section('content')
<div class="max-w-[1040px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center justify-between text-[13.5px]">
            <div class="flex items-center gap-1.5">
                <a href="{{ route('reports.index') }}" class="font-bold text-[#1d2d35] underline">All Reports</a>
                <span class="text-[#8c8881]">‹</span>
                <span>The Lineup</span>
            </div>
            <span class="text-[12.5px] text-[#6d6a65]">{{ $windowStart->format('M j') }} &ndash; {{ $windowEnd->format('M j, Y') }}</span>
        </div>

        <div class="px-4 sm:px-10 pt-6 sm:pt-8 pb-16">
            <h1 class="text-[26px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">The Lineup</h1>
            <p class="text-[14px] text-[#6d6a65] mt-1">Bird&rsquo;s-eye view of active projects across time. Click dates on any project to schedule its start and end window.</p>

            @if(session('success'))
                <div class="mt-4 px-4 py-2 rounded-[8px] bg-[#f0fdf4] border border-[#bbf7d0] text-[#166534] text-[13px] font-semibold">{{ session('success') }}</div>
            @endif

            <div class="mt-6 rounded-[10px] border border-[#e5e2dc] overflow-hidden">
                <!-- Desktop Timeline Header -->
                <div class="hidden sm:grid grid-cols-12 bg-[#fbfaf8] border-b border-[#e5e2dc] px-4 py-2 text-[11.5px] font-bold uppercase tracking-wider text-[#6d6a65]">
                    <div class="col-span-4">Project</div>
                    <div class="col-span-8 relative flex items-center justify-between">
                        <span>{{ $windowStart->format('M j') }}</span>
                        <span class="absolute -translate-x-1/2 text-[#ef4444] font-extrabold whitespace-nowrap" style="left: {{ $todayPercent }}%">Today ({{ now('Asia/Kolkata')->format('M j') }})</span>
                        <span>{{ $windowEnd->format('M j, Y') }}</span>
                    </div>
                </div>
                <!-- Mobile Timeline Legend Header -->
                <div class="flex sm:hidden items-center justify-between gap-2 bg-[#fbfaf8] border-b border-[#e5e2dc] px-3.5 py-2 text-[11px] font-bold uppercase tracking-wider text-[#6d6a65]">
                    <span>{{ $windowStart->format('M j') }}</span>
                    <span class="text-[#ef4444] font-extrabold">Today ({{ now('Asia/Kolkata')->format('M j') }})</span>
                    <span>{{ $windowEnd->format('M j, Y') }}</span>
                </div>

                <div class="divide-y divide-[#ece9e2]">
                    @forelse($projects as $proj)
                        @php
                            $s = $proj->start_date ? \Carbon\Carbon::parse($proj->start_date) : null;
                            $e = $proj->end_date ? \Carbon\Carbon::parse($proj->end_date) : ($s ? $s->copy()->addDays(30) : null);
                            $hasBar = $s && $e;
                            $leftPct = 0;
                            $widthPct = 0;
                            if ($hasBar) {
                                $sClamped = $s->lt($windowStart) ? $windowStart->copy() : ($s->gt($windowEnd) ? $windowEnd->copy() : $s->copy());
                                $eClamped = $e->gt($windowEnd) ? $windowEnd->copy() : ($e->lt($windowStart) ? $windowStart->copy() : $e->copy());
                                $leftPct = max(0, min(96, round(($windowStart->diffInDays($sClamped) / $totalDays) * 100, 1)));
                                $widthPct = max(4, min(100 - $leftPct, round(($sClamped->diffInDays($eClamped) / $totalDays) * 100, 1)));
                            }
                            $pctDone = $proj->tasks_count > 0 ? round(($proj->completed_tasks_count / $proj->tasks_count) * 100) : 0;
                        @endphp
                        <div x-data="{ editing: false }" class="px-3.5 sm:px-4 py-3 hover:bg-[#fdfcfa]">
                            <div class="flex flex-col gap-2 sm:grid sm:grid-cols-12 sm:items-center sm:gap-3">
                                <div class="sm:col-span-4 min-w-0">
                                    <a href="{{ route('projects.show', $proj->id) }}" class="text-[14px] font-bold text-[#1d2d35] hover:text-[#1b6ac9] truncate block">{{ $proj->name }}</a>
                                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[11.5px] text-[#6d6a65] mt-0.5">
                                        <span>{{ $proj->completed_tasks_count }}/{{ $proj->tasks_count }} tasks ({{ $pctDone }}%)</span>
                                        @if(empty($isClient))
                                        <button type="button" @click="editing = !editing" class="text-[#1b6ac9] hover:underline cursor-pointer whitespace-nowrap">
                                            {{ $hasBar ? ($s->format('M j') . ' – ' . $e->format('M j')) : '+ Set dates' }}
                                        </button>
                                        @elseif($hasBar)
                                            <span>{{ $s->format('M j') }} – {{ $e->format('M j') }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="sm:col-span-8 relative h-8 bg-[#f7f5f0] rounded-[6px] overflow-hidden border border-[#ece9e2]">
                                    <div class="absolute top-0 bottom-0 w-[2px] bg-[#ef4444]/70 z-10" style="left: {{ $todayPercent }}%" title="Today"></div>
                                    @if($hasBar)
                                        <a href="{{ route('projects.show', $proj->id) }}"
                                           class="absolute top-1 bottom-1 rounded-[5px] bg-[#2573d8] hover:bg-[#1b5cb3] text-white text-[11px] font-bold px-2 flex items-center truncate shadow-2xs"
                                           style="left: {{ $leftPct }}%; width: {{ $widthPct }}%;">
                                            {{ $proj->name }}
                                        </a>
                                    @else
                                        <div class="h-full flex items-center justify-center text-[11.5px] text-[#8c8881]">No schedule dates set</div>
                                    @endif
                                </div>
                            </div>
                            @if(empty($isClient))
                            <form x-show="editing" x-cloak action="{{ route('reports.lineup.update', $proj->id) }}" method="POST" class="mt-2.5 flex flex-wrap items-center gap-2 text-[12.5px] bg-[#fbfaf8] p-2.5 rounded border border-[#e5e2dc]">
                                @csrf
                                <label class="font-semibold">Start:</label>
                                <input type="date" name="start_date" value="{{ $proj->start_date ? \Carbon\Carbon::parse($proj->start_date)->format('Y-m-d') : '' }}" class="px-2 py-1 rounded border border-[#d8d4cc] bg-white">
                                <label class="font-semibold">End:</label>
                                <input type="date" name="end_date" value="{{ $proj->end_date ? \Carbon\Carbon::parse($proj->end_date)->format('Y-m-d') : '' }}" class="px-2 py-1 rounded border border-[#d8d4cc] bg-white">
                                <button type="submit" class="px-3 py-1 rounded bg-[#199849] text-white font-semibold cursor-pointer">Save</button>
                                <button type="button" @click="editing = false" class="px-2 py-1 text-[#6d6a65] cursor-pointer">Cancel</button>
                            </form>
                            @endif
                        </div>
                    @empty
                        <p class="p-8 text-center text-[#6d6a65]">No active projects.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
