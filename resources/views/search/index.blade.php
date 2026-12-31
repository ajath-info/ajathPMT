@extends('layouts.app')

@section('title', ($q ? "Search: {$q} - " : 'Search - ') . 'Ajath Workspace')

@section('content')
@php
    $totalFound = collect($results)->sum(fn($c) => $c->count());
@endphp
<div class="max-w-[920px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] px-7 sm:px-12 pt-8 pb-16">
        <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">Search</h1>
        <form action="{{ route('search.index') }}" method="GET" class="mt-4 flex flex-wrap items-center gap-2.5">
            <input type="text" name="q" value="{{ $q }}" autofocus placeholder="Search projects, people, messages, to-dos, files, chats, comments..."
                   class="flex-1 min-w-[240px] h-[40px] px-4 rounded-[8px] border-2 border-[#1b6ac9] bg-white text-[15px] text-[#1d2d35] focus:outline-none">
            <label class="inline-flex items-center gap-1.5 text-[13px] text-[#6d6a65]">
                <input type="checkbox" name="archived" value="1" @checked($includeArchived) class="rounded">
                <span>Include archived</span>
            </label>
            <button type="submit" class="px-5 h-[40px] rounded-[8px] bg-[#1b6ac9] hover:bg-[#1557a8] text-white font-bold text-[14px] cursor-pointer">Search</button>
        </form>

        @if($q === '')
            <div class="mt-8 p-6 rounded-[10px] border border-[#ece9e2] bg-[#fbfaf8] text-[14px] text-[#6d6a65]">
                Type any keyword above (or press <kbd class="px-1.5 py-0.5 rounded border border-[#d8d4cc] bg-white text-[11px] font-bold">Ctrl+J</kbd> anywhere) to search across projects, people, messages, to-dos, Card Tables, docs &amp; files, Campfire chats, and comments.
            </div>
        @else
            <p class="mt-5 text-[13.5px] text-[#6d6a65]">
                Found <strong>{{ $totalFound }}</strong> {{ Str::plural('result', $totalFound) }} for &ldquo;<strong>{{ $q }}</strong>&rdquo;.
            </p>

            <div class="mt-6 space-y-8">
                @if($results['projects']->isNotEmpty())
                    <div>
                        <h2 class="text-[15px] font-extrabold uppercase tracking-wider text-[#6d6a65] pb-1.5 border-b border-[#ece9e2]">Projects ({{ $results['projects']->count() }})</h2>
                        <div class="divide-y divide-[#f0ede8]">
                            @foreach($results['projects'] as $p)
                                <a href="{{ route('projects.show', $p->id) }}" class="py-2.5 flex items-center justify-between gap-3 hover:bg-[#fbfaf8] px-2 -mx-2 rounded">
                                    <div>
                                        <span class="text-[15px] font-bold text-[#1b6ac9]">{{ $p->name }}</span>
                                        @if($p->description)<p class="text-[13px] text-[#6d6a65] line-clamp-1">{{ $p->description }}</p>@endif
                                    </div>
                                    <span class="text-[11.5px] px-2 py-0.5 rounded bg-[#f2f0ec] text-[#6d6a65]">{{ $p->status }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($results['people']->isNotEmpty())
                    <div>
                        <h2 class="text-[15px] font-extrabold uppercase tracking-wider text-[#6d6a65] pb-1.5 border-b border-[#ece9e2]">People ({{ $results['people']->count() }})</h2>
                        <div class="divide-y divide-[#f0ede8]">
                            @foreach($results['people'] as $person)
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <div>
                                        <div class="text-[15px] font-bold text-[#1d2d35]">{{ $person->name }}</div>
                                        <div class="text-[12.5px] text-[#6d6a65]">{{ !empty($isFullAccess) ? ($person->email . ($person->job_title ? ' · ' . $person->job_title : '')) : ($person->job_title ?: '') }}</div>
                                    </div>
                                    <div class="flex items-center gap-2 text-[12.5px]">
                                        <a href="{{ route('my.pings.show', $person->id) }}" class="text-[#1b6ac9] hover:underline">Ping</a>
                                        <a href="{{ route('my.activity', ['user_id' => $person->id]) }}" class="text-[#6d6a65] hover:underline">Activity</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($results['messages']->isNotEmpty())
                    <div>
                        <h2 class="text-[15px] font-extrabold uppercase tracking-wider text-[#6d6a65] pb-1.5 border-b border-[#ece9e2]">Messages ({{ $results['messages']->count() }})</h2>
                        <div class="divide-y divide-[#f0ede8]">
                            @foreach($results['messages'] as $m)
                                <a href="{{ route('projects.discussions.show', [$m->project_id, $m->id]) }}" class="py-2.5 block hover:bg-[#fbfaf8] px-2 -mx-2 rounded">
                                    <div class="text-[15px] font-bold text-[#1b6ac9]">{{ $m->title }}</div>
                                    <div class="text-[12.5px] text-[#6d6a65]">{{ $m->project->name ?? 'Project' }} &middot; {{ $m->author->name ?? 'Team' }} &middot; {{ $m->created_at?->timezone('Asia/Kolkata')->format('M j, Y') }}</div>
                                    <p class="text-[13.5px] text-[#1d2d35] line-clamp-2 mt-0.5">{{ \App\Support\RichText::plainSnippet((string) $m->content, 180) }}</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($results['tasks']->isNotEmpty())
                    <div>
                        <h2 class="text-[15px] font-extrabold uppercase tracking-wider text-[#6d6a65] pb-1.5 border-b border-[#ece9e2]">To-dos &amp; Cards ({{ $results['tasks']->count() }})</h2>
                        <div class="divide-y divide-[#f0ede8]">
                            @foreach($results['tasks'] as $t)
                                <a href="{{ route('projects.tasks.show', [$t->project_id, $t->id]) }}" class="py-2.5 flex items-center justify-between gap-3 hover:bg-[#fbfaf8] px-2 -mx-2 rounded">
                                    <div class="min-w-0">
                                        <div class="text-[15px] font-bold text-[#1b6ac9] truncate {{ $t->status === 'DONE' ? 'line-through opacity-70' : '' }}">{{ $t->title }}</div>
                                        <div class="text-[12.5px] text-[#6d6a65]">{{ $t->project->name ?? 'Project' }} &middot; {{ $t->list_name ?: 'To-dos' }}{{ $t->assignee ? ' · ' . $t->assignee->name : '' }}</div>
                                    </div>
                                    <span class="text-[11.5px] px-2 py-0.5 rounded bg-[#f2f0ec] text-[#6d6a65] shrink-0">{{ $t->status }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($results['files']->isNotEmpty())
                    <div>
                        <h2 class="text-[15px] font-extrabold uppercase tracking-wider text-[#6d6a65] pb-1.5 border-b border-[#ece9e2]">Docs &amp; Files ({{ $results['files']->count() }})</h2>
                        <div class="divide-y divide-[#f0ede8]">
                            @foreach($results['files'] as $f)
                                <a href="{{ route('projects.docs', ['id' => $f->project_id, 'doc_id' => $f->id]) }}" class="py-2.5 block hover:bg-[#fbfaf8] px-2 -mx-2 rounded">
                                    <div class="text-[15px] font-bold text-[#1b6ac9]">{{ $f->title }}</div>
                                    <div class="text-[12.5px] text-[#6d6a65]">{{ $f->project->name ?? 'Project' }} &middot; {{ $f->author->name ?? 'Team' }} &middot; {{ $f->created_at?->timezone('Asia/Kolkata')->format('M j, Y') }}</div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($results['chats']->isNotEmpty())
                    <div>
                        <h2 class="text-[15px] font-extrabold uppercase tracking-wider text-[#6d6a65] pb-1.5 border-b border-[#ece9e2]">Campfire Chats ({{ $results['chats']->count() }})</h2>
                        <div class="divide-y divide-[#f0ede8]">
                            @foreach($results['chats'] as $c)
                                <a href="{{ route('projects.chat', $c->project_id) }}" class="py-2.5 block hover:bg-[#fbfaf8] px-2 -mx-2 rounded">
                                    <div class="text-[13.5px] text-[#1d2d35]"><strong>{{ $c->sender->name ?? 'Team' }}</strong>: {{ \Illuminate\Support\Str::limit($c->content, 160) }}</div>
                                    <div class="text-[12px] text-[#6d6a65]">{{ $c->project->name ?? 'Project' }} &middot; {{ $c->created_at?->timezone('Asia/Kolkata')->format('M j, Y · g:ia') }}</div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($results['comments']->isNotEmpty())
                    <div>
                        <h2 class="text-[15px] font-extrabold uppercase tracking-wider text-[#6d6a65] pb-1.5 border-b border-[#ece9e2]">Comments ({{ $results['comments']->count() }})</h2>
                        <div class="divide-y divide-[#f0ede8]">
                            @foreach($results['comments'] as $cm)
                                <a href="{{ $cm->discussion ? route('projects.discussions.show', [$cm->discussion->project_id, $cm->discussion->id]) : '#' }}" class="py-2.5 block hover:bg-[#fbfaf8] px-2 -mx-2 rounded">
                                    <div class="text-[13.5px] text-[#1d2d35]"><strong>{{ $cm->author->name ?? 'Team' }}</strong> on <span class="text-[#1b6ac9] font-semibold">{{ $cm->discussion->title ?? 'Message' }}</span></div>
                                    <p class="text-[13px] text-[#6d6a65] line-clamp-2">{{ \App\Support\RichText::plainSnippet((string) $cm->content, 160) }}</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
