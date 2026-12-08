@extends('layouts.app')

@section('title', 'Unassigned Tasks - Reports')

@section('content')
<div class="max-w-[920px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('reports.index') }}" class="font-bold text-[#1d2d35] underline">All Reports</a>
            <span class="text-[#8c8881]">‹</span>
            <span>Unassigned Tasks</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">Unassigned Tasks</h1>
                    <p class="text-[14px] text-[#6d6a65] mt-0.5">{{ $tasks->count() }} open unassigned {{ Str::plural('task', $tasks->count()) }} across active projects.</p>
                </div>
                <form method="GET">
                    <select name="project_id" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px]">
                        <option value="">All projects</option>
                        @foreach($projects as $p)
                            <option value="{{ $p->id }}" @selected((string) request('project_id') === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            @if(session('success'))
                <div class="mt-4 px-4 py-2 rounded-[8px] bg-[#f0fdf4] border border-[#bbf7d0] text-[#166534] text-[13px] font-semibold">{{ session('success') }}</div>
            @endif

            <div class="mt-6 divide-y divide-[#ece9e2]">
                @forelse($tasks as $t)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('projects.tasks.show', [$t->project_id, $t->id]) }}" class="text-[15px] font-semibold text-[#1d2d35] hover:text-[#1b6ac9]">{{ $t->title }}</a>
                            <div class="text-[12.5px] text-[#6d6a65]">
                                <a href="{{ route('projects.show', $t->project_id) }}" class="hover:underline">{{ $t->project->name ?? 'Project' }}</a>
                                @if($t->list_name) &middot; {{ $t->list_name }} @endif
                            </div>
                        </div>
                        <form action="{{ route('reports.unassigned.assign', $t->id) }}" method="POST" class="flex items-center gap-1.5 shrink-0">
                            @csrf
                            <select name="assigned_to" required class="px-2 py-1 rounded-[5px] border border-[#d8d4cc] bg-white text-[12.5px] max-w-[170px]">
                                <option value="">Assign to...</option>
                                @foreach($people as $pp)
                                    <option value="{{ $pp->id }}">{{ $pp->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-2.5 py-1 rounded-[5px] bg-[#1b6ac9] hover:bg-[#1557a8] text-white text-[12px] font-semibold cursor-pointer">Assign</button>
                        </form>
                    </div>
                @empty
                    <p class="py-12 text-center text-[15px] text-[#6d6a65]">Every open task has an assignee!</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
