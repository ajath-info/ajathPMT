@extends('layouts.app')

@section('title', 'Tasks Added & Completed - Reports')

@section('content')
<div class="max-w-[920px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('reports.index') }}" class="font-bold text-[#1d2d35] underline">All Reports</a>
            <span class="text-[#8c8881]">‹</span>
            <span>Tasks Added &amp; Completed</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">Tasks Added &amp; Completed</h1>
                <div class="inline-flex rounded-[6px] border border-[#d8d4cc] bg-[#f6f5f1] p-0.5 text-[12.5px]">
                    @foreach([7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '1 year'] as $d => $lbl)
                        <a href="{{ route('reports.todos_progress', ['days' => $d]) }}"
                           class="px-3 py-1 rounded-[4px] {{ $days === $d ? 'bg-white font-bold text-[#1d2d35] shadow-2xs' : 'text-[#6d6a65]' }}">{{ $lbl }}</a>
                    @endforeach
                </div>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-4">
                <div class="p-4 rounded-[10px] border border-[#e5e2dc] bg-[#fbfaf8]">
                    <div class="text-[12px] font-bold uppercase tracking-wider text-[#6d6a65]">Added (last {{ $days }}d)</div>
                    <div class="text-[28px] font-black text-[#1b6ac9] mt-1">{{ number_format($addedCount) }}</div>
                </div>
                <div class="p-4 rounded-[10px] border border-[#e5e2dc] bg-[#f0fdf4]">
                    <div class="text-[12px] font-bold uppercase tracking-wider text-[#166534]">Completed (last {{ $days }}d)</div>
                    <div class="text-[28px] font-black text-[#199849] mt-1">{{ number_format($completedCount) }}</div>
                </div>
            </div>

            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h2 class="text-[16px] font-extrabold text-[#1d2d35] pb-2 border-b border-[#ece9e2]">Recently Completed ({{ $completedTasks->count() }})</h2>
                    <div class="divide-y divide-[#f0ede8]">
                        @forelse($completedTasks as $t)
                            <div class="py-2.5">
                                <a href="{{ route('projects.tasks.show', [$t->project_id, $t->id]) }}" class="text-[14px] font-semibold text-[#1d2d35] hover:text-[#1b6ac9]">✓ {{ $t->title }}</a>
                                <div class="text-[12px] text-[#6d6a65]">{{ $t->project->name ?? 'Project' }} &middot; {{ $t->completer->name ?? ($t->assignee->name ?? 'Team') }} &middot; {{ $t->updated_at?->timezone('Asia/Kolkata')->format('M j, Y') }}</div>
                            </div>
                        @empty
                            <p class="py-6 text-[13.5px] text-[#6d6a65]">No tasks completed in this window.</p>
                        @endforelse
                    </div>
                </div>

                <div>
                    <h2 class="text-[16px] font-extrabold text-[#1d2d35] pb-2 border-b border-[#ece9e2]">Recently Added ({{ $addedTasks->count() }})</h2>
                    <div class="divide-y divide-[#f0ede8]">
                        @forelse($addedTasks as $t)
                            <div class="py-2.5">
                                <a href="{{ route('projects.tasks.show', [$t->project_id, $t->id]) }}" class="text-[14px] font-semibold text-[#1d2d35] hover:text-[#1b6ac9]">{{ $t->title }}</a>
                                <div class="text-[12px] text-[#6d6a65]">{{ $t->project->name ?? 'Project' }} &middot; {{ $t->creator->name ?? 'Team' }} &middot; {{ $t->created_at?->timezone('Asia/Kolkata')->format('M j, Y') }}</div>
                            </div>
                        @empty
                            <p class="py-6 text-[13.5px] text-[#6d6a65]">No tasks added in this window.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
