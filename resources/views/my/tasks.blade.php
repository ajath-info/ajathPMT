@extends('layouts.app')

@php
    $targetUser = $targetUser ?? $user;
    $isSelf = ($targetUser->id === $user->id) && !request()->has('user_id');
    $firstName = explode(' ', trim($targetUser->name))[0] ?? $targetUser->name;
@endphp

@section('title', $isSelf ? 'My Tasks' : ($targetUser->name . "’s tasks"))

@section('content')
@if(!$isSelf)
    <!-- Someone's Tasks Report View (All Reports ‹ Someone's tasks) -->
    <div x-data="{ createModal: false }" class="max-w-[920px] mx-auto pt-2 pb-16 px-4 sm:px-0">
        <div class="bg-white rounded-t-[10px] rounded-b-[4px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-96px)] overflow-hidden">
            <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center justify-between text-[13.5px]">
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('reports.index') }}" class="font-bold text-[#1d2d35] hover:underline">All Reports</a>
                    <span class="text-[#8c8881]">‹</span>
                    <span class="text-[#1d2d35]">Someone's tasks</span>
                </div>
            </div>

            @if($openTasks->isEmpty())
                <div class="px-6 pt-12 pb-24 flex justify-center">
                    <div class="w-full max-w-[456px] rounded-[8px] border border-dashed border-[#f0d98c] bg-[#fffdf7] px-7 py-6 flex items-start gap-4">
                        <span class="w-[22px] h-[22px] rounded-[5px] border-2 border-[#c7c3bc] text-[#c7c3bc] flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-[16px] font-bold text-[#6d6a65] leading-snug">
                                {{ $firstName }} doesn’t have any tasks right now
                            </h2>
                            <p class="text-[15px] text-[#6d6a65] leading-snug mt-1">
                                To-dos and cards assigned to {{ $firstName }} will show up here.
                            </p>
                        </div>
                    </div>
                </div>
            @else
                <div class="px-8 sm:px-14 py-9 max-w-[780px] mx-auto">
                    <h1 class="text-[30px] sm:text-[34px] font-black text-[#1d2d35] tracking-[-0.02em] leading-tight mb-8">
                        {{ $targetUser->name }}’s tasks
                    </h1>
                    <div class="space-y-8">
                        @foreach($openTasks->groupBy('project_id') as $projectId => $projectTasks)
                            @php $proj = $projectTasks->first()->project; @endphp
                            <div>
                                <div class="pb-2 mb-2 border-b border-[#e5e2dc] flex items-center justify-between">
                                    <a href="{{ route('projects.tasks', $projectId) }}" class="text-[16px] font-bold text-[#1d2d35] hover:text-[#1b6ac9] transition-colors">
                                        {{ $proj->name ?? 'Project' }}
                                    </a>
                                    <span class="text-[12.5px] text-[#8c8881]">{{ $projectTasks->count() }} {{ Str::plural('to-do', $projectTasks->count()) }}</span>
                                </div>
                                <div class="divide-y divide-[#f2efe9]">
                                    @foreach($projectTasks as $t)
                                        <div class="py-2.5 flex items-start gap-3 group">
                                            <form action="{{ route('projects.tasks.toggle', [$t->project_id, $t->id]) }}" method="POST" class="pt-0.5 flex-shrink-0">
                                                @csrf
                                                <input type="checkbox" onchange="this.form.submit()" class="w-[17px] h-[17px] rounded-[4px] border-[#b8b3aa] text-[#1b813e] focus:ring-0 cursor-pointer">
                                            </form>
                                            <div class="min-w-0 flex-1">
                                                <a href="{{ route('projects.tasks.show', [$t->project_id, $t->id]) }}" class="text-[15px] text-[#1d2d35] hover:text-[#1b6ac9] leading-snug">
                                                    {{ $t->title }}
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@else
    <!-- ===================================================================== -->
    <!-- EXACT BASECAMP "MY TASKS" SHEET (media_1793277718120 & a285e538)      -->
    <!-- ===================================================================== -->
    @php
        $dbOpenItems = $openTasks->map(function ($t) use ($user) {
            return [
                'id' => $t->id,
                'url' => route('projects.tasks.show', [$t->project_id, $t->id]),
                'project_id' => $t->project_id,
                'project_name' => $t->project->name ?? 'Project',
                'list_name' => $t->list_name ?: 'To-dos',
                'title' => $t->title,
                'comments' => (int) ($t->comments_count ?? 0),
                'due_date' => $t->due_date ? \Carbon\Carbon::parse($t->due_date)->format('M j, Y') : null,
                'is_card' => str_starts_with((string) ($t->list_name ?? ''), 'Card Table:'),
                'assignee_name' => $t->assignee->name ?? $user->name,
            ];
        })->values()->all();

        $dbCompletedItems = $completedTasks->map(function ($t) {
            return [
                'id' => $t->id,
                'project_id' => $t->project_id,
                'project_name' => $t->project->name ?? 'Project',
                'title' => $t->title,
                'comments' => (int) ($t->comments_count ?? 0),
                'has_notes' => !empty($t->description),
            ];
        })->values()->all();

        $cardTableItems = !empty($dbOpenItems) ? $dbOpenItems : [];
        $completedTaskItems = !empty($dbCompletedItems) ? $dbCompletedItems : [];
        $assignedByMeItems = ($assignedByMe ?? collect())->map(function ($t) {
            return [
                'id' => $t->id,
                'url' => route('projects.tasks.show', [$t->project_id, $t->id]),
                'project_id' => $t->project_id,
                'project_name' => $t->project->name ?? 'Project',
                'title' => $t->title,
                'assignee_name' => $t->assignee->name ?? 'Unassigned',
                'due_date' => $t->due_date ? \Carbon\Carbon::parse($t->due_date)->format('M j, Y') : null,
                'comments' => (int) ($t->comments_count ?? 0),
            ];
        })->values()->all();
        $userAvatar = ($user->avatar_url && !str_contains($user->avatar_url, 'dicebear')) ? $user->avatar_url : null;
        $uParts = preg_split('/\s+/', trim($user->name ?? 'U'));
        $userShort = count($uParts) > 1 ? ($uParts[0] . ' ' . strtoupper(substr(end($uParts), 0, 1)) . '.') : ($user->name ?? 'Me');
    @endphp

    <div class="w-full max-w-[920px] mx-auto pt-2 pb-16 px-4 sm:px-0 font-sans text-[#1d2d35]"
         x-data="{
             activeTab: 'mine',
             filterText: '',
             showCompleted: false,
             mondayEmail: {{ ($mondayEmailEnabled ?? true) ? 'true' : 'false' }},
             upNextIds: [],
             cardItems: {{ Js::from($cardTableItems) }},
             assignedItems: {{ Js::from($assignedByMeItems) }},
             toggleMondayEmail() {
                 this.mondayEmail = !this.mondayEmail;
                 fetch('{{ route('my.settings.update') }}', {
                     method: 'POST',
                     headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                     body: JSON.stringify({ email_monday_tasks: this.mondayEmail ? 1 : 0 })
                 });
             },
             toggleUpNext(id) {
                 const idx = this.upNextIds.indexOf(id);
                 if (idx === -1) {
                     this.upNextIds.push(id);
                 } else {
                     this.upNextIds.splice(idx, 1);
                 }
             }
         }">

        <!-- Basecamp Paper Sheet -->
        <div class="bg-white rounded-t-[10px] rounded-b-[4px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-96px)] px-6 sm:px-10 pt-4 pb-16 relative">

            <!-- Top-Right: Interactive Emailing tasks every Monday toggle + Close ✕ -->
            <div class="flex items-center justify-end gap-3 text-[13px] text-[#1d2d35]">
                <button type="button"
                        @click="toggleMondayEmail()"
                        class="inline-flex items-center gap-1.5 text-[#1d2d35] hover:opacity-80 cursor-pointer"
                        title="Toggle Monday morning email digest">
                    <span class="w-[15px] h-[15px] rounded-full text-white inline-flex items-center justify-center transition-colors"
                          :class="mondayEmail ? 'bg-[#2ea44f]' : 'bg-[#9ca3af]'">
                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </span>
                    <span x-text="mondayEmail ? 'Emailing tasks every Monday' : 'Monday task email paused (click to enable)'">Emailing tasks every Monday</span>
                </button>
                <a href="{{ route('home') }}" class="p-1 text-[#6d6a65] hover:text-[#1d2d35] transition-colors" title="Close">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </a>
            </div>

            <!-- Title: My Tasks -->
            <h1 class="text-[28px] sm:text-[31px] font-black text-[#1d2d35] tracking-[-0.025em] leading-tight mt-0.5">
                My Tasks
            </h1>

            <!-- Controls Row: [My tasks | Stuff I've assigned] + [Filter...] -->
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <div class="inline-flex items-center rounded-[7px] border border-[#d6d2c9] bg-[#f6f5f1] p-0.5 text-[13px]">
                    <button type="button"
                            @click="activeTab = 'mine'"
                            :class="activeTab === 'mine' ? 'bg-white text-[#1d2d35] font-bold shadow-2xs' : 'text-[#6d6a65] hover:text-[#1d2d35]'"
                            class="px-3 py-1 rounded-[5px] transition-colors cursor-pointer">
                        My tasks
                    </button>
                    <button type="button"
                            @click="activeTab = 'assigned'"
                            :class="activeTab === 'assigned' ? 'bg-white text-[#1d2d35] font-bold shadow-2xs' : 'text-[#6d6a65] hover:text-[#1d2d35]'"
                            class="px-3 py-1 rounded-[5px] transition-colors cursor-pointer">
                        Stuff I've assigned
                    </button>
                </div>

                <input type="text"
                       x-model="filterText"
                       placeholder="Filter..."
                       class="h-[31px] w-[140px] px-3 rounded-[6px] border border-[#d6d2c9] bg-white text-[13px] text-[#1d2d35] placeholder-[#8c8881] focus:outline-none focus:border-[#1b6ac9]">
            </div>

            <!-- =========================================================== -->
            <!-- UP NEXT SECTION (media_1793277718120_8aad2149.jpg)           -->
            <!-- =========================================================== -->
            <div class="mt-7">
                <div class="flex items-center gap-3">
                    <span class="px-2.5 py-1 rounded-[5px] bg-[#1d2d35] text-white text-[11px] font-extrabold uppercase tracking-wider select-none">
                        UP NEXT
                    </span>
                    <div class="flex-1 border-t border-[#ece9e2]"></div>
                </div>

                <template x-if="upNextIds.length === 0">
                    <p class="mt-3 text-[14.5px] text-[#1d2d35]">
                        Focus on your priorities. Click the arrow <span class="inline-block px-0.5 font-bold">↑</span> next to a task to move it to Up Next.
                    </p>
                </template>

                <div x-show="upNextIds.length > 0" class="mt-3 space-y-1">
                    <template x-for="item in cardItems.filter(i => upNextIds.includes(i.id))" :key="'up-' + item.id">
                        <div class="group relative flex items-center gap-2 py-1 px-2 -mx-2 rounded-[6px] hover:bg-[#fbfaf8]">
                            <button type="button"
                                    @click="toggleUpNext(item.id)"
                                    class="text-[#6d6a65] hover:text-[#1d2d35] text-[13px] font-bold cursor-pointer"
                                    title="Remove from Up Next">
                                ↓
                            </button>
                            <span class="w-4 h-3.5 rounded-[2px] border border-[#8c8881] bg-[#ece9e2] inline-flex items-start p-0.5 flex-shrink-0">
                                <span class="w-2 h-1 bg-[#6d6a65] rounded-[1px]"></span>
                            </span>
                            <a :href="item.url"
                               class="text-[15.5px] text-[#1d2d35] hover:text-[#1b6ac9] truncate"
                               x-text="item.title"></a>
                            <span class="w-[18px] h-[18px] rounded-full bg-[#3b82f6] text-white text-[11px] font-bold inline-flex items-center justify-center flex-shrink-0"
                                  x-text="item.comments"></span>
                            <span class="inline-flex items-center gap-1 text-[13.5px] text-[#6d6a65] flex-shrink-0">
                                <img src="/uploads/avatars/22369668.png" alt="Manjot S." class="w-[18px] h-[18px] rounded-full object-cover">
                                <span>Manjot S.</span>
                            </span>
                        </div>
                    </template>
                </div>
            </div>

            <!-- =========================================================== -->
            <!-- MY TASKS (Grouped dynamically by Project)                   -->
            <!-- =========================================================== -->
            <div x-show="activeTab === 'mine'" class="mt-7 space-y-6">
                @forelse($openTasks->groupBy('project_id') as $pid => $projTasks)
                    @php $projObj = $projTasks->first()->project; @endphp
                    <div>
                        <a href="{{ route('projects.show', $pid) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#f2efe9] hover:bg-[#e8e4dc] border border-[#e5e2dc] text-[13px] font-bold text-[#1d2d35] transition-colors">
                            <span>{{ $projObj->name ?? 'Project' }}</span>
                            <span class="text-[#6d6a65] font-normal">({{ $projTasks->count() }})</span>
                        </a>
                        @foreach($projTasks->groupBy(fn($t) => $t->list_name ?: 'To-dos') as $lName => $lTasks)
                            <h3 class="mt-3.5 mb-1.5 text-[13.5px] font-bold text-[#1d2d35]">{{ $lName }}</h3>
                            <div class="space-y-1">
                                @foreach($lTasks as $item)
                                    <div x-show="!upNextIds.includes({{ $item->id }}) && (!filterText || '{{ strtolower(addslashes($item->title . ' ' . $lName . ' ' . ($projObj->name ?? ''))) }}'.includes(filterText.toLowerCase()))"
                                         class="group relative flex items-center gap-2 py-1 px-2 -mx-2 rounded-[6px] hover:bg-[#fbfaf8]">
                                        <button type="button"
                                                @click="toggleUpNext({{ $item->id }})"
                                                class="opacity-0 group-hover:opacity-100 transition-opacity -ml-5 mr-0.5 text-[#6d6a65] hover:text-[#1d2d35] text-[13px] font-bold cursor-pointer select-none"
                                                title="Move to Up Next">↑</button>
                                        <form action="{{ route('projects.tasks.toggle', [$item->project_id, $item->id]) }}" method="POST" class="inline-flex">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="w-[15px] h-[15px] rounded-[3px] border border-[#8c969e] hover:border-[#2ea44f] cursor-pointer flex-shrink-0" title="Complete"></button>
                                        </form>
                                        <a href="{{ route('projects.tasks.show', [$item->project_id, $item->id]) }}"
                                           class="text-[15.5px] text-[#1d2d35] hover:text-[#1b6ac9] leading-snug">
                                            {{ $item->title }}
                                        </a>
                                        @if(($item->comments_count ?? 0) > 0)
                                            <span class="w-[18px] h-[18px] rounded-full bg-[#3b82f6] text-white text-[11px] font-bold inline-flex items-center justify-center flex-shrink-0">{{ $item->comments_count }}</span>
                                        @endif
                                        @if($item->due_date)
                                            <span class="text-[12px] text-[#6d6a65] bg-[#f2f0ec] px-1.5 py-0.5 rounded">{{ \Carbon\Carbon::parse($item->due_date)->format('M j, Y') }}</span>
                                        @endif
                                        <span class="inline-flex items-center gap-1 text-[13px] text-[#6d6a65] flex-shrink-0">
                                            @if($userAvatar)
                                                <img src="{{ $userAvatar }}" alt="{{ $userShort }}" class="w-[18px] h-[18px] rounded-full object-cover">
                                            @endif
                                            <span>{{ $userShort }}</span>
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @empty
                    <div class="py-10 text-center text-[14.5px] text-[#6d6a65]">
                        You have no open tasks assigned right now.
                    </div>
                @endforelse

                <!-- Show my completed tasks -->
                <div class="mt-5" x-show="!showCompleted">
                    <button type="button"
                            @click="showCompleted = true"
                            class="text-[14.5px] text-[#1b6ac9] underline hover:opacity-80 cursor-pointer">
                        Show my completed tasks ({{ count($completedTaskItems) }})...
                    </button>
                </div>

                <div class="mt-6" x-show="showCompleted" x-cloak>
                    <h2 class="text-[20px] font-black text-[#1d2d35] tracking-[-0.02em] mb-2">
                        Completed ({{ count($completedTaskItems) }})
                    </h2>
                    <div class="space-y-1">
                        @forelse($completedTaskItems as $cItem)
                        @php $cTitleHay = strtolower(preg_replace('/\s+/', ' ', (string) $cItem['title'])); @endphp
                        <div x-show="!filterText || {{ \Illuminate\Support\Js::from($cTitleHay, JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(filterText.toLowerCase())"
                             class="group relative flex items-start gap-2.5 py-1.5 px-2.5 -mx-2.5 rounded-[6px] border border-transparent hover:border-[#3b82f6] hover:bg-[#fbfaf8] transition-colors">
                            <span class="opacity-0 group-hover:opacity-100 transition-opacity -ml-5 mt-0.5 text-[#6d6a65] text-[13px] font-bold select-none">↑</span>
                            <a href="{{ route('projects.tasks.show', [$cItem['project_id'], $cItem['id']]) }}" class="text-[14.5px] text-[#1d2d35] hover:text-[#1b6ac9] line-through decoration-[#8c8881]">
                                {{ $cItem['title'] }}
                            </a>
                            <span class="text-[12px] text-[#8c8881]">· {{ $cItem['project_name'] }}</span>
                        </div>
                        @empty
                            <p class="text-[13.5px] text-[#6d6a65]">No completed tasks yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- STUFF I'VE ASSIGNED TAB -->
            <div x-show="activeTab === 'assigned'" x-cloak class="mt-7 space-y-2">
                <template x-if="assignedItems.length === 0">
                    <p class="py-8 text-center text-[14.5px] text-[#6d6a65]">You haven&rsquo;t assigned open tasks to anyone else yet.</p>
                </template>
                <template x-for="ai in assignedItems.filter(i => !filterText || (i.title + ' ' + i.assignee_name + ' ' + i.project_name).toLowerCase().includes(filterText.toLowerCase()))" :key="'asg-' + ai.id">
                    <div class="flex flex-wrap items-center justify-between gap-2 py-2 border-b border-[#f0ede8]">
                        <div class="min-w-0">
                            <a :href="ai.url" class="text-[15px] font-medium text-[#1d2d35] hover:text-[#1b6ac9]" x-text="ai.title"></a>
                            <span class="text-[12px] text-[#6d6a65] ml-1.5" x-text="'· ' + ai.project_name"></span>
                        </div>
                        <div class="flex items-center gap-2 text-[12.5px] text-[#6d6a65]">
                            <span class="px-2 py-0.5 rounded bg-[#f2f0ec] font-medium" x-text="ai.assignee_name"></span>
                            <span x-show="ai.due_date" x-text="ai.due_date"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
@endif
@endsection
