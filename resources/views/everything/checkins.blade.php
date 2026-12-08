@extends('layouts.app')

@section('title', 'All Check-ins - Everything')

@section('content')
<div class="max-w-[960px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('everything.index') }}" class="font-bold text-[#1d2d35] underline">Everything</a>
            <span class="text-[#8c8881]">‹</span>
            <span>All Automatic Check-ins</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">All Check-ins</h1>

            <div class="mt-6 divide-y divide-[#ece9e2]">
                @forelse($checkins as $ch)
                    <a href="{{ route('projects.checkins', $ch->project_id) }}" class="py-3.5 block hover:bg-[#fbfaf8] px-2 -mx-2 rounded">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-[15px] font-bold text-[#1d2d35]">{{ $ch->question }}</div>
                            @if($ch->is_paused)<span class="px-2 py-0.5 rounded bg-[#f2f0ec] text-[#6d6a65] text-[11px] font-semibold">Paused</span>@endif
                        </div>
                        @if($ch->answers && $ch->answers->isNotEmpty())
                            @php $latestAns = $ch->answers->last(); @endphp
                            <p class="text-[14px] text-[#283c46] mt-1"><strong>{{ $latestAns->user->name ?? 'Team' }}</strong>: {{ \Illuminate\Support\Str::limit($latestAns->answer, 180) }}</p>
                        @endif
                        <div class="text-[12.5px] text-[#6d6a65] mt-1">
                            <strong>{{ $ch->project->name ?? 'Project' }}</strong>
                            @if($ch->asked_of) &middot; Asked of {{ $ch->asked_of }} @endif
                            &middot; {{ $ch->answers ? $ch->answers->count() : 0 }} {{ Str::plural('answer', $ch->answers ? $ch->answers->count() : 0) }}
                            &middot; {{ $ch->created_at?->timezone('Asia/Kolkata')->format('M j, Y') }}
                        </div>
                    </a>
                @empty
                    <p class="py-10 text-center text-[#6d6a65]">No check-in questions or answers recorded yet.</p>
                @endforelse
            </div>

            <div class="mt-6">{{ $checkins->links() }}</div>
        </div>
    </div>
</div>
@endsection
