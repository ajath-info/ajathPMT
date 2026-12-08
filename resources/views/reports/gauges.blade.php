@extends('layouts.app')

@section('title', 'Mission Control (Gauges) - Reports')

@section('content')
<div class="max-w-[980px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('reports.index') }}" class="font-bold text-[#1d2d35] underline">All Reports</a>
            <span class="text-[#8c8881]">‹</span>
            <span>Mission Control</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">Mission Control</h1>
            <p class="text-[14px] text-[#6d6a65] mt-1">Project health gauges and latest progress needles across all {{ $projects->count() }} active projects.</p>

            <div class="mt-7 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($projects as $p)
                    @php
                        $pct = max(0, min(100, (int) $p->gauge_percent));
                        $angle = -90 + ($pct * 1.8);
                        $statusBadge = match($p->gauge_status) {
                            'off_track' => ['Off track', 'bg-[#fef2f2] text-[#b91c1c] border-[#fca5a5]'],
                            'some_risk' => ['Some risk', 'bg-[#fefce8] text-[#a16207] border-[#fde047]'],
                            'not_started' => ['Not started', 'bg-[#f3f4f6] text-[#4b5563] border-[#d1d5db]'],
                            default => ['On track', 'bg-[#f0fdf4] text-[#166534] border-[#86efac]'],
                        };
                    @endphp
                    <a href="{{ route('projects.gauge', $p->id) }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <h2 class="text-[15.5px] font-extrabold text-[#1d2d35] leading-snug">{{ $p->name }}</h2>
                                <span class="px-2 py-0.5 rounded-full border text-[10.5px] font-bold shrink-0 {{ $statusBadge[1] }}">{{ $statusBadge[0] }}</span>
                            </div>
                            <div class="mt-4 flex flex-col items-center justify-center text-[#1d2d35]">
                                <svg viewBox="0 0 140 78" class="w-[140px] h-[74px]">
                                    <path d="M 15 68 A 55 55 0 0 1 125 68" fill="none" stroke="currentColor" stroke-opacity="0.2" stroke-width="10" stroke-linecap="round"/>
                                    <path d="M 15 68 A 55 55 0 0 1 125 68" fill="none" stroke="#2ea44f" stroke-width="10" stroke-linecap="round"
                                          stroke-dasharray="173" stroke-dashoffset="{{ round(173 - (173 * $pct / 100)) }}"/>
                                    <g transform="translate(70,68) rotate({{ $angle }})">
                                        <line x1="0" y1="0" x2="0" y2="-44" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                                        <circle cx="0" cy="0" r="5" fill="currentColor"/>
                                    </g>
                                </svg>
                                <div class="text-[14px] font-extrabold mt-0.5">{{ $pct }}%</div>
                            </div>
                            @if(!empty($p->gauge_note))
                                <p class="text-[12.5px] text-[#6d6a65] line-clamp-2 mt-2">{{ $p->gauge_note }}</p>
                            @endif
                        </div>
                        <div class="mt-3 pt-2.5 border-t border-[#ece9e2] flex items-center justify-between text-[12px] text-[#6d6a65]">
                            <span>{{ $p->completed_tasks_count }}/{{ $p->tasks_count }} tasks</span>
                            <span class="text-[#1b6ac9] font-semibold">Move needle →</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
