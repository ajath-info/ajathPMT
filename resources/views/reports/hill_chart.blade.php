@extends('layouts.app')

@section('title', 'Hilltop View (Hill Charts) - Reports')

@section('content')
<div class="max-w-[920px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('reports.index') }}" class="font-bold text-[#1d2d35] underline">All Reports</a>
            <span class="text-[#8c8881]">‹</span>
            <span>Hilltop View</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">Hilltop View</h1>
            <p class="text-[14px] text-[#6d6a65] mt-1">All Hill-Chart-tracked to-do lists across active projects. Enable Hill Charts from any list&rsquo;s <strong>•••</strong> menu in To-dos.</p>

            <div class="mt-7 space-y-6">
                @forelse($byProject as $group)
                    @php
                        $colors = ['#2ea44f', '#2573d8', '#d97706', '#9333ea', '#e11d48', '#0891b2'];
                    @endphp
                    <div class="p-6 rounded-[10px] border border-[#e5e2dc] bg-[#fdfcfa]">
                        <div class="flex items-center justify-between mb-4">
                            <a href="{{ route('projects.tasks', $group->project->id) }}" class="text-[18px] font-extrabold text-[#1d2d35] hover:text-[#1b6ac9]">
                                {{ $group->project->name }}
                            </a>
                            <span class="text-[12.5px] text-[#6d6a65]">{{ $group->lists->count() }} tracked {{ Str::plural('list', $group->lists->count()) }}</span>
                        </div>

                        <svg viewBox="0 0 420 110" class="w-full max-w-[540px] mx-auto">
                            <path d="M 20 90 C 110 90, 140 16, 210 16 C 280 16, 310 90, 400 90" fill="none" stroke="#c7c3bc" stroke-width="2.5"/>
                            <line x1="210" y1="12" x2="210" y2="95" stroke="#e5e2dc" stroke-dasharray="4 4"/>
                            <text x="105" y="106" text-anchor="middle" font-size="10" fill="#8c8881">FIGURING THINGS OUT</text>
                            <text x="315" y="106" text-anchor="middle" font-size="10" fill="#8c8881">MAKING IT HAPPEN</text>
                            @foreach($group->lists as $idx => $lst)
                                @php
                                    $p = max(0, min(100, $lst->position));
                                    $cx = 20 + ($p * 3.8);
                                    $cy = 90 - (74 * exp(-pow(($p - 50) / 26, 2)));
                                    $col = $colors[$idx % count($colors)];
                                @endphp
                                <circle cx="{{ round($cx, 1) }}" cy="{{ round($cy, 1) }}" r="7" fill="{{ $col }}" stroke="#ffffff" stroke-width="2">
                                    <title>{{ $lst->list_name }} ({{ $p }}%)</title>
                                </circle>
                            @endforeach
                        </svg>

                        <div class="mt-4 flex flex-wrap gap-3 justify-center">
                            @foreach($group->lists as $idx => $lst)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-[#e5e2dc] text-[12.5px]">
                                    <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $colors[$idx % count($colors)] }}"></span>
                                    <strong>{{ $lst->list_name }}</strong>
                                    <span class="text-[#6d6a65]">({{ $lst->position }}% &middot; {{ $lst->done_count }}/{{ $lst->open_count + $lst->done_count }})</span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="p-8 rounded-[10px] border border-dashed border-[#d8d4cc] bg-[#fbfaf8] text-center">
                        <p class="text-[15px] font-bold text-[#1d2d35]">No Hill Charts tracked yet</p>
                        <p class="text-[13.5px] text-[#6d6a65] mt-1">Open any project&rsquo;s <strong>To-dos</strong> tool, click <strong>•••</strong> next to a to-do list, and choose <strong>Track this on the Hill Chart</strong>.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
