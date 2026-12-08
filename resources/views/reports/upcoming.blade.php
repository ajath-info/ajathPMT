@extends('layouts.app')

@section('title', 'Upcoming Dates - Reports')

@section('content')
<div class="max-w-[920px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('reports.index') }}" class="font-bold text-[#1d2d35] underline">All Reports</a>
            <span class="text-[#8c8881]">‹</span>
            <span>Upcoming Dates</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">Upcoming Dates</h1>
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

            <div class="mt-7 space-y-7">
                @php $anyUpcoming = false; @endphp
                @foreach($buckets as $label => $items)
                    @if($items->isNotEmpty())
                        @php $anyUpcoming = true; @endphp
                        <div>
                            <div class="flex items-center gap-3 mb-2">
                                <span class="px-2.5 py-0.5 rounded bg-[#283c46] text-white text-[11.5px] font-extrabold uppercase tracking-wider">{{ $label }}</span>
                                <span class="text-[12.5px] text-[#6d6a65]">{{ $items->count() }} {{ Str::plural('item', $items->count()) }}</span>
                                <div class="h-px bg-[#ece9e2] flex-1"></div>
                            </div>
                            <div class="divide-y divide-[#f0ede8]">
                                @foreach($items as $t)
                                    <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <a href="{{ route('projects.tasks.show', [$t->project_id, $t->id]) }}" class="text-[15px] font-semibold text-[#1d2d35] hover:text-[#1b6ac9]">{{ $t->title }}</a>
                                            <div class="text-[12.5px] text-[#6d6a65]">
                                                <a href="{{ route('projects.show', $t->project_id) }}" class="hover:underline">{{ $t->project->name ?? 'Project' }}</a>
                                                @if($t->assignee) &middot; {{ $t->assignee->name }} @endif
                                            </div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded bg-[#f2f0ec] text-[12px] font-semibold text-[#1d2d35]">{{ \Carbon\Carbon::parse($t->due_date)->format('D, M j, Y') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach

                @if(!$anyUpcoming)
                    <p class="py-10 text-center text-[14.5px] text-[#6d6a65]">No upcoming dated to-dos match your filters.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
