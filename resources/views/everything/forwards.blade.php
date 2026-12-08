@extends('layouts.app')

@section('title', 'All Email Forwards - Everything')

@section('content')
<div class="max-w-[960px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('everything.index') }}" class="font-bold text-[#1d2d35] underline">Everything</a>
            <span class="text-[#8c8881]">‹</span>
            <span>All Email Forwards</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">All Email Forwards</h1>

            <div class="mt-6 divide-y divide-[#ece9e2]">
                @forelse($forwards as $fw)
                    <a href="{{ route('projects.email-forwards', $fw->project_id) }}" class="py-3.5 block hover:bg-[#fbfaf8] px-2 -mx-2 rounded">
                        <div class="text-[15.5px] font-bold text-[#1b6ac9]">{{ $fw->subject }}</div>
                        <div class="text-[12.5px] text-[#6d6a65] mt-0.5">
                            <strong>{{ $fw->project->name ?? 'Project' }}</strong> &middot;
                            From {{ $fw->from_name ?: 'Sender' }}@if($fw->from_email) &lt;{{ $fw->from_email }}&gt;@endif &middot;
                            {{ $fw->created_at?->timezone('Asia/Kolkata')->format('M j, Y · g:ia') }}
                        </div>
                        @if(!empty($fw->body))
                            <p class="text-[13.5px] text-[#283c46] line-clamp-2 mt-1">{{ \Illuminate\Support\Str::limit(strip_tags((string) $fw->body), 180) }}</p>
                        @endif
                    </a>
                @empty
                    <p class="py-10 text-center text-[#6d6a65]">No forwarded emails yet. Open any project&rsquo;s Email Forwards tool to forward emails into the workspace.</p>
                @endforelse
            </div>

            <div class="mt-6">{{ $forwards->links() }}</div>
        </div>
    </div>
</div>
@endsection
