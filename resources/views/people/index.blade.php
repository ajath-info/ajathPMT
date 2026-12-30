@extends('layouts.app')

@section('title', 'Everyone on the account - Ajath Workspace')

@section('content')
@php
    $orgName = $org->name ?? 'Ajath Infotech Pvt Ltd';
    $palette = ['bg-[#00897b]', 'bg-[#4f46e5]', 'bg-[#9333ea]', 'bg-[#0284c7]', 'bg-[#db2777]', 'bg-[#ea580c]', 'bg-[#059669]', 'bg-[#d946ef]'];

    $formatMemberRow = function ($m) use ($orgName, $user, $palette) {
        $u = $m->user;
        $name = trim((string) ($u->name ?? 'User'));
        $cleanName = trim(preg_replace('/\s*\([^)]*\)/', '', $name));
        $parts = preg_split('/\s+/', $cleanName !== '' ? $cleanName : $name);
        $in = count($parts) >= 2
            ? strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1))
            : strtoupper(substr($cleanName !== '' ? $cleanName : $name, 0, 2));
        $avatar = ($u->avatar_url && !str_contains($u->avatar_url, 'dicebear') && !str_contains($u->avatar_url, 'pravatar'))
            ? $u->avatar_url
            : null;
        $company = trim((string) ($m->client_company ?? ''));
        if ($company === '' && in_array($m->role, ['OWNER', 'ADMIN', 'MEMBER'], true) && !$m->is_outside_collaborator) {
            $company = $orgName;
        }
        $isPrimaryCompany = strcasecmp($company, $orgName) === 0;
        $hasJoined = !empty($u->email_verified_at) || !empty($m->auth_badge) || (int) $u->id <= 10;
        $invitedDate = ($m->joined_at ?: ($u->created_at ?: now()))->format('j M, Y');
        return [
            'id' => (int) $u->id,
            'name' => $name,
            'title' => trim(str_replace(' at ' . $orgName, '', (string) ($u->job_title ?? ''))),
            'badge' => $m->auth_badge ?: null,
            'role' => $m->role,
            'is_client' => $m->role === 'CLIENT',
            'is_outsider' => (bool) $m->is_outside_collaborator,
            'company' => $company !== '' ? $company : 'Everyone else',
            'is_primary' => $isPrimaryCompany,
            'invitedOn' => $hasJoined ? null : ('Invited on ' . $invitedDate),
            'email' => $u->email,
            'initials' => $in ?: 'TM',
            'bg' => $palette[((int) $u->id) % count($palette)],
            'avatar' => $avatar,
            'isSelf' => (int) $u->id === (int) $user->id,
            'isActive' => $m->is_active === null || (bool) $m->is_active,
        ];
    };

    $activeRows = ($activeMembers ?? $employees->concat($clients))->map($formatMemberRow)->values();
    $inactiveRows = ($inactiveMembers ?? collect())->map($formatMemberRow)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();

    $groupedCompanies = [];
    foreach ($activeRows as $row) {
        $cKey = $row['company'];
        if (!isset($groupedCompanies[$cKey])) {
            $groupedCompanies[$cKey] = [
                'name' => $cKey,
                'is_primary' => $row['is_primary'],
                'is_everyone_else' => $cKey === 'Everyone else',
                'is_client_company' => false,
                'people' => [],
            ];
        }
        if ($row['is_client']) {
            $groupedCompanies[$cKey]['is_client_company'] = true;
        }
        $groupedCompanies[$cKey]['people'][] = $row;
    }

    foreach ($groupedCompanies as &$grp) {
        usort($grp['people'], fn($a, $b) => strcasecmp($a['name'], $b['name']));
    }
    unset($grp);

    uasort($groupedCompanies, function ($a, $b) {
        if ($a['is_primary'] !== $b['is_primary']) return $a['is_primary'] ? -1 : 1;
        if ($a['is_everyone_else'] !== $b['is_everyone_else']) return $a['is_everyone_else'] ? 1 : -1;
        return strcasecmp($a['name'], $b['name']);
    });

    $namedCompanyCount = collect($groupedCompanies)->reject(fn($g) => $g['is_everyone_else'])->count();
@endphp

