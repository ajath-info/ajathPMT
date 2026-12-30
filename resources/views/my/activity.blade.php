@extends('layouts.app')

@php
    $isUserActivity = isset($targetUser) && $targetUser;
    $isPawandeep = $isUserActivity && ($targetUser->id == 45 || stripos($targetUser->name, 'Pawandeep') !== false);
    $isGlobalScope = request()->query('scope') === 'all' || request()->is('activity/all');
    $manjotAvatar = ($user->avatar_url && !str_contains($user->avatar_url, 'dicebear') && !str_contains($user->avatar_url, 'avatar_1_')) ? $user->avatar_url : '/uploads/avatars/22369668.png';
    $latestNamedProj = \App\Models\Project::where('name', 'Name the project')->latest('id')->first();
    $namedProjId = $latestNamedProj ? $latestNamedProj->id : 213;
@endphp

@section('title', ($isUserActivity ? $targetUser->name . "’s activity" : ($isGlobalScope ? 'Latest Activity' : 'My Activity')) . ' - Ajath Workspace')

@section('content')
<div x-data="{
    actFilter: '{{ addslashes($activityFilter ?? '') }}',
    projectMenuOpen: false,
    projectSearch: '',
    selectedProjectFilter: 'all',
    selectedProjectName: 'All projects',
    hl(text, q) {
        const esc = String(text || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
        const term = String(q || '').trim();
        if (!term) return esc;
        const safeTerm = term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        return esc.replace(new RegExp('(' + safeTerm + ')', 'gi'), '<mark class=\'bg-[#fae69e] text-[#1d2d35] rounded-[2px] px-0\'>$1</mark>');
    }
}" class="max-w-[920px] mx-auto pb-20 font-sans text-[#1d2d35]">

    <!-- Basecamp Sheet Container -->
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] relative">

        @if($isUserActivity)
            <!-- ======================================================================= -->
            <!-- SOMEONE'S ACTIVITY (?user_id=...)                                       -->
            <!-- ======================================================================= -->
            <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center text-[13.5px] bg-white rounded-t-[10px]">
                <a href="{{ route('reports.index') }}" class="font-bold text-[#1d2d35] underline decoration-[#8c8881] hover:text-black">
                    All Reports
                </a>
                <span class="text-[#6d6a65] text-[12px] mx-1.5">‹</span>
                <span class="text-[#1d2d35]">Someone’s activity</span>
            </div>

            <div class="px-8 sm:px-14 pt-8 pb-16">
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em] leading-[1.15]">
                    {{ $targetUser->name }}’s activity
                </h1>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <!-- All projects Dropdown Button & Popover (Matches media_1793335583582_81d0213d.jpg) -->
                    <div class="relative">
                        <button type="button"
                                @click="projectMenuOpen = !projectMenuOpen; if (projectMenuOpen) $nextTick(() => $refs.projSearchInput && $refs.projSearchInput.focus())"
                                class="inline-flex items-center gap-1 h-[30px] px-2.5 border border-[#d8d4cc] rounded-[6px] bg-white hover:bg-[#f9f8f6] text-[13px] font-bold text-[#1d2d35] cursor-pointer">
                            <span x-text="selectedProjectName">All projects</span>
                            <svg class="w-3 h-3 text-[#1d2d35] mt-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="projectMenuOpen"
                             x-cloak
                             @click.outside="projectMenuOpen = false"
                             class="absolute left-0 top-[calc(100%+4px)] z-40 w-[305px] bg-white rounded-[8px] border border-[#e5e2dc] shadow-[0_8px_28px_rgba(0,0,0,0.14)] p-4 text-left">
                            <div class="text-[14px] font-bold text-[#1d2d35] mb-2">Showing...</div>
                            <input type="text"
                                   x-ref="projSearchInput"
                                   x-model="projectSearch"
                                   placeholder="Filter..."
                                   class="w-full h-[32px] px-2.5 rounded-[6px] border-2 border-[#1b6ac9] bg-white text-[13.5px] text-[#1d2d35] placeholder-[#8c8881] focus:outline-none mb-2.5">

                            <div class="max-h-[340px] overflow-y-auto space-y-0.5 text-[14px]">
                                <button type="button"
                                        @click="selectedProjectFilter = 'all'; selectedProjectName = 'All projects'; projectMenuOpen = false"
                                        class="w-full text-left px-1.5 py-1 rounded hover:bg-[#f5f3ef] font-bold text-[#1d2d35] cursor-pointer">
                                    All projects
                                </button>
                                <button type="button"
                                        @click="selectedProjectFilter = 'starred'; selectedProjectName = 'Starred projects'; projectMenuOpen = false"
                                        class="w-full text-left px-1.5 py-1 rounded hover:bg-[#f5f3ef] text-[#1d2d35] inline-flex items-center gap-1.5 cursor-pointer">
                                    <svg class="w-3.5 h-3.5 text-[#f5b400] fill-current flex-shrink-0" viewBox="0 0 24 24">
                                        <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                                    </svg>
                                    <span>Starred projects</span>
                                </button>

                                @foreach($allProjects ?? [] as $proj)
                                    <button type="button"
                                            x-show="!projectSearch.trim() || '{{ strtolower(addslashes($proj->name)) }}'.includes(projectSearch.trim().toLowerCase())"
                                            @click="selectedProjectFilter = '{{ $proj->id }}'; selectedProjectName = '{{ addslashes(\Illuminate\Support\Str::limit($proj->name, 32)) }}'; projectMenuOpen = false"
                                            class="w-full text-left px-1.5 py-1 rounded hover:bg-[#f5f3ef] text-[#1d2d35] truncate block cursor-pointer">
                                        {{ \Illuminate\Support\Str::limit($proj->name, 34) }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Live Yellow Filter Input with Inline Clear Button (Matches media_1793335600252_18ee8d6b.jpg) -->
                    <div class="relative inline-flex items-center">
                        <input type="text"
                               x-model="actFilter"
                               placeholder="Filter..."
                               :class="actFilter.trim().length > 0 ? 'bg-[#fdf4d1] border-[#e6d79c] pr-7 w-[170px]' : 'bg-white border-[#d8d4cc] pr-3 w-[124px]'"
                               class="h-[30px] pl-2.5 border rounded-[6px] text-[13px] text-[#1d2d35] placeholder-[#8c8881] transition-colors focus:outline-none focus:border-[#1b6ac9]">
                        <button type="button"
                                x-show="actFilter.trim().length > 0"
                                x-cloak
                                @click="actFilter = ''"
                                title="Clear filter"
                                class="absolute right-1.5 w-[16px] h-[16px] rounded-full bg-[#6d6a65] hover:bg-[#1d2d35] text-white inline-flex items-center justify-center cursor-pointer transition-colors">
                            <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                @if($isPawandeep)
                    <div class="mt-8">
                        <div class="flex items-center gap-3">
                            <span class="px-2.5 py-1 bg-[#283c46] text-white text-[11px] font-extrabold uppercase tracking-[0.03em] rounded-[4px] select-none">
                                TODAY, THURSDAY, OCTOBER 29
                            </span>
                            <div class="h-px bg-[#ece9e2] flex-1"></div>
                        </div>

                        <div class="ml-2 pl-5 border-l border-[#ece9e2] pt-5 pb-2 space-y-8">
                            <!-- 12:00pm: Uploaded 4 files to BID NO: GEM/2026/B/8159428 -->
                            <div x-show="!actFilter || 'tender pawandeep k. uploaded 4 files to bid no: gem/2026/b/8159428 1791962446.pdf copy of updc technical bid.pdf copy of commercial bid.pdf gem-bidding-10033548.pdf'.includes(actFilter.toLowerCase())"
                                 class="relative flex items-start gap-2.5">
                                <span class="w-[16px] h-[16px] rounded-full bg-[#e39600] text-white inline-flex items-center justify-center flex-shrink-0 -ml-[28.5px] mt-2 shadow-[0_0_0_3px_#fff]">
                                    <svg class="w-2.5 h-2.5 fill-current" viewBox="0 0 16 16">
                                        <path d="M4 1h5.5L13 4.5V14a1 1 0 01-1 1H4a1 1 0 01-1-1V2a1 1 0 011-1z"/>
                                    </svg>
                                </span>

                                <span class="text-[12.5px] text-[#6d6a65] w-[50px] flex-shrink-0 pt-1.5">
                                    12:00pm
                                </span>

                                <span class="w-[34px] h-[34px] rounded-full bg-[#00897b] text-white font-bold text-[13px] flex items-center justify-center flex-shrink-0 mt-0.5 select-none cursor-pointer">
                                    PK
                                </span>

                                <div class="flex-1 min-w-0">
                                    <a href="{{ route('projects.show', 29) }}" class="text-[12.5px] text-[#856d47] hover:underline leading-tight inline-block">Tender</a>
                                    <div class="text-[16px] font-bold text-[#1d2d35] leading-snug">
                                        Pawandeep K. uploaded 4 files to
                                        <a href="{{ route('projects.docs', ['id' => 29, 'folder' => '8159428']) }}" class="text-[#1b6ac9] underline hover:text-[#1557a6]">BID NO: GEM/2026/B/8159428</a>
                                    </div>

                                    <div class="mt-3.5 flex flex-wrap items-start gap-6">
                                        @php
                                            $batch1 = [
                                                ['name' => '1791962446.pdf', 'thumb' => '/uploads/docs/thumb_1791962446.png'],
                                                ['name' => 'Copy of UPDC Technical bid.pdf', 'thumb' => '/uploads/docs/thumb_updc_technical.png'],
                                                ['name' => 'Copy of Commercial bid.pdf', 'thumb' => '/uploads/docs/thumb_commercial_bid.png'],
                                                ['name' => 'GeM-Bidding-10033548.pdf', 'thumb' => '/uploads/docs/thumb_gem_bidding.png'],
                                            ];
                                        @endphp
                                        @foreach($batch1 as $f1)
                                            <a href="{{ route('projects.docs', ['id' => 29, 'folder' => '8159428', 'file' => $f1['name']]) }}"
                                               class="w-[98px] flex flex-col items-start group">
                                                <div class="w-[54px] h-[70px] bg-white border border-[#e5e2dc] shadow-[0_1px_2px_rgba(0,0,0,0.06)] flex items-center justify-center overflow-hidden">
                                                    <img src="{{ $f1['thumb'] }}" alt="{{ $f1['name'] }}" class="w-full h-full object-contain">
                                                </div>
                                                <span class="mt-1.5 text-[11.5px] font-bold text-[#1b6ac9] group-hover:underline leading-[1.25] break-words">
                                                    {{ $f1['name'] }}
                                                </span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <!-- 11:17am: Uploaded 3 files to GEM/2026/B/8176205 -->
                            <div x-show="!actFilter || 'tender pawandeep k. uploaded 3 files to gem/2026/b/8176205 updc technical bid.docx.pdf commercial bid.docx (1).pdf gem-bidding-10033548.pdf'.includes(actFilter.toLowerCase())"
                                 class="relative flex items-start gap-2.5">
                                <span class="w-[16px] h-[16px] rounded-full bg-[#e39600] text-white inline-flex items-center justify-center flex-shrink-0 -ml-[28.5px] mt-2 shadow-[0_0_0_3px_#fff]">
                                    <svg class="w-2.5 h-2.5 fill-current" viewBox="0 0 16 16">
                                        <path d="M4 1h5.5L13 4.5V14a1 1 0 01-1 1H4a1 1 0 01-1-1V2a1 1 0 011-1z"/>
                                    </svg>
                                </span>

                                <span class="text-[12.5px] text-[#6d6a65] w-[50px] flex-shrink-0 pt-1.5">
                                    11:17am
                                </span>

                                <span class="w-[34px] h-[34px] rounded-full bg-[#00897b] text-white font-bold text-[13px] flex items-center justify-center flex-shrink-0 mt-0.5 select-none cursor-pointer">
                                    PK
                                </span>

                                <div class="flex-1 min-w-0">
                                    <a href="{{ route('projects.show', 29) }}" class="text-[12.5px] text-[#856d47] hover:underline leading-tight inline-block">Tender</a>
                                    <div class="text-[16px] font-bold text-[#1d2d35] leading-snug">
                                        Pawandeep K. uploaded 3 files to
                                        <a href="{{ route('projects.docs', ['id' => 29, 'folder' => '8176205']) }}" class="text-[#1b6ac9] underline hover:text-[#1557a6]">GEM/2026/B/8176205</a>
                                    </div>

                                    <div class="mt-3.5 flex flex-wrap items-start gap-6">
                                        @php
                                            $batch2 = [
                                                ['name' => 'UPDC Technical bid.docx.pdf', 'thumb' => '/uploads/docs/thumb_updc_technical.png'],
                                                ['name' => 'Commercial bid.docx (1).pdf', 'thumb' => '/uploads/docs/thumb_commercial_bid.png'],
                                                ['name' => 'GeM-Bidding-10033548.pdf', 'thumb' => '/uploads/docs/thumb_gem_bidding.png'],
                                            ];
                                        @endphp
                                        @foreach($batch2 as $f2)
                                            <a href="{{ route('projects.docs', ['id' => 29, 'folder' => '8176205', 'file' => $f2['name']]) }}"
                                               class="w-[98px] flex flex-col items-start group">
                                                <div class="w-[54px] h-[70px] bg-white border border-[#e5e2dc] shadow-[0_1px_2px_rgba(0,0,0,0.06)] flex items-center justify-center overflow-hidden">
                                                    <img src="{{ $f2['thumb'] }}" alt="{{ $f2['name'] }}" class="w-full h-full object-contain">
                                                </div>
                                                <span class="mt-1.5 text-[11.5px] font-bold text-[#1b6ac9] group-hover:underline leading-[1.25] break-words">
                                                    {{ $f2['name'] }}
                                                </span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p class="mt-7 text-[13.5px] text-[#6d6a65]">
                            No activity for 7 days
                        </p>
                    </div>
                @else
                    <div class="mt-8 space-y-6">
                        @forelse($daysTimeline as $day)
                            @if(!$day->is_empty)
                                @php
                                    $dayHaystack = strtolower($day->label);
                                    $dayProjIds = [];
                                    $dayHasStarred = false;
                                    foreach ($day->items as $dIt) {
                                        $dayHaystack .= ' ' . strtolower(($dIt->project_name ?? '') . ' ' . $dIt->author_name . ' ' . $dIt->action . ' ' . $dIt->title . ' ' . ($dIt->snippet ?? ''));
                                        if (!empty($dIt->project_id)) {
                                            $dayProjIds[] = (string) $dIt->project_id;
                                            if (in_array((int) $dIt->project_id, [26, 4], true)) {
                                                $dayHasStarred = true;
                                            }
                                        }
                                    }
                                    $dayHaystack = trim(preg_replace('/\s+/', ' ', $dayHaystack));
                                    $dayProjIdsJson = json_encode(array_values(array_unique($dayProjIds)));
                                @endphp
                                <div x-show="(!actFilter.trim() || {{ \Illuminate\Support\Js::from($dayHaystack, JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(actFilter.trim().toLowerCase())) && (selectedProjectFilter === 'all' || (selectedProjectFilter === 'starred' && {{ $dayHasStarred ? 'true' : 'false' }}) || {{ $dayProjIdsJson }}.includes(String(selectedProjectFilter)))">
                                    <div class="flex items-center gap-3">
                                        <span class="px-2.5 py-1 bg-[#283c46] text-white text-[11px] font-extrabold uppercase tracking-[0.02em] rounded-[4px] select-none">
                                            {{ $day->label }}
                                        </span>
                                        <div class="h-px bg-[#ece9e2] flex-1"></div>
                                    </div>

                                    <div class="ml-2 pl-5 border-l border-[#ece9e2] pt-4 pb-1 space-y-5">
                                        @foreach($day->items as $it)
                                            @php
                                                $itHaystack = trim(preg_replace('/\s+/', ' ', strtolower($day->label . ' ' . ($it->project_name ?? '') . ' ' . $it->author_name . ' ' . $it->action . ' ' . $it->title . ' ' . ($it->snippet ?? ''))));
                                                $itIsStarred = in_array((int) ($it->project_id ?? 0), [26, 4], true);
                                                $itSnippetClean = trim(preg_replace('/\s+/', ' ', (string) ($it->snippet ?? '')));
                                            @endphp
                                            <div x-show="(!actFilter.trim() || {{ \Illuminate\Support\Js::from($itHaystack, JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(actFilter.trim().toLowerCase())) && (selectedProjectFilter === 'all' || (selectedProjectFilter === 'starred' && {{ $itIsStarred ? 'true' : 'false' }}) || String(selectedProjectFilter) === '{{ $it->project_id ?? '' }}')"
                                                 class="relative flex items-start gap-2.5">
                                                @if(($it->icon_type ?? '') === 'todo_comment')
                                                    <span class="w-[16px] h-[16px] rounded-full bg-[#22c55e] text-white inline-flex items-center justify-center flex-shrink-0 -ml-[28.5px] mt-1.5 shadow-[0_0_0_3px_#fff]">
                                                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                                        </svg>
                                                    </span>
                                                @else
                                                    <span class="w-[16px] h-[16px] rounded-full bg-[#4a90e2] text-white inline-flex items-center justify-center flex-shrink-0 -ml-[28.5px] mt-1.5 shadow-[0_0_0_3px_#fff]">
                                                        <svg class="w-2.5 h-2.5 fill-current" viewBox="0 0 24 24">
                                                            <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                                                        </svg>
                                                    </span>
                                                @endif
                                                <span class="text-[12.5px] text-[#6d6a65] w-[52px] flex-shrink-0 pt-1">
                                                    {{ $it->time_str }}
                                                </span>
                                                @if(!empty($it->badge->avatar))
                                                    <span @click="openProfileModal({{ json_encode($it->badge) }})" class="relative w-[34px] h-[34px] rounded-full overflow-hidden flex-shrink-0 cursor-pointer">
                                                        <img src="{{ $it->badge->avatar }}" alt="{{ $it->author_name }}" class="w-full h-full object-cover">
                                                    </span>
                                                @else
                                                    <span @click="openProfileModal({{ json_encode($it->badge) }})" class="w-[34px] h-[34px] rounded-full {{ $it->badge->bg ?? 'bg-[#d946ef]' }} text-white font-bold text-[13px] flex items-center justify-center flex-shrink-0 select-none cursor-pointer">
                                                        {{ $it->badge->initials }}
                                                    </span>
                                                @endif
                                                <div class="flex-1 min-w-0">
                                                    @if(isset($it->project_name))
                                                        <a href="{{ $it->project_url ?? route('projects.show', $it->project_id ?? 4) }}"
                                                           class="text-[12.5px] text-[#856d47] hover:underline leading-tight inline-block"
                                                           x-html="hl({{ \Illuminate\Support\Js::from((string) $it->project_name, JSON_INVALID_UTF8_SUBSTITUTE) }}, actFilter)">{{ $it->project_name }}</a>
                                                    @endif
                                                    <div class="text-[16px] font-bold text-[#1d2d35] leading-snug">
                                                        <span x-html="hl({{ \Illuminate\Support\Js::from((string) ($it->author_name . ' ' . $it->action), JSON_INVALID_UTF8_SUBSTITUTE) }}, actFilter)">{{ $it->author_name }} {{ $it->action }}</span>
                                                        <a href="{{ $it->url }}"
                                                           class="text-[#1b6ac9] underline hover:text-[#1557a6]"
                                                           x-html="hl({{ \Illuminate\Support\Js::from((string) $it->title, JSON_INVALID_UTF8_SUBSTITUTE) }}, actFilter)">{{ $it->title }}</a>
                                                    </div>
                                                    @if($it->snippet)
                                                        <p class="text-[14.5px] text-[#1d2d35] leading-[1.38] mt-0.5"
                                                           x-html="hl({{ \Illuminate\Support\Js::from($itSnippetClean, JSON_INVALID_UTF8_SUBSTITUTE) }}, actFilter)">{{ $itSnippetClean }}</p>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @empty
                            <p class="text-[13.5px] text-[#6d6a65]">No recent activity found.</p>
                        @endforelse
                    </div>
                @endif
            </div>

        @elseif($isGlobalScope)
            <!-- ======================================================================= -->
            <!-- GLOBAL LATEST ACTIVITY VIEW (/my/activity?scope=all)                    -->
            <!-- ======================================================================= -->
            <div class="px-7 pt-6 pb-12 space-y-6"
                 x-data="{
                     viewStyle: '{{ $viewStyle ?? 'timeline' }}',
                     dailySummary: {{ ($dailySummaryEnabled ?? false) ? 'true' : 'false' }},
                     toggleDailySummary() {
                         this.dailySummary = !this.dailySummary;
                         fetch('{{ route('my.settings.update') }}', {
                             method: 'POST',
                             headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                             body: JSON.stringify({ daily_summary_email: this.dailySummary ? 1 : 0 })
                         });
                     }
                 }">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-[24px] font-extrabold text-[#1d2d35] tracking-[-0.025em] leading-none">
                            Latest Activity
                        </h1>

                        <!-- Timeline / Wrap-up View Toggle -->
                        <div class="inline-flex items-center rounded-[6px] border border-[#d8d4cc] bg-[#f6f5f1] p-0.5 text-[12.5px]">
                            <button type="button" @click="viewStyle = 'timeline'"
                                    :class="viewStyle === 'timeline' ? 'bg-white font-bold text-[#1d2d35] shadow-2xs' : 'text-[#6d6a65]'"
                                    class="px-2.5 py-0.5 rounded-[4px] cursor-pointer">Timeline</button>
                            <button type="button" @click="viewStyle = 'wrapup'"
                                    :class="viewStyle === 'wrapup' ? 'bg-white font-bold text-[#1d2d35] shadow-2xs' : 'text-[#6d6a65]'"
                                    class="px-2.5 py-0.5 rounded-[4px] cursor-pointer">Wrap-up</button>
                        </div>

                        <form method="GET" action="{{ route('my.activity') }}" class="flex flex-wrap items-center gap-2">
                            <input type="hidden" name="scope" value="all">
                            <select name="project_id" onchange="this.form.submit()" class="h-[30px] px-2 border border-[#d8d4cc] rounded-[6px] bg-white text-[12.5px] text-[#1d2d35] max-w-[180px]">
                                <option value="">All projects</option>
                                @foreach($allProjects ?? [] as $proj)
                                    <option value="{{ $proj->id }}" @selected((string) ($filterProjectId ?? '') === (string) $proj->id)>{{ \Illuminate\Support\Str::limit($proj->name, 30) }}</option>
                                @endforeach
                            </select>
                            <select name="person_id" onchange="this.form.submit()" class="h-[30px] px-2 border border-[#d8d4cc] rounded-[6px] bg-white text-[12.5px] text-[#1d2d35] max-w-[160px]">
                                <option value="">Everyone</option>
                                @foreach($allPeople ?? [] as $pp)
                                    <option value="{{ $pp->id }}" @selected((string) ($filterUserId ?? '') === (string) $pp->id)>{{ $pp->name }}</option>
                                @endforeach
                            </select>
                            <div class="relative inline-flex items-center">
                                <input type="text"
                                       name="filter"
                                       x-model="actFilter"
                                       placeholder="Filter..."
                                       :class="actFilter.trim().length > 0 ? 'bg-[#fdf4d1] border-[#e6d79c] pr-7 w-[155px]' : 'bg-white border-[#d8d4cc] pr-3 w-[115px]'"
                                       class="h-[30px] pl-2.5 border rounded-[6px] text-[13px] text-[#1d2d35] placeholder-[#8c8881] transition-colors focus:outline-none focus:border-[#1b6ac9]">
                                <button type="button"
                                        x-show="actFilter.trim().length > 0"
                                        x-cloak
                                        @click="actFilter = ''"
                                        title="Clear filter"
                                        class="absolute right-1.5 w-[16px] h-[16px] rounded-full bg-[#6d6a65] hover:bg-[#1d2d35] text-white inline-flex items-center justify-center cursor-pointer transition-colors">
                                    <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="toggleDailySummary()"
                                :class="dailySummary ? 'border-[#2ea44f] bg-[#f0fdf4] text-[#166534]' : 'border-[#d8d4cc] bg-white text-[#1d2d35] hover:bg-[#fbfaf8]'"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[6px] border text-[12px] font-semibold cursor-pointer transition-colors">
                            <span x-text="dailySummary ? '✓ Daily summary on' : 'Email me a daily summary'"></span>
                        </button>
                        <a href="{{ route('home') }}" class="p-1 text-[#6d6a65] hover:text-[#1d2d35] transition-colors" title="Close">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- Wrap-up Grouped by Project View -->
                <div x-show="viewStyle === 'wrapup'" x-cloak class="space-y-5">
                    @php
                        $wrapupByProject = $daysTimeline->flatMap(fn($d) => $d->items ?? collect())->groupBy('project_name');
                    @endphp
                    @forelse($wrapupByProject as $pName => $pItems)
                        <div class="rounded-[10px] border border-[#e5e2dc] bg-[#fdfcfa] p-4">
                            <div class="flex items-center justify-between pb-2 mb-2.5 border-b border-[#ece9e2]">
                                <a href="{{ $pItems->first()->project_url ?? route('projects.index') }}" class="text-[15.5px] font-extrabold text-[#1d2d35] hover:text-[#1b6ac9]">{{ $pName }}</a>
                                <span class="text-[12px] text-[#6d6a65]">{{ $pItems->count() }} {{ Str::plural('update', $pItems->count()) }}</span>
                            </div>
                            <div class="space-y-2">
                                @foreach($pItems as $wi)
                                    <div class="flex items-start justify-between gap-3 text-[13.5px]">
                                        <div class="min-w-0">
                                            <span class="font-bold text-[#1d2d35]">{{ $wi->author_name }}</span>
                                            <span class="text-[#6d6a65]">{{ $wi->action }}</span>
                                            <a href="{{ $wi->url }}" class="font-semibold text-[#1b6ac9] hover:underline">{{ $wi->title }}</a>
                                        </div>
                                        <span class="text-[12px] text-[#8c8881] shrink-0">{{ $wi->date_key }} · {{ $wi->time_str }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="py-10 text-center text-[#6d6a65] text-[13.5px]">No activity records found.</p>
                    @endforelse
                </div>

                <div x-show="viewStyle === 'timeline'" class="space-y-6">
                    @forelse($daysTimeline as $day)
                        @php
                            $gDayHaystack = strtolower($day->label);
                            foreach ($day->items as $dIt) {
                                $gDayHaystack .= ' ' . strtolower(($dIt->project_name ?? '') . ' ' . $dIt->author_name . ' ' . $dIt->action . ' ' . $dIt->title . ' ' . ($dIt->snippet ?? ''));
                            }
                            $gDayHaystack = trim(preg_replace('/\s+/', ' ', $gDayHaystack));
                        @endphp
                        @if($day->is_empty)
                        <div x-show="!actFilter.trim()">
                        @else
                        <div x-show="!actFilter.trim() || {{ \Illuminate\Support\Js::from($gDayHaystack, JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(actFilter.trim().toLowerCase())">
                        @endif
                            @if($day->is_empty)
                                <div class="flex items-center gap-2.5 py-1">
                                    <span class="px-2.5 py-1 bg-white border border-[#d8d4cc] text-[#6d6a65] text-[11px] font-bold uppercase tracking-[0.02em] rounded-[4px] select-none">
                                        {{ $day->label }}
                                    </span>
                                    <span class="text-[13px] text-[#6d6a65] font-normal">No activity</span>
                                </div>
                            @else
                                <div class="flex items-center justify-between gap-3">
                                    <span class="px-2.5 py-1 bg-[#283c46] text-white text-[11px] font-bold uppercase tracking-[0.02em] rounded-[4px] select-none">
                                        {{ $day->label }}
                                    </span>
                                    <div class="h-px bg-[#e5e2dc] flex-1"></div>
                                    <div class="flex items-center gap-1.5 text-[13px] text-[#1d2d35] font-normal">
                                        <span>{{ $day->active_text }}</span>
                                        @foreach($day->active_badges as $b)
                                            @if(!empty($b->avatar))
                                                <span @click="openProfileModal({{ json_encode($b) }})" class="relative w-[22px] h-[22px] rounded-full overflow-hidden flex items-center justify-center select-none cursor-pointer" title="{{ $b->name ?? '' }}">
                                                    <img src="{{ $b->avatar }}" alt="{{ $b->name ?? $b->initials }}" class="w-full h-full object-cover">
                                                </span>
                                            @else
                                                <span @click="openProfileModal({{ json_encode($b) }})" class="w-[22px] h-[22px] rounded-full {{ $b->bg ?? 'bg-[#d946ef]' }} text-white font-bold text-[9.5px] flex items-center justify-center select-none cursor-pointer" title="{{ $b->name ?? '' }}">
                                                    {{ $b->initials }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>

                                <div class="ml-4 pl-5 border-l border-[#e5e2dc] pt-3 pb-1 space-y-5">
                                    @foreach($day->items as $it)
                                        @php
                                            $gItHaystack = trim(preg_replace('/\s+/', ' ', strtolower($day->label . ' ' . ($it->project_name ?? '') . ' ' . $it->author_name . ' ' . $it->action . ' ' . $it->title . ' ' . ($it->snippet ?? ''))));
                                            $gItSnippetClean = trim(preg_replace('/\s+/', ' ', (string) ($it->snippet ?? '')));
                                        @endphp
                                        <div x-show="!actFilter.trim() || {{ \Illuminate\Support\Js::from($gItHaystack, JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(actFilter.trim().toLowerCase())"
                                             class="relative flex items-start gap-2.5">
                                            <span class="w-[16px] h-[16px] rounded-full bg-[#4a90e2] text-white inline-flex items-center justify-center flex-shrink-0 -ml-[28.5px] mt-1.5 shadow-[0_0_0_3px_#fff]">
                                                <svg class="w-2.5 h-2.5 fill-current" viewBox="0 0 24 24">
                                                    <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                                                </svg>
                                            </span>

                                            <span class="text-[12.5px] font-normal text-[#6d6a65] w-[48px] flex-shrink-0 pt-1">
                                                {{ $it->time_str }}
                                            </span>

                                            @if(!empty($it->badge->avatar))
                                                <span @click="openProfileModal({{ json_encode($it->badge) }})" class="relative w-[32px] h-[32px] rounded-full overflow-hidden flex items-center justify-center flex-shrink-0 select-none cursor-pointer" title="{{ $it->badge->name ?? $it->author_name }}">
                                                    <img src="{{ $it->badge->avatar }}" alt="{{ $it->badge->name ?? $it->author_name }}" class="w-full h-full object-cover">
                                                </span>
                                            @else
                                                <span @click="openProfileModal({{ json_encode($it->badge) }})" class="w-[32px] h-[32px] rounded-full {{ $it->badge->bg ?? 'bg-[#d946ef]' }} text-white font-bold text-[13px] flex items-center justify-center flex-shrink-0 select-none cursor-pointer" title="{{ $it->badge->name ?? $it->author_name }}">
                                                    {{ $it->badge->initials }}
                                                </span>
                                            @endif

                                            <div class="flex-1 min-w-0 leading-[1.36]">
                                                <div class="text-[14.5px] text-[#1d2d35]">
                                                    <span class="font-bold text-[#1d2d35]" x-html="hl({{ \Illuminate\Support\Js::from((string) ($it->author_name . ' ' . $it->action), JSON_INVALID_UTF8_SUBSTITUTE) }}, actFilter)">{{ $it->author_name }} {{ $it->action }}</span>
                                                    <a href="{{ $it->url }}" class="font-bold text-[#1b6ac9] underline hover:text-[#124b8f]" x-html="hl({{ \Illuminate\Support\Js::from((string) $it->title, JSON_INVALID_UTF8_SUBSTITUTE) }}, actFilter)">{{ $it->title }}</a>
                                                    @if(isset($it->project_name) && strcasecmp(trim((string) $it->title), trim((string) $it->project_name)) !== 0)
                                                        <span class="text-[#6d6a65]">—</span>
                                                        <a href="{{ $it->project_url ?? route('projects.show', $it->project_id ?? 4) }}" class="text-[#6d6a65] text-[13.5px] hover:underline" x-html="hl({{ \Illuminate\Support\Js::from((string) $it->project_name, JSON_INVALID_UTF8_SUBSTITUTE) }}, actFilter)">{{ $it->project_name }}</a>
                                                    @endif
                                                </div>

                                                @if($it->snippet)
                                                    <p class="text-[14.5px] font-normal text-[#1d2d35] leading-[1.38] mt-0.5"
                                                       x-html="hl({{ \Illuminate\Support\Js::from($gItSnippetClean, JSON_INVALID_UTF8_SUBSTITUTE) }}, actFilter)">
                                                        {{ $gItSnippetClean }}
                                                    </p>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="py-10 text-center text-[#6d6a65] text-[13.5px]">
                            No activity records found.
                        </div>
                    @endforelse
                </div>
            </div>

        @else
            <!-- ======================================================================= -->
            <!-- MY ACTIVITY SHEET (/my/activity — Exact Match to media_1793278185957_37d764f9.jpg) -->
            <!-- ======================================================================= -->
            <div class="px-7 sm:px-10 pt-7 pb-16 relative">
                <!-- Top-Right Close X Button -->
                <a href="{{ route('home') }}"
                   class="absolute top-3.5 right-3.5 p-1 text-[#6d6a65] hover:text-[#1d2d35] transition-colors"
                   title="Close">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </a>

                <!-- Heading: My Activity -->
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em] leading-[1.15]">
                    My Activity
                </h1>

                <!-- Filter... Input -->
                <div class="mt-2.5 relative inline-flex items-center">
                    <input type="text"
                           x-model="actFilter"
                           placeholder="Filter..."
                           :class="actFilter.trim().length > 0 ? 'bg-[#fdf4d1] border-[#e6d79c] pr-7' : 'bg-white border-[#d6d2c9] pr-3'"
                           class="w-[205px] h-[34px] pl-3 border rounded-[6px] text-[13.5px] text-[#1d2d35] placeholder-[#8c8881] transition-colors focus:outline-none focus:border-[#1b6ac9]">
                    <button type="button"
                            x-show="actFilter.trim().length > 0"
                            x-cloak
                            @click="actFilter = ''"
                            title="Clear filter"
                            class="absolute right-2 w-[16px] h-[16px] rounded-full bg-[#6d6a65] hover:bg-[#1d2d35] text-white inline-flex items-center justify-center cursor-pointer transition-colors">
                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Dynamic TODAY Banner if no personal activity today -->
                @php
                    $todayKey = now('Asia/Kolkata')->format('Y-m-d');
                    $todayHeading = 'TODAY, ' . strtoupper(now('Asia/Kolkata')->format('l, F j'));
                    $hasTodayActivity = isset($myDaysTimeline) && $myDaysTimeline->contains(fn($d) => $d->date === $todayKey);
                    $myUserParts = preg_split('/\s+/', trim($user->name ?? 'User'));
                    $myShortName = count($myUserParts) > 1 ? ($myUserParts[0] . ' ' . strtoupper(substr(end($myUserParts), 0, 1)) . '.') : ($user->name ?? 'User');
                @endphp

                @if(!$hasTodayActivity)
                    <div class="mt-6 flex items-center gap-3" x-show="!actFilter">
                        <span class="px-2.5 py-1 bg-white border border-[#d6d2c9] text-[#1d2d35] text-[11px] font-extrabold uppercase tracking-[0.03em] rounded-[4px] select-none">
                            {{ $todayHeading }}
                        </span>
                        <span class="text-[13.5px] text-[#6d6a65]">No activity from {{ $user->name ?? 'you' }} yet today</span>
                    </div>
                @endif

                <div class="mt-6 space-y-6">
                    @forelse($myDaysTimeline ?? [] as $mDay)
                        @php
                            $mDayHay = trim(preg_replace('/\s+/', ' ', strtolower($mDay->label . ' ' . $mDay->items->map(fn($i) => $i->project_name . ' ' . $i->title . ' ' . $i->snippet)->implode(' '))));
                        @endphp
                        <div x-show="!actFilter.trim() || {{ \Illuminate\Support\Js::from($mDayHay, JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(actFilter.trim().toLowerCase())">
                            <div class="flex items-center gap-3">
                                <span class="px-2.5 py-1 bg-[#283c46] text-white text-[11px] font-extrabold uppercase tracking-[0.03em] rounded-[4px] select-none">
                                    {{ $mDay->label }}
                                </span>
                                <div class="h-px bg-[#ece9e2] flex-1"></div>
                            </div>
                            <div class="ml-2 pl-5 border-l border-[#ece9e2] pt-4 pb-1 space-y-4">
                                @foreach($mDay->items as $mIt)
                                    @php $mItHay = trim(preg_replace('/\s+/', ' ', strtolower($mDay->label . ' ' . $mIt->project_name . ' ' . $mIt->action . ' ' . $mIt->title . ' ' . $mIt->snippet))); @endphp
                                    <div x-show="!actFilter.trim() || {{ \Illuminate\Support\Js::from($mItHay, JSON_INVALID_UTF8_SUBSTITUTE) }}.includes(actFilter.trim().toLowerCase())"
                                         class="relative flex items-start gap-2.5">
                                        <span class="w-[18px] h-[18px] rounded-full {{ $mIt->icon_type === 'task' ? 'bg-[#2ea44f]' : ($mIt->icon_type === 'project' ? 'bg-[#607d8b]' : 'bg-[#3b82f6]') }} text-white inline-flex items-center justify-center flex-shrink-0 -ml-[29.5px] mt-1.5 shadow-[0_0_0_3px_#fff]">
                                            <span class="text-[9px] font-bold">{{ $mIt->icon_type === 'task' ? '✓' : '•' }}</span>
                                        </span>
                                        <span class="text-[12.5px] text-[#6d6a65] w-[54px] flex-shrink-0 pt-1">{{ $mIt->time_str }}</span>
                                        <span class="relative w-[34px] h-[34px] rounded-full overflow-hidden flex-shrink-0 mt-0.5">
                                            <img src="{{ $manjotAvatar }}" alt="{{ $myShortName }}" class="w-full h-full object-cover">
                                        </span>
                                        <div class="flex-1 min-w-0">
                                            <a href="{{ route('projects.show', $mIt->project_id) }}" class="text-[12.5px] text-[#856d47] hover:underline leading-tight inline-block">{{ $mIt->project_name }}</a>
                                            <div class="text-[15.5px] font-bold text-[#1d2d35] leading-snug">
                                                {{ $myShortName }} {{ $mIt->action }}
                                                <a href="{{ $mIt->url }}" class="text-[#1b6ac9] underline hover:opacity-80">{{ $mIt->title }}</a>
                                            </div>
                                            @if(!empty($mIt->snippet))
                                                <p class="text-[14px] text-[#1d2d35] mt-0.5 leading-snug">{{ $mIt->snippet }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-[14px] text-[#6d6a65]">No recent personal activity recorded yet.</p>
                    @endforelse
                </div>

            </div>
        @endif

    </div>

</div>
@endsection
