@extends('layouts.app')

@section('title', 'All Tasks & Cards - Everything')

@section('content')
<div class="max-w-[960px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('everything.index') }}" class="font-bold text-[#1d2d35] underline">Everything</a>
            <span class="text-[#8c8881]">‹</span>
            <span>All Tasks &amp; Cards</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">All Tasks &amp; Cards</h1>
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    <select name="kind" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px]">
                        <option value="all" @selected($kind === 'all')>To-dos &amp; Cards</option>
                        <option value="todos" @selected($kind === 'todos')>To-dos only</option>
                        <option value="cards" @selected($kind === 'cards')>Card Table only</option>
                    </select>
                    <select name="status" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px]">
                        <option value="open" @selected($status === 'open')>Open</option>
                        <option value="done" @selected($status === 'done')>Completed</option>
                        <option value="all" @selected($status === 'all')>All statuses</option>
                    </select>
                    <select name="project_id" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px] max-w-[180px]">
                        <option value="">All projects</option>
                        @foreach($projects as $p)
                            <option value="{{ $p->id }}" @selected((string) request('project_id') === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Filter..." class="px-3 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px] w-36">
                </form>
            </div>

            <div class="mt-6 divide-y divide-[#ece9e2]">
                @forelse($tasks as $t)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('projects.tasks.show', [$t->project_id, $t->id]) }}" class="text-[14.5px] font-semibold text-[#1d2d35] hover:text-[#1b6ac9] {{ $t->status === 'DONE' ? 'line-through opacity-70' : '' }}">{{ $t->title }}</a>
                            <div class="text-[12.5px] text-[#6d6a65]">
                                <strong>{{ $t->project->name ?? 'Project' }}</strong> &middot; {{ $t->list_name ?: 'To-dos' }}
                                @if($t->assignee) &middot; {{ $t->assignee->name }} @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2 text-[12px] shrink-0">
                            @if($t->due_date)<span class="px-2 py-0.5 rounded bg-[#f2f0ec] text-[#1d2d35]">{{ \Carbon\Carbon::parse($t->due_date)->format('M j, Y') }}</span>@endif
                            <span class="px-2 py-0.5 rounded {{ $t->status === 'DONE' ? 'bg-[#dcfce7] text-[#166534]' : 'bg-[#eff6ff] text-[#1d4ed8]' }} font-bold">{{ $t->status }}</span>
                        </div>
                    </div>
                @empty
                    <p class="py-10 text-center text-[#6d6a65]">No tasks match your filter.</p>
                @endforelse
            </div>

            <div class="mt-6">{{ $tasks->links() }}</div>
        </div>
    </div>
</div>
@endsection