<div class="max-w-[820px] mx-auto pb-20 font-sans text-[#1d2d35]"
     x-data="{
         personSearch: '',
         activeMenuId: null,
         showInactive: false,
         oooActive: localStorage.getItem('bc_ooo_active') === '1'
     }">

    <!-- Basecamp Sheet Container -->
    <div class="bc-sheet bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">

        <!-- Top Breadcrumb Bar: Adminland -->
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center justify-between text-[13.5px] bg-white">
            <a href="{{ route('adminland.index') }}" class="font-bold text-[#1d2d35] hover:underline">
                Adminland
            </a>
            <span class="text-[12.5px] text-[#6d6a65]">
                {{ $employees->count() }} {{ Str::plural('employee', $employees->count()) }} &middot;
                {{ $clients->count() }} clients &amp; collaborators &middot;
                {{ $namedCompanyCount }} {{ Str::plural('company', $namedCompanyCount) }}
            </span>
        </div>

        <div class="px-8 sm:px-14 pt-8 pb-16">
            <!-- Heading: Everyone on the account -->
            <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em] leading-[1.15]">
                Everyone on the account
            </h1>

            <!-- + Invite someone new Button -->
            <div class="mt-2.5 flex flex-wrap items-center gap-3">
                <a href="{{ route('enrollments.create') }}"
                   class="inline-flex items-center gap-1 px-4 py-1.5 rounded-full bg-[#60a5fa] hover:bg-[#3b82f6] text-[#0f172a] font-semibold text-[13.5px] transition-colors">
                    <span>+ Invite someone new</span>
                </a>
                @if($inactiveRows->isNotEmpty())
                    <button type="button"
                            @click="showInactive = !showInactive"
                            class="text-[13px] text-[#6d6a65] hover:text-[#1d2d35] underline cursor-pointer"
                            x-text="showInactive ? 'Hide former/inactive people ({{ $inactiveRows->count() }})' : 'Show former/inactive people ({{ $inactiveRows->count() }})'">
                    </button>
                @endif
            </div>

            <!-- Search Input -->
            <div class="mt-6">
                <input type="text"
                       x-model="personSearch"
                       autofocus
                       placeholder="Search for a person, email, or company..."
                       class="w-full h-[38px] px-3.5 rounded-[6px] border border-[#3b82f6] bg-white text-[14.5px] text-[#1d2d35] placeholder-[#8c8881] focus:outline-none">
            </div>

            <!-- Grouped Companies & People Roster -->
            <div class="mt-6 space-y-7">
                @foreach($groupedCompanies as $group)
                    @php
                        $groupHay = strtolower($group['name'] . ' ' . collect($group['people'])->map(fn($p) => $p['name'] . ' ' . $p['title'] . ' ' . $p['email'])->implode(' '));
                    @endphp
                    <div x-show="!personSearch.trim() || '{{ addslashes($groupHay) }}'.includes(personSearch.trim().toLowerCase())">
                        <div class="flex items-center gap-2 pb-1.5 border-b border-[#ece9e2]">
                            <h2 class="text-[15.5px] font-extrabold text-[#1d2d35]">{{ $group['name'] }}</h2>
                            @if($group['is_client_company'] && !$group['is_primary'] && !$group['is_everyone_else'])
                                <span class="px-1.5 py-0.5 rounded bg-[#9c7338] text-white text-[10.5px] font-bold leading-none">Client</span>
                            @endif
                            <span class="text-[12px] text-[#8c8881]">({{ count($group['people']) }})</span>
                        </div>

                        <div class="mt-2.5 space-y-3">
                            @foreach($group['people'] as $person)
                                <div x-show="!personSearch.trim() || '{{ strtolower(addslashes($person['name'] . ' ' . $person['title'] . ' ' . $person['email'] . ' ' . $group['name'])) }}'.includes(personSearch.trim().toLowerCase())"
                                     class="flex items-center justify-between gap-3 py-1 relative">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="relative w-[40px] h-[40px] rounded-full overflow-hidden flex-shrink-0">
                                            @if(!empty($person['avatar']))
                                                <img src="{{ $person['avatar'] }}"
                                                     loading="lazy"
                                                     alt="{{ $person['name'] }}"
                                                     class="w-full h-full object-cover">
                                            @else
                                                <span class="w-full h-full {{ $person['bg'] }} text-white font-bold text-[14px] flex items-center justify-center select-none">
                                                    {{ $person['initials'] }}
                                                </span>
                                            @endif
                                            @if(!empty($person['isSelf']))
                                                <div x-show="oooActive"
                                                     class="absolute bottom-0 inset-x-0 h-[38%] bg-[#facc15] flex items-center justify-center">
                                                    <span class="text-[8px] font-black text-[#1d1c1b] leading-none tracking-tight">OUT</span>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="min-w-0 leading-snug">
                                            <div class="text-[14.5px] text-[#1d2d35] truncate">
                                                <strong class="font-bold">{{ $person['name'] }}</strong>@if(!empty($person['title']))<span>, {{ $person['title'] }}</span>@endif
                                                @if(!empty($person['badge']))
                                                    <span class="text-[#6d6a65] mx-0.5">&middot;</span>
                                                    <span class="text-[#198744] text-[13px] font-normal">{{ $person['badge'] }}</span>
                                                @endif
                                            </div>
                                            <div class="text-[13px] text-[#6d6a65] flex items-center flex-wrap gap-1.5 mt-0.5">
                                                <span class="truncate">{{ $person['email'] }}</span>
                                                @if(!empty($person['invitedOn']))
                                                    <span>&bull;</span>
                                                    <span class="px-2 py-0.5 rounded-full bg-[#6b5335] text-[#f5ead8] text-[11px] font-medium leading-tight">
                                                        {{ $person['invitedOn'] }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Right ••• Action Menu -->
                                    <div class="relative flex-shrink-0">
                                        <button type="button"
                                                @click="activeMenuId = (activeMenuId === {{ $person['id'] }} ? null : {{ $person['id'] }})"
                                                class="px-2 py-1 text-[#6d6a65] hover:text-[#1d2d35] font-bold tracking-widest text-[13px] cursor-pointer">
                                            •••
                                        </button>
                                        <div x-show="activeMenuId === {{ $person['id'] }}"
                                             x-cloak
                                             @click.outside="activeMenuId = null"
                                             class="absolute right-0 top-7 z-30 w-48 bg-white rounded-[8px] border border-[#e5e2dc] shadow-lg py-1 text-[13px] text-[#1d2d35]">
                                            <a href="{{ route('enrollments.accesses.create', ['user_id' => $person['id']]) }}" class="block px-3.5 py-1.5 hover:bg-[#f6f4f0]">
                                                Manage project access
                                            </a>
                                            <a href="{{ route('my.activity', ['user_id' => $person['id']]) }}" class="block px-3.5 py-1.5 hover:bg-[#f6f4f0]">
                                                View activity
                                            </a>
                                            <a href="{{ route('my.tasks', ['user_id' => $person['id']]) }}" class="block px-3.5 py-1.5 hover:bg-[#f6f4f0]">
                                                View tasks
                                            </a>
                                            <a href="{{ route('my.pings.show', $person['id']) }}" class="block px-3.5 py-1.5 hover:bg-[#f6f4f0]">
                                                Ping {{ explode(' ', $person['name'])[0] }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Collapsible Former / Inactive People Section -->
            @if($inactiveRows->isNotEmpty())
                <div x-show="showInactive" x-cloak class="mt-10 pt-6 border-t border-[#e5e2dc]">
                    <h2 class="text-[15.5px] font-extrabold text-[#6d6a65] mb-3">
                        Former &amp; Inactive People ({{ $inactiveRows->count() }})
                    </h2>
                    <div class="space-y-2.5 opacity-80">
                        @foreach($inactiveRows as $person)
                            <div x-show="!personSearch.trim() || '{{ strtolower(addslashes($person['name'] . ' ' . $person['email'])) }}'.includes(personSearch.trim().toLowerCase())"
                                 class="flex items-center justify-between gap-3 py-1">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-[34px] h-[34px] rounded-full bg-[#9ca3af] text-white font-bold text-[12px] flex items-center justify-center shrink-0">
                                        {{ $person['initials'] }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-[14px] font-semibold text-[#1d2d35] truncate">{{ $person['name'] }}</div>
                                        <div class="text-[12.5px] text-[#6d6a65] truncate">{{ $person['email'] }}</div>
                                    </div>
                                </div>
                                <a href="{{ route('my.activity', ['user_id' => $person['id']]) }}" class="text-[12.5px] text-[#1b6ac9] hover:underline shrink-0">View history</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>

    </div>

</div>
@endsection
