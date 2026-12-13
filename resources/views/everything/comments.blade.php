@extends('layouts.app')

@section('title', 'All Comments - Everything')

@section('content')
<div class="max-w-[960px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('everything.index') }}" class="font-bold text-[#1d2d35] underline">Everything</a>
            <span class="text-[#8c8881]">‹</span>
            <span>All Comments</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">All Comments</h1>
                <form method="GET" class="flex items-center gap-2">
                    <input type="text" name="q" value="{{ $qTerm }}" placeholder="Search comments..." class="px-3 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px] w-52">
                    <button type="submit" class="px-3 py-1.5 rounded-[6px] bg-[#1b6ac9] text-white text-[12.5px] font-semibold cursor-pointer">Search</button>
                </form>
            </div>

            <div class="mt-6 divide-y divide-[#ece9e2]">
                @forelse($comments as $c)
                    <a href="{{ $c->url }}" class="py-3.5 block hover:bg-[#fbfaf8] px-2 -mx-2 rounded">
                        <div class="text-[13.5px]">
                            <strong class="text-[#1d2d35]">{{ $c->author }}</strong>
                            <span class="text-[#6d6a65]">on</span>
                            <span class="font-semibold text-[#1b6ac9]">{{ $c->title }}</span>
                            <span class="text-[#6d6a65]">&middot; {{ $c->project_name }} &middot; {{ $c->created_at?->timezone('Asia/Kolkata')->format('M j, Y · g:ia') }}</span>
                        </div>
                        <p class="text-[14px] text-[#283c46] mt-1 line-clamp-3">{{ \App\Support\RichText::plainSnippet((string) $c->content, 240) }}</p>
                    </a>
                @empty
                    <p class="py-10 text-center text-[#6d6a65]">No comments found.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
