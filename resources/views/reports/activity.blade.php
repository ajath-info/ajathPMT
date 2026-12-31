@extends('layouts.app')

@section('title', "Someone's Activity - Reports")

@section('content')
<div class="max-w-[920px] mx-auto pb-20 font-sans text-[#1d2d35]" x-data="{ q: '' }">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('reports.index') }}" class="font-bold text-[#1d2d35] underline">All Reports</a>
            <span class="text-[#8c8881]">‹</span>
            <span>Someone&rsquo;s Activity</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">Someone&rsquo;s Activity</h1>
            <p class="text-[14px] text-[#6d6a65] mt-1">Pick anyone on the account to view their timeline across all projects.</p>

            <input type="text" x-model="q" placeholder="Filter people..." class="mt-4 w-full max-w-[320px] px-3 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[14px]">

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                @foreach($people as $pp)
                    @php $ppHay = strtolower(preg_replace('/\s+/', ' ', $pp->name . (!empty($isFullAccess) && $pp->email ? ' ' . $pp->email : ''))); @endphp
                    <a href="{{ route('my.activity', ['user_id' => $pp->id]) }}"
                       x-show="!q.trim() || {{ \Illuminate\Support\Js::from($ppHay, JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(q.trim().toLowerCase())"
                       class="p-3.5 rounded-[8px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all">
                        <div class="text-[14.5px] font-bold text-[#1d2d35] truncate">{{ $pp->name }}</div>
                        <div class="text-[12px] text-[#6d6a65] truncate">{{ $pp->job_title ?: (!empty($isFullAccess) ? $pp->email : '') }}</div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
