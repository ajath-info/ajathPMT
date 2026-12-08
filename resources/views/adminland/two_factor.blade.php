@extends('layouts.app')

@section('title', 'Require Two-Factor Authentication - Adminland')

@section('content')
<div class="max-w-[820px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center text-[13.5px]">
            <a href="{{ route('adminland.index') }}" class="font-bold text-[#1d2d35] underline decoration-[#8c8881] hover:text-black">Adminland</a>
        </div>

        <div class="px-8 sm:px-14 pt-8 pb-16 space-y-7">
            <div>
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">Require two-factor authentication</h1>
                <p class="text-[14.5px] text-[#6d6a65] mt-1">Require everyone on <strong>{{ $org->name }}</strong> to protect their login with 2FA or verified Google Sign-In.</p>
            </div>

            @if(session('success'))
                <div class="px-4 py-2.5 rounded-[8px] bg-[#f0fdf4] border border-[#bbf7d0] text-[#166534] text-[13.5px] font-semibold">{{ session('success') }}</div>
            @endif

            <form action="{{ route('adminland.two_factor.update') }}" method="POST" class="p-5 rounded-[10px] border border-[#e5e2dc] bg-[#fbfaf8] flex flex-wrap items-center justify-between gap-4">
                @csrf
                <div>
                    <div class="text-[15px] font-bold text-[#1d2d35]">Workspace 2FA policy</div>
                    <div class="text-[13px] text-[#6d6a65] mt-0.5">
                        Currently: <strong>{{ $require2fa ? 'Required for all members' : 'Optional (recommended)' }}</strong>
                    </div>
                </div>
                <input type="hidden" name="require_2fa" value="{{ $require2fa ? '0' : '1' }}">
                <button type="submit" class="px-4 py-1.5 rounded-full {{ $require2fa ? 'bg-white border border-[#d8d4cc] text-[#1d2d35]' : 'bg-[#199849] text-white' }} text-[13.5px] font-bold cursor-pointer">
                    {{ $require2fa ? 'Disable 2FA requirement' : 'Require 2FA for everyone' }}
                </button>
            </form>

            <div>
                <h2 class="text-[16px] font-extrabold text-[#1d2d35] pb-2 border-b border-[#ece9e2]">Authentication Status ({{ $members->count() }} active people)</h2>
                <div class="divide-y divide-[#ece9e2]">
                    @foreach($members->sortBy(fn($m) => strtolower($m->user->name)) as $m)
                        <div class="py-2.5 flex items-center justify-between gap-3 text-[14px]">
                            <div class="min-w-0">
                                <span class="font-bold text-[#1d2d35]">{{ $m->user->name }}</span>
                                <span class="text-[#6d6a65] ml-1.5 text-[13px]">{{ $m->user->email }}</span>
                            </div>
                            <span class="text-[12.5px] font-semibold {{ $m->auth_badge ? 'text-[#198744]' : 'text-[#8c8881]' }}">
                                {{ $m->auth_badge ?: 'Password only' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
