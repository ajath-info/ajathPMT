@extends('layouts.app')

@section('title', 'Daylight - Team Timezones')

@section('content')
<div class="max-w-[960px] mx-auto pb-20 font-sans text-[#1d2d35]" x-data="{ filter: '' }">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('reports.index') }}" class="font-bold text-[#1d2d35] underline">All Reports</a>
            <span class="text-[#8c8881]">‹</span>
            <span>Daylight</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">☀️ Daylight</h1>
                    <p class="text-[14px] text-[#6d6a65] mt-0.5">Live local working hours (9am&ndash;6pm) for everyone on <strong>{{ $org->name }}</strong>.</p>
                </div>
                <input type="text" x-model="filter" placeholder="Filter people..." class="px-3 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13.5px] w-48">
            </div>

            <div class="mt-6 divide-y divide-[#ece9e2]">
                @foreach($members as $m)
                    @php
                        $pct = round((($m->hour * 60 + $m->minute) / 1440) * 100, 1);
                        $daylightHay = strtolower(preg_replace('/\s+/', ' ', $m->user->name . ' ' . $m->company . ' ' . $m->timezone));
                    @endphp
                    <div x-show="!filter.trim() || {{ \Illuminate\Support\Js::from($daylightHay, JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(filter.trim().toLowerCase())"
                         class="py-3 grid grid-cols-12 items-center gap-3">
                        <div class="col-span-5 sm:col-span-4 min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full {{ $m->is_work_hours ? 'bg-[#2ea44f]' : 'bg-[#9ca3af]' }} shrink-0" title="{{ $m->is_work_hours ? 'Working hours' : 'Off hours' }}"></span>
                                <a href="{{ route('my.pings.show', $m->user->id) }}" class="text-[14px] font-bold text-[#1d2d35] hover:text-[#1b6ac9] truncate">{{ $m->user->name }}</a>
                            </div>
                            <div class="text-[11.5px] text-[#6d6a65] truncate pl-4">{{ $m->company }} &middot; {{ $m->timezone }}</div>
                        </div>
                        <div class="col-span-4 sm:col-span-5">
                            <div class="relative h-5 rounded-full overflow-hidden bg-gradient-to-r from-[#1e293b] via-[#fef08a] to-[#1e293b] border border-[#e5e2dc]">
                                <!-- 9am to 6pm working band (37.5% to 75%) -->
                                <div class="absolute top-0 bottom-0 bg-[#fde047]/65 border-x border-[#ca8a04]/40" style="left: 37.5%; width: 37.5%;"></div>
                                <div class="absolute top-0 bottom-0 w-[3px] bg-[#1d2d35]" style="left: {{ $pct }}%"></div>
                            </div>
                        </div>
                        <div class="col-span-3 text-right text-[12.5px] font-semibold {{ $m->is_work_hours ? 'text-[#166534]' : 'text-[#6d6a65]' }}">
                            {{ $m->local_time }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
