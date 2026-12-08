@extends('layouts.app')

@section('title', 'My Events')

@section('content')
@php
    $now = now()->timezone('Asia/Kolkata');
    $todayKey = $now->format('Y-m-d');
    $monthYear = $now->format('F Y');
    $monthShort = $now->format('M');
    $dayNum = $now->format('j');
    $dayName = strtoupper($now->format('D'));

    $allEvents = collect($events ?? []);
    $todayEvents = $allEvents->filter(fn($ev) => $ev->due_date && \Carbon\Carbon::parse($ev->due_date)->format('Y-m-d') === $todayKey)->values();
    $otherEvents = $allEvents->filter(fn($ev) => $ev->due_date && \Carbon\Carbon::parse($ev->due_date)->format('Y-m-d') !== $todayKey)->values();
@endphp

<div x-data="{ filterQuery: '' }" class="w-full sm:w-[72vw] max-w-[1130px] mx-auto pt-2 pb-16">
    <div class="bg-white rounded-t-[10px] shadow-[0_1px_4px_rgba(0,0,0,0.07)] border border-[#e5e2dc] border-b-0 min-h-[calc(100vh-88px)] relative pt-6 sm:pt-8 pb-16">
        
        <!-- Top-Right Close Button (✕) -->
        <a href="{{ route('home') }}" 
           class="absolute top-3.5 right-3.5 p-1 text-[#1d2d35] hover:text-black transition-colors"
           title="Close">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </a>

        <!-- Header & Filter Input -->
        <div class="px-5 sm:px-10">
            <h1 class="text-[28px] sm:text-[34px] font-extrabold text-[#1d2d35] tracking-[-0.03em] leading-tight">
                My Events
            </h1>

            <div class="mt-2.5 flex flex-wrap items-center gap-2.5">
                <input type="text"
                       x-model="filterQuery"
                       placeholder="Filter..."
                       class="w-[248px] max-w-full h-[34px] px-3 bg-white border border-[#d6d3cd] rounded-[6px] text-[14.5px] text-[#1d2d35] placeholder-[#8c8881] focus:outline-none focus:border-[#1b6ac9] focus:ring-1 focus:ring-[#1b6ac9]">
                <a href="{{ route('reports.upcoming') }}" class="text-[13px] font-semibold text-[#1b6ac9] hover:underline">View upcoming schedule &rarr;</a>
            </div>

            <!-- Month Section Header -->
            <div class="mt-7">
                <h2 class="text-[20px] sm:text-[22px] font-bold text-[#1d2d35] tracking-[-0.02em] pb-2 border-b border-[#ece9e2]">
                    {{ $monthYear }}
                </h2>
            </div>
        </div>

        <!-- Highlighted Today Row -->
        <div class="mt-2 px-5 sm:px-10 py-4 bg-[#fdfae5] flex items-start gap-4 sm:gap-6">
            <div class="flex flex-col items-center flex-shrink-0">
                <div class="w-[46px] rounded-[6px] border-[1.5px] border-[#1d2d35] bg-white overflow-hidden text-center shadow-2xs">
                    <div class="bg-[#1d2d35] text-white text-[11px] font-bold py-[1.5px] leading-tight">
                        {{ $monthShort }}
                    </div>
                    <div class="text-[18px] font-extrabold text-[#1d2d35] leading-none pt-1">
                        {{ $dayNum }}
                    </div>
                    <div class="text-[9px] font-bold text-[#1d2d35] uppercase tracking-wider pb-1 pt-0.5 leading-none">
                        {{ $dayName }}
                    </div>
                </div>
                <span class="text-[9.5px] font-bold text-[#1d2d35] uppercase tracking-wider mt-1 leading-none">
                    TODAY
                </span>
            </div>

            <div class="flex-1 min-w-0 space-y-2.5 pt-1">
                @forelse($todayEvents as $ev)
                    @php
                        $evHay = strtolower(preg_replace('/\s+/', ' ', $ev->title . ' ' . ($ev->project->name ?? '')));
                        $evUrl = ($ev->status ?? '') === 'EVENT'
                            ? route('projects.schedule', $ev->project_id)
                            : route('projects.tasks.show', [$ev->project_id, $ev->id]);
                    @endphp
                    <a href="{{ $evUrl }}"
                       x-show="!filterQuery.trim() || {{ \Illuminate\Support\Js::from($evHay, JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(filterQuery.trim().toLowerCase())"
                       class="block p-2.5 rounded-[7px] bg-white/90 hover:bg-white border border-[#e8dfa6] transition-colors">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase {{ ($ev->status ?? '') === 'EVENT' ? 'bg-[#e6f2fa] text-[#1b6ac9]' : 'bg-[#dcfce7] text-[#166534]' }}">
                                {{ ($ev->status ?? '') === 'EVENT' ? 'Event' : 'Due Today' }}
                            </span>
                            <span class="text-[15px] font-bold text-[#1d2d35]">{{ $ev->title }}</span>
                        </div>
                        <div class="text-[12.5px] text-[#6d6a65] mt-0.5">
                            @if(!empty($ev->start_time))<span>{{ $ev->start_time }} &middot; </span>@endif
                            <span>{{ $ev->project->name ?? 'Project' }}</span>
                        </div>
                    </a>
                @empty
                    <div class="text-[15.5px] text-[#1d2d35] font-normal pt-2">
                        No events today
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Upcoming & Scheduled Events List -->
        @if($otherEvents->isNotEmpty())
        <div class="px-5 sm:px-10 mt-7 space-y-3">
            <h3 class="text-[14px] font-extrabold uppercase tracking-wider text-[#6d6a65] pb-1.5 border-b border-[#ece9e2]">
                Scheduled Dates &amp; Milestones ({{ $otherEvents->count() }})
            </h3>
            @foreach($otherEvents as $ev)
                @php
                    $dt = \Carbon\Carbon::parse($ev->due_date);
                    $evHay = strtolower(preg_replace('/\s+/', ' ', $ev->title . ' ' . ($ev->project->name ?? '') . ' ' . $dt->format('M j Y')));
                    $evUrl = ($ev->status ?? '') === 'EVENT'
                        ? route('projects.schedule', $ev->project_id)
                        : route('projects.tasks.show', [$ev->project_id, $ev->id]);
                @endphp
                <a href="{{ $evUrl }}"
                   x-show="!filterQuery.trim() || {{ \Illuminate\Support\Js::from($evHay, JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(filterQuery.trim().toLowerCase())"
                   class="flex items-start gap-3.5 py-2.5 px-3 -mx-3 rounded-[8px] hover:bg-[#fbfaf8] transition-colors">
                    <div class="w-[44px] rounded-[5px] border border-[#d8d4cc] bg-white text-center overflow-hidden shrink-0">
                        <div class="bg-[#6d6a65] text-white text-[10px] font-bold py-[1px] leading-tight">{{ $dt->format('M') }}</div>
                        <div class="text-[16px] font-extrabold text-[#1d2d35] py-0.5 leading-none">{{ $dt->format('j') }}</div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase {{ ($ev->status ?? '') === 'EVENT' ? 'bg-[#e6f2fa] text-[#1b6ac9]' : 'bg-[#f2f0ec] text-[#4a4640]' }}">
                                {{ ($ev->status ?? '') === 'EVENT' ? 'Event' : 'To-do' }}
                            </span>
                            <span class="text-[15px] font-bold text-[#1d2d35] break-words">{{ $ev->title }}</span>
                        </div>
                        <div class="text-[12.5px] text-[#6d6a65] mt-0.5">
                            {{ $dt->format('D, M j, Y') }}
                            @if(!empty($ev->start_time)) &middot; {{ $ev->start_time }} @endif
                            &middot; {{ $ev->project->name ?? 'Project' }}
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
        @endif

    </div>
</div>
@endsection
