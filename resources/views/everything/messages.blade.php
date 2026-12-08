@extends('layouts.app')

@section('title', 'All Messages - Everything')

@section('content')
<div class="max-w-[960px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('everything.index') }}" class="font-bold text-[#1d2d35] underline">Everything</a>
            <span class="text-[#8c8881]">‹</span>
            <span>All Messages</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">All Messages</h1>
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    <select name="project_id" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px] max-w-[200px]">
                        <option value="">All projects</option>
                        @foreach($projects as $p)
                            <option value="{{ $p->id }}" @selected((string) request('project_id') === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search messages..." class="px-3 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px] w-44">
                    <label class="inline-flex items-center gap-1 text-[12.5px] text-[#6d6a65]">
                        <input type="checkbox" name="archived" value="1" onchange="this.form.submit()" @checked($includeArchived)>
                        <span>Archived</span>
                    </label>
                    <button type="submit" class="px-3 py-1.5 rounded-[6px] bg-[#1b6ac9] text-white text-[12.5px] font-semibold cursor-pointer">Filter</button>
                </form>
            </div>

            <div class="mt-6 divide-y divide-[#ece9e2]">
                @forelse($messages as $m)
                    <a href="{{ route('projects.discussions.show', [$m->project_id, $m->id]) }}" class="py-3.5 block hover:bg-[#fbfaf8] px-2 -mx-2 rounded">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-[15.5px] font-bold text-[#1d2d35] hover:text-[#1b6ac9]">{{ $m->title }}</div>
                                <div class="text-[12.5px] text-[#6d6a65] mt-0.5">
                                    <strong>{{ $m->project->name ?? 'Project' }}</strong> &middot;
                                    {{ $m->author->name ?? 'Team Member' }} &middot;
                                    {{ $m->created_at?->timezone('Asia/Kolkata')->format('M j, Y · g:ia') }}
                                    @if($m->category) &middot; <span class="px-1.5 py-0.5 rounded bg-[#f2f0ec]">{{ $m->category }}</span> @endif
                                </div>
                                <p class="text-[13.5px] text-[#283c46] line-clamp-2 mt-1">{{ \Illuminate\Support\Str::limit(strip_tags((string) $m->content), 200) }}</p>
                            </div>
                            @if(($m->comments_count ?? 0) > 0)
                                <span class="px-2 py-0.5 rounded-full bg-[#388bfd] text-white text-[11px] font-bold shrink-0">{{ $m->comments_count }}</span>
                            @endif
                        </div>
                    </a>
                @empty
                    <p class="py-10 text-center text-[#6d6a65]">No messages match your filter.</p>
                @endforelse
            </div>

            <div class="mt-6">{{ $messages->links() }}</div>
        </div>
    </div>
</div>
@endsection
