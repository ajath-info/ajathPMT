@extends('layouts.app')

@section('title', 'Manage Storage - Adminland')

@section('content')
@php
    $fmtBytes = function ($b) {
        $b = (int) $b;
        if ($b >= 1073741824) return number_format($b / 1073741824, 2) . ' GB';
        if ($b >= 1048576) return number_format($b / 1048576, 2) . ' MB';
        if ($b >= 1024) return number_format($b / 1024, 1) . ' KB';
        return $b . ' B';
    };
    $diskBytes = max($publicUploads['bytes'], $rootUploads['bytes']);
    $diskFiles = max($publicUploads['files'], $rootUploads['files']);
@endphp
<div class="max-w-[820px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center text-[13.5px]">
            <a href="{{ route('adminland.index') }}" class="font-bold text-[#1d2d35] underline decoration-[#8c8881] hover:text-black">Adminland</a>
        </div>

        <div class="px-8 sm:px-14 pt-8 pb-16 space-y-8">
            <div>
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">Manage storage</h1>
                <p class="text-[14.5px] text-[#6d6a65] mt-1">Real disk &amp; database usage for <strong>{{ $org->name }}</strong>.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="p-4 rounded-[10px] border border-[#e5e2dc] bg-[#fbfaf8]">
                    <div class="text-[12px] font-bold uppercase tracking-wider text-[#6d6a65]">Uploaded Files on Disk</div>
                    <div class="text-[24px] font-black text-[#1d2d35] mt-1">{{ $fmtBytes($diskBytes) }}</div>
                    <div class="text-[12.5px] text-[#6d6a65] mt-0.5">{{ number_format($diskFiles) }} stored files</div>
                </div>
                <div class="p-4 rounded-[10px] border border-[#e5e2dc] bg-[#fbfaf8]">
                    <div class="text-[12px] font-bold uppercase tracking-wider text-[#6d6a65]">Indexed Docs &amp; Files</div>
                    <div class="text-[24px] font-black text-[#1d2d35] mt-1">{{ number_format($counts['documents']) }}</div>
                    <div class="text-[12.5px] text-[#6d6a65] mt-0.5">{{ $dbDocBytes > 0 ? $fmtBytes($dbDocBytes) . ' recorded metadata' : 'Across ' . $counts['projects'] . ' projects' }}</div>
                </div>
                <div class="p-4 rounded-[10px] border border-[#e5e2dc] bg-[#fbfaf8]">
                    <div class="text-[12px] font-bold uppercase tracking-wider text-[#6d6a65]">Workspace Records</div>
                    <div class="text-[24px] font-black text-[#1d2d35] mt-1">{{ number_format($counts['discussions'] + $counts['tasks'] + $counts['messages']) }}</div>
                    <div class="text-[12.5px] text-[#6d6a65] mt-0.5">{{ number_format($counts['discussions']) }} msgs &middot; {{ number_format($counts['tasks']) }} tasks &middot; {{ number_format($counts['messages']) }} chats</div>
                </div>
            </div>

            <div>
                <h2 class="text-[16px] font-extrabold text-[#1d2d35] pb-2 border-b border-[#ece9e2]">Largest Projects by File Count</h2>
                <div class="divide-y divide-[#ece9e2]">
                    @foreach($topProjects as $tp)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <a href="{{ route('projects.docs', $tp->id) }}" class="text-[14.5px] font-bold text-[#1d2d35] hover:text-[#1b6ac9]">{{ $tp->name }}</a>
                            <span class="text-[13px] text-[#6d6a65]">{{ $tp->documents_count }} {{ Str::plural('file', $tp->documents_count) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
