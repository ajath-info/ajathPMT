@extends('layouts.app')

@section('title', 'Email Forwards - ' . $project->name)

@section('content')
<div class="max-w-[920px] mx-auto pb-20 font-sans text-[#1d2d35]" x-data="{ composeOpen: false }">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-88px)] overflow-hidden">
        <div class="px-6 py-3 border-b border-[#ece9e2] flex items-center justify-between text-[13.5px]">
            <div class="flex items-center gap-1.5">
                <a href="{{ route('projects.show', $project->id) }}" class="font-bold text-[#1d2d35] hover:underline">{{ $project->name }}</a>
                <span class="text-[#8c8881]">›</span>
                <span>Email Forwards</span>
            </div>
            <button type="button" @click="composeOpen = !composeOpen" class="px-3.5 py-1.5 rounded-full bg-[#199849] hover:bg-[#147a3a] text-white font-bold text-[12.5px] cursor-pointer">
                + Forward an email
            </button>
        </div>

        <div class="px-8 sm:px-14 pt-8 pb-16">
            <h1 class="text-[28px] sm:text-[32px] font-black text-[#1d2d35] tracking-[-0.025em]">Email Forwards</h1>
            <p class="mt-1.5 text-[14.5px] text-[#6d6a65]">
                Forward important emails into <strong>{{ $project->name }}</strong> using <code class="px-1.5 py-0.5 rounded bg-[#f4f2ee] text-[#1d2d35] text-[12.5px]">project-{{ $project->id }}@workspace.ajath.com</code> or log one below.
            </p>

            <div x-show="composeOpen" x-cloak class="mt-6 rounded-[10px] border border-[#dcd8d0] bg-[#fbfaf8] p-5">
                <form action="{{ route('projects.email-forwards.store', $project->id) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Email Subject *</label>
                        <input type="text" name="subject" required placeholder="e.g., Re: Client Approval & Final Scope" class="w-full px-3 py-2 border border-[#d6d2c9] rounded-[6px] bg-white text-[14px]">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[13px] font-bold mb-1">Original Sender Name</label>
                            <input type="text" name="from_name" value="{{ $user->name }}" class="w-full px-3 py-2 border border-[#d6d2c9] rounded-[6px] bg-white text-[14px]">
                        </div>
                        <div>
                            <label class="block text-[13px] font-bold mb-1">Original Sender Email</label>
                            <input type="email" name="from_email" value="{{ $user->email }}" class="w-full px-3 py-2 border border-[#d6d2c9] rounded-[6px] bg-white text-[14px]">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[13px] font-bold mb-1">Email Body</label>
                        <textarea name="body" rows="5" placeholder="Paste the forwarded email content here..." class="w-full px-3 py-2 border border-[#d6d2c9] rounded-[6px] bg-white text-[14px]"></textarea>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="px-4 py-1.5 rounded-full bg-[#199849] hover:bg-[#147a3a] text-white font-bold text-[13px] cursor-pointer">Save forwarded email</button>
                        <button type="button" @click="composeOpen = false" class="px-4 py-1.5 rounded-full border border-[#d6d2c9] bg-white text-[13px] cursor-pointer">Cancel</button>
                    </div>
                </form>
            </div>

            <div class="mt-7 divide-y divide-[#ece9e2]">
                @forelse($forwards as $ef)
                    <div class="py-4">
                        <div class="flex items-baseline justify-between gap-3">
                            <h3 class="text-[16px] font-bold text-[#1d2d35]">{{ $ef->subject }}</h3>
                            <span class="text-[12px] text-[#6d6a65] whitespace-nowrap">{{ $ef->created_at->timezone('Asia/Kolkata')->format('M j, Y · g:ia') }}</span>
                        </div>
                        <div class="text-[12.5px] text-[#6d6a65] mt-0.5">
                            From <strong>{{ $ef->from_name ?: 'Sender' }}</strong>@if($ef->from_email) &lt;{{ $ef->from_email }}&gt;@endif
                        </div>
                        @if($ef->body)
                            <div class="mt-2.5 text-[14px] text-[#283c46] leading-relaxed bg-[#fbfaf8] rounded-[8px] border border-[#ece9e2] p-3.5">{!! \App\Support\RichText::render($ef->body) !!}</div>
                        @endif
                    </div>
                @empty
                    <div class="py-14 text-center text-[14px] text-[#6d6a65]">
                        No forwarded emails in this project yet. Click <strong>+ Forward an email</strong> above to add one.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
