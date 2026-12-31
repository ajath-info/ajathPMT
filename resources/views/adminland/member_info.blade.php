@extends('layouts.app')

@section('title', 'Adminland - Ajath Workspace')

@section('content')
<div class="max-w-[780px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] px-8 sm:px-14 pt-9 pb-16">
        <h1 class="text-[30px] sm:text-[34px] font-extrabold text-[#1d2d35] tracking-[-0.025em] leading-tight">
            Adminland
        </h1>
        <p class="text-[15.5px] text-[#6d6a65] mt-1">
            Reach out to an owner or administrator below if you need help with account settings, billing, or people on <strong class="text-[#1d2d35]">{{ $org->name ?? 'your workspace' }}</strong>.
        </p>

        <div class="mt-8">
            <h2 class="text-[18px] font-extrabold text-[#1d2d35] pb-2 border-b border-[#e5e2dc]">
                Owners &amp; Administrators
            </h2>
            <div class="mt-4 divide-y divide-[#ece9e2]">
                @forelse($admins ?? [] as $adm)
                    @php
                        $au = $adm->user;
                        $aClean = trim(preg_replace('/\s*\([^)]*\)/', '', (string) $au->name));
                        $aParts = preg_split('/\s+/', $aClean !== '' ? $aClean : $au->name);
                        $aInit = count($aParts) >= 2 ? strtoupper(substr($aParts[0], 0, 1) . substr(end($aParts), 0, 1)) : strtoupper(substr($aClean ?: $au->name, 0, 2));
                        $aAvatar = ($au->avatar_url && !str_contains($au->avatar_url, 'dicebear') && !str_contains($au->avatar_url, 'pravatar')) ? $au->avatar_url : null;
                        $isOwner = strtoupper((string) ($adm->role ?? '')) === 'OWNER';
                    @endphp
                    <div class="py-3.5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            @if($aAvatar)
                                <img src="{{ $aAvatar }}" alt="{{ $au->name }}" class="w-[38px] h-[38px] rounded-full object-cover shrink-0">
                            @else
                                <span class="w-[38px] h-[38px] rounded-full bg-[#00897b] text-white font-bold text-[13px] flex items-center justify-center shrink-0 select-none">{{ $aInit }}</span>
                            @endif
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-[15.5px] font-bold text-[#1d2d35] truncate">{{ $au->name }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold leading-none {{ $isOwner ? 'bg-[#e0669e] text-white' : 'bg-[#109888] text-white' }}">
                                        {{ $isOwner ? 'Owner' : 'Admin' }}
                                    </span>
                                </div>
                                @if(!empty($au->job_title))
                                    <div class="text-[13px] text-[#6d6a65] truncate">{{ $au->job_title }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-[14px] text-[#6d6a65]">No administrators assigned.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
