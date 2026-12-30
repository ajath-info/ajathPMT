@extends('layouts.auth')

@section('title', 'Log out of Ajath Workspace')

@section('content')
<div class="w-full">
    <div class="w-full bg-white rounded-[12px] border border-[#e5e2dc] shadow-[0_2px_12px_rgba(0,0,0,0.06)] px-7 pt-6 pb-7 text-center">
        <h1 class="text-[17px] font-extrabold text-[#1d1c1b] mb-2 inline-flex w-full items-center justify-center gap-1.5">
            <span>Log out of</span>
            <img src="{{ asset('images/ajath-logo.png') }}?v=20261230" alt="Ajath" class="h-[22px] w-auto object-contain inline-block">
            <span>?</span>
        </h1>
        <p class="text-[13px] text-[#5c5955] mb-5">
            You are currently signed in as <span class="font-semibold text-[#1d1c1b]">{{ $user->name }}</span> ({{ $user->email }}).
        </p>

        <form action="{{ route('logout') }}" method="POST" class="space-y-2.5">
            @csrf
            <button type="submit"
                    class="w-full h-[40px] rounded-[6px] bg-[#c84b31] hover:bg-[#b33f27] text-white text-[13.5px] font-bold transition-colors cursor-pointer">
                Yes, log me out
            </button>
            <a href="{{ route('home') }}"
               class="w-full h-[38px] rounded-[6px] border border-[#d4d0c8] bg-white hover:bg-[#f7f5f2] text-[13px] font-semibold text-[#1d1c1b] inline-flex items-center justify-center transition-colors">
                Cancel and go back
            </a>
        </form>
    </div>
</div>
@endsection
