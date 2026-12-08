@extends('layouts.app')

@section('title', "What's Overdue - Reports")

@section('content')
<div class="max-w-[920px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('reports.index') }}" class="font-bold text-[#1d2d35] underline">All Reports</a>
            <span class="text-[#8c8881]">‹</span>
            <span>What&rsquo;s Overdue</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">What&rsquo;s Overdue</h1>
                    <p class="text-[14px] text-[#6d6a65] mt-0.5">{{ $tasks->count() }} overdue {{ Str::plural('task', $tasks->count()) }} across active projects.</p>
                </div>
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    <select name="project_id" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px]">
                        <option value="">All projects</option>
                        @foreach($projects as $p)
                            <option value="{{ $p->id }}" @selected((string) request('project_id') === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    <select name="person_id" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px]">
                        <option value="">Everyone</option>
                        @foreach($people as $pp)
                            <option value="{{ $pp->id }}" @selected((string) request('person_id') === (string) $pp->id)>{{ $pp->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="mt-6 divide-y divide-[#ece9e2]">
                @forelse($tasks as $t)
                    @php
                        $due = \Carbon\Carbon::parse($t->due_date);
                        $daysLate = $due->diffInDays(\Carbon\Carbon::today('Asia/Kolkata'));
                    @endphp
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <form action="{{ route('projects.tasks.toggle', [$t->project_id, $t->id]) }}" method="POST" class="mt-1">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="w-4 h-4 rounded-[3px] border border-[#c84b31] hover:bg-[#fef2f2] cursor-pointer" title="Mark complete"></button>
                            </form>
                            <div class="min-w-0">
                                <a href="{{ route('projects.tasks.show', [$t->project_id, $t->id]) }}" class="text-[15px] font-semibold text-[#1d2d35] hover:text-[#1b6ac9]">{{ $t->title }}</a>
                                <div class="text-[12.5px] text-[#6d6a65]">
                                    <a href="{{ route('projects.show', $t->project_id) }}" class="hover:underline">{{ $t->project->name ?? 'Project' }}</a>
                                    @if($t->assignee) &middot; {{ $t->assignee->name }} @endif
                                </div>
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#fef2f2] border border-[#fca5a5] text-[#b91c1c] text-[12px] font-bold shrink-0">
                            Due {{ $due->format('M j, Y') }} ({{ $daysLate }}d late)
                        </span>
                    </div>
                @empty
                    <p class="py-12 text-center text-[15px] text-[#198744] font-semibold">🎉 Nothing is overdue right now!</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
