@extends('layouts.auth')

@section('title', 'Set a new password')

@section('content')
<div class="w-full">
    <div class="w-full bg-white rounded-[12px] border border-[#e5e2dc] shadow-[0_2px_12px_rgba(0,0,0,0.06)] px-6 sm:px-7 pt-6 pb-6">
        <h1 class="text-[18px] font-extrabold text-[#1d1c1b] text-center mb-3">
            Set a new password
        </h1>

        <p class="text-[13px] text-[#6d6a65] text-center leading-snug mb-4">
            Choose a strong password for your workspace account.
        </p>

        @if ($errors->any())
        <div class="mb-4 bg-[#fef2f2] border border-[#fecaca] text-[#dc2626] text-[12px] rounded-[6px] p-2.5 space-y-0.5">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
        @endif

        <form action="{{ route('password.update') }}" method="POST" class="space-y-3.5">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="reset-email" class="block text-[12.5px] font-bold text-[#1d1c1b] mb-1">Email address</label>
                <input type="email" id="reset-email" name="email" value="{{ old('email', $email) }}" required
                       class="w-full h-[38px] px-3 rounded-[5px] border border-[#d4d0c8] bg-white text-[13.5px] text-[#1d1c1b] focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#93c5fd]/40">
            </div>

            <div>
                <label for="reset-password" class="block text-[12.5px] font-bold text-[#1d1c1b] mb-1">New password</label>
                <input type="password" id="reset-password" name="password" required minlength="6" autofocus
                       placeholder="At least 6 characters"
                       class="w-full h-[38px] px-3 rounded-[5px] border border-[#d4d0c8] bg-white text-[13.5px] text-[#1d1c1b] focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#93c5fd]/40">
            </div>

            <div>
                <label for="reset-password-confirm" class="block text-[12.5px] font-bold text-[#1d1c1b] mb-1">Confirm new password</label>
                <input type="password" id="reset-password-confirm" name="password_confirmation" required minlength="6"
                       placeholder="Re-enter password"
                       class="w-full h-[38px] px-3 rounded-[5px] border border-[#d4d0c8] bg-white text-[13.5px] text-[#1d1c1b] focus:outline-none focus:border-[#2563eb] focus:ring-2 focus:ring-[#93c5fd]/40">
            </div>

            <button type="submit"
                    class="mt-1 w-full h-[40px] rounded-[5px] bg-[#1f883d] hover:bg-[#1a7433] text-white text-[13.5px] font-bold transition-colors cursor-pointer">
                Reset password
            </button>
        </form>
    </div>

    <div class="mt-5 text-center text-[12px]">
        <a href="{{ route('login') }}" class="underline text-[#1d64c8] hover:opacity-80">Back to Log in</a>
    </div>
</div>
@endsection
