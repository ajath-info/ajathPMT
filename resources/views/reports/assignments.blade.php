@extends('layouts.app')

@section('title', "Someone's Tasks - Reports")

@section('content')
<div class="max-w-[920px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('reports.index') }}" class="font-bold text-[#1d2d35] underline">All Reports</a>
            <span class="text-[#8c8881]">‹</span>
            <span>Someone&rsquo;s Tasks</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">
                {{ $selectedPerson ? ($selectedPerson->name . '’s tasks') : 'Someone’s Tasks' }}
            </h1>

            <form method="GET" class="mt-4 flex flex-wrap items-center gap-2">
                <select name="person_id" onchange="this.form.submit()" class="px-3 py-2 rounded-[6px] border border-[#1b6ac9] bg-white text-[14px] min-w-[260px]">
                    <option value="">Choose a person...</option>
                    @foreach($people as $pp)
                        <option value="{{ $pp->id }}" @selected($selectedPerson && $selectedPerson->id === $pp->id)>{{ $pp->name }}{{ !empty($isClient) ? '' : ($pp->email ? ' (' . $pp->email . ')' : '') }}</option>
                    @endforeach
                </select>
                @if($selectedPerson)
                    <a href="{{ route('my.tasks', ['user_id' => $selectedPerson->id]) }}" class="text-[13px] text-[#1b6ac9] underline">Open full task view →</a>
                @endif
            </form>

            @if($selectedPerson)
                <div class="mt-7 space-y-6">
                    @forelse($tasks->groupBy('project_id') as $pid => $pTasks)
                        <div>
                            <a href="{{ route('projects.tasks', $pid) }}" class="text-[16px] font-extrabold text-[#1d2d35] hover:text-[#1b6ac9]">
                                {{ $pTasks->first()->project->name ?? 'Project' }} ({{ $pTasks->count() }})
                            </a>
                            <div class="mt-2 divide-y divide-[#f0ede8]">
                                @foreach($pTasks as $t)
                                    <div class="py-2 flex items-center justify-between gap-3">
                                        <a href="{{ route('projects.tasks.show', [$t->project_id, $t->id]) }}" class="text-[14.5px] text-[#1d2d35] hover:text-[#1b6ac9]">{{ $t->title }}</a>
                                        @if($t->due_date)
                                            <span class="text-[12px] text-[#6d6a65] shrink-0">{{ \Carbon\Carbon::parse($t->due_date)->format('M j, Y') }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="py-10 text-center text-[14.5px] text-[#6d6a65]">{{ $selectedPerson->name }} has no open tasks assigned.</p>
                    @endforelse
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
