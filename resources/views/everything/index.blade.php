@extends('layouts.app')

@section('title', 'Everything - Ajath Workspace')

@section('content')
<div class="max-w-[920px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] px-7 sm:px-12 pt-8 pb-16">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-5 border-b border-[#ece9e2]">
            <div>
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">Everything</h1>
                <p class="text-[14.5px] text-[#6d6a65] mt-0.5">Browse every message, file, task, comment, check-in, and forwarded email across <strong>{{ $org->name ?? 'your workspace' }}</strong>.</p>
            </div>
            <a href="{{ route('search.index') }}" class="px-3.5 py-1.5 rounded-full border border-[#d8d4cc] hover:bg-[#f6f4f0] text-[13px] font-semibold">🔍 Global Search</a>
        </div>

        <div class="mt-7 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <a href="{{ route('everything.messages') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="text-[18px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">💬 All Messages</div>
                <div class="text-[24px] font-black text-[#1d2d35] mt-2">{{ number_format($counts['messages']) }}</div>
                <p class="text-[13px] text-[#6d6a65] mt-1">Message Board posts across every project.</p>
            </a>

            <a href="{{ route('everything.files') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="text-[18px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">📁 All Docs &amp; Files</div>
                <div class="text-[24px] font-black text-[#1d2d35] mt-2">{{ number_format($counts['files']) }}</div>
                <p class="text-[13px] text-[#6d6a65] mt-1">PDFs, images, spreadsheets, docs, and media.</p>
            </a>

            <a href="{{ route('everything.tasks') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="text-[18px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">✅ All Tasks &amp; Cards</div>
                <div class="text-[24px] font-black text-[#1d2d35] mt-2">{{ number_format($counts['tasks']) }}</div>
                <p class="text-[13px] text-[#6d6a65] mt-1">To-dos and Card Table cards across projects.</p>
            </a>

            <a href="{{ route('everything.comments') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="text-[18px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">💭 All Comments</div>
                <div class="text-[24px] font-black text-[#1d2d35] mt-2">{{ number_format($counts['comments']) }}</div>
                <p class="text-[13px] text-[#6d6a65] mt-1">Discussion replies and task comments.</p>
            </a>

            <a href="{{ route('everything.checkins') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="text-[18px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">🔁 All Check-ins</div>
                <div class="text-[24px] font-black text-[#1d2d35] mt-2">{{ number_format($counts['checkins']) }}</div>
                <p class="text-[13px] text-[#6d6a65] mt-1">Automatic Check-in questions and answers.</p>
            </a>

            <a href="{{ route('everything.forwards') }}" class="p-5 rounded-[10px] border border-[#e5e2dc] hover:border-[#1b6ac9] bg-[#fdfcfa] hover:bg-white transition-all group">
                <div class="text-[18px] font-extrabold text-[#1d2d35] group-hover:text-[#1b6ac9]">✉️ All Email Forwards</div>
                <div class="text-[24px] font-black text-[#1d2d35] mt-2">{{ number_format($counts['forwards']) }}</div>
                <p class="text-[13px] text-[#6d6a65] mt-1">Emails forwarded into project workspaces.</p>
            </a>
        </div>
    </div>
</div>
@endsection
