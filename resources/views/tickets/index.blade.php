@extends('layouts.app')

@section('title', !empty($isClient) ? 'Client Support Tickets' : 'Support & HR Tickets Dashboard')

@section('content')
@php
    $totalTickets = max(0, (int) ($stats['total'] ?? 0));
    $openTickets = (int) ($stats['open'] ?? 0);
    $closedTickets = (int) ($stats['closed'] ?? 0);
    $openPct = $totalTickets > 0 ? round(($openTickets / $totalTickets) * 100) : 0;
    $closedPct = $totalTickets > 0 ? (100 - $openPct) : 0;
    $priorityBadge = [
        'URGENT' => 'bg-[#dc2626] text-white',
        'HIGH'   => 'bg-[#f26b4e] text-white',
        'MEDIUM' => 'bg-[#d97706] text-white',
        'LOW'    => 'bg-[#64748b] text-white',
    ];
@endphp

<div class="w-full sm:w-[78vw] max-w-[1160px] mx-auto pb-20 font-sans text-[#1d2d35]"
     x-data="{ createOpen: {{ $errors->any() || request()->boolean('new') ? 'true' : 'false' }}, closeTicketId: null }">

    <div class="bg-white rounded-[12px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.05)] px-6 sm:px-9 pt-7 pb-10 space-y-6">

        <!-- Header & Primary Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-[#ece9e2]">
            <div>
                <div class="flex items-center gap-2 text-[12px] font-semibold text-[#6b7280] mb-1">
                    <a href="{{ route('home') }}" class="hover:underline text-[#1b6ac9]">Home</a>
                    <span>/</span>
                    <span>{{ !empty($isClient) ? 'Client Support Tickets' : 'Support & HR Tickets' }}</span>
                </div>
                <h1 class="text-[26px] sm:text-[30px] font-black text-[#1d2d35] tracking-[-0.02em] leading-tight">
                    Tickets Dashboard
                </h1>
                <p class="text-[13px] text-[#5c6570] mt-0.5">
                    @if(!empty($isClient))
                        Raise support requests, track updates, and follow Open vs Closed tickets with Ajath Client Support.
                    @else
                        Create, assign, acknowledge via Maya HR Agent, and track Open vs Closed tickets across your workspace.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="createOpen = !createOpen"
                        class="px-4 py-2 rounded-full bg-[#199849] hover:bg-[#147c3b] text-white text-[13px] font-bold transition-colors cursor-pointer inline-flex items-center gap-1.5 shadow-2xs">
                    <span x-text="createOpen ? '✕ Close Form' : '+ Create Ticket'"></span>
                </button>
                <button type="button"
                        onclick="window.dispatchEvent(new CustomEvent('open-support-widget', { detail: { tab: 'contact', agent: '{{ !empty($isClient) ? 'client' : 'hr' }}' } }))"
                        class="px-3.5 py-2 rounded-full bg-[#f26b4e] hover:bg-[#e0583b] text-white text-[13px] font-bold transition-colors cursor-pointer inline-flex items-center gap-1.5 shadow-2xs">
                    <img src="{{ asset('images/maya-avatar.jpg') }}" alt="Maya" class="w-4 h-4 rounded-full object-cover">
                    <span>{{ !empty($isClient) ? 'Ask Maya Support' : 'Ask Maya HR' }}</span>
                </button>
            </div>
        </div>

        <!-- KPI Dashboard Row: Open / Closed / HR Acknowledged / Assigned -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <a href="{{ route('tickets.index', ['status' => 'OPEN']) }}"
               class="rounded-[10px] p-4 border border-[#e5e2dc] bg-[#f8fafc] hover:border-[#f26b4e] transition-all block">
                <div class="flex items-center justify-between">
                    <span class="text-[11.5px] font-bold uppercase tracking-wider text-[#6b7280]">Open Tickets</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#f26b4e]"></span>
                </div>
                <div class="text-[28px] font-black text-[#1d2d35] mt-1 leading-none">{{ $stats['open'] }}</div>
                <div class="text-[11.5px] text-[#6b7280] mt-1.5">{{ $openPct }}% of {{ $totalTickets }} total</div>
            </a>

            <a href="{{ route('tickets.index', ['status' => 'CLOSED']) }}"
               class="rounded-[10px] p-4 border border-[#e5e2dc] bg-[#f8fafc] hover:border-[#199849] transition-all block">
                <div class="flex items-center justify-between">
                    <span class="text-[11.5px] font-bold uppercase tracking-wider text-[#6b7280]">Closed Tickets</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#199849]"></span>
                </div>
                <div class="text-[28px] font-black text-[#1d2d35] mt-1 leading-none">{{ $stats['closed'] }}</div>
                <div class="text-[11.5px] text-[#6b7280] mt-1.5">{{ $closedPct }}% resolution rate</div>
            </a>

            <a href="{{ route('tickets.index', ['ack' => 'acked']) }}"
               class="rounded-[10px] p-4 border border-[#e5e2dc] bg-[#f8fafc] hover:border-[#9333ea] transition-all block">
                <div class="flex items-center justify-between">
                    <span class="text-[11.5px] font-bold uppercase tracking-wider text-[#6b7280]">{{ !empty($isClient) ? 'Acknowledged' : 'HR Acknowledged' }}</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#9333ea]"></span>
                </div>
                <div class="text-[28px] font-black text-[#1d2d35] mt-1 leading-none">{{ $stats['hr_acknowledged'] }}</div>
                <div class="text-[11.5px] text-[#6b7280] mt-1.5">{{ $stats['pending_hr_ack'] }} {{ !empty($isClient) ? 'open pending review' : 'open pending HR ack' }}</div>
            </a>

            <a href="{{ route('tickets.index', ['assignee' => $isClient ? 'me' : ($stats['assigned_to_me'] > 0 ? 'me' : 'unassigned'), 'status' => 'OPEN']) }}"
               class="rounded-[10px] p-4 border border-[#e5e2dc] bg-[#f8fafc] hover:border-[#1b74d8] transition-all block">
                <div class="flex items-center justify-between">
                    <span class="text-[11.5px] font-bold uppercase tracking-wider text-[#6b7280]">Assigned to Me</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#1b74d8]"></span>
                </div>
                <div class="text-[28px] font-black text-[#1d2d35] mt-1 leading-none">{{ $stats['assigned_to_me'] }}</div>
                <div class="text-[11.5px] text-[#6b7280] mt-1.5">
                    @if(!$isClient)
                        {{ $stats['unassigned_open'] }} open unassigned
                    @else
                        Active tickets assigned to you
                    @endif
                </div>
            </a>
        </div>

        <!-- Open vs Closed Visual Progress Bar + Department Breakdown -->
        <div class="rounded-[10px] p-4 border border-[#e5e2dc] bg-[#f8fafc] space-y-3">
            <div class="flex items-center justify-between text-[12.5px] font-bold text-[#1d2d35]">
                <span>Open vs Closed Overview</span>
                <span class="text-[#6b7280] font-semibold">
                    {{ $openTickets }} Open · {{ $closedTickets }} Closed ({{ $totalTickets }} Total)
                </span>
            </div>
            <div class="w-full h-3 rounded-full bg-[#e5e2dc] overflow-hidden flex">
                @if($totalTickets > 0)
                    @if($openPct > 0)
                        <div class="h-full bg-[#f26b4e] transition-all" style="width: {{ $openPct }}%" title="Open: {{ $openTickets }}"></div>
                    @endif
                    @if($closedPct > 0)
                        <div class="h-full bg-[#199849] transition-all" style="width: {{ $closedPct }}%" title="Closed: {{ $closedTickets }}"></div>
                    @endif
                @else
                    <div class="h-full bg-[#94a3b8]/40 w-full"></div>
                @endif
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 text-[11.5px] text-[#6b7280]">
                <div class="flex items-center gap-4">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#f26b4e]"></span> Open ({{ $openPct }}%)</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#199849]"></span> Closed ({{ $closedPct }}%)</span>
                </div>
                @if($deptBreakdown->isNotEmpty())
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($deptBreakdown->take(5) as $db)
                        @php $dLabel = $agentMap[$db['department']]['name'] ?? ucfirst(str_replace('-', ' ', $db['department'])); @endphp
                        <a href="{{ route('tickets.index', ['department' => $db['department']]) }}"
                           class="px-2 py-0.5 rounded-full bg-white border border-[#d4d0c8] text-[11px] font-semibold text-[#1d2d35] hover:border-[#f26b4e]">
                            {{ $dLabel }}: {{ $db['open'] }} open / {{ $db['closed'] }} closed
                        </a>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        <!-- Collapsible Create Ticket Form -->
        <div x-show="createOpen" x-cloak class="rounded-[10px] p-5 border border-[#d4d0c8] bg-[#f8fafc] space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-[16px] font-extrabold text-[#1d2d35]">Create New Support / HR Ticket</h2>
                <button type="button" @click="createOpen = false" class="text-[12px] text-[#6b7280] hover:underline cursor-pointer">Cancel</button>
            </div>

            @if($errors->any())
            <div class="p-3 rounded-[8px] bg-[#fef2f2] border border-[#fecaca] text-[#dc2626] text-[12.5px]">
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
            @endif

            <form action="{{ route('tickets.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div class="md:col-span-2">
                        <label class="block text-[12px] font-bold text-[#1d2d35] mb-1">Ticket Subject *</label>
                        <input type="text" name="subject" required value="{{ old('subject') }}"
                               placeholder="e.g. Leave approval for Dec 20-24, Payslip query, Client GST invoice update..."
                               class="w-full h-[38px] px-3 rounded-[6px] border border-[#d4d0c8] bg-white text-[13.5px] text-[#1d2d35] focus:outline-none focus:border-[#1b74d8]">
                    </div>

                    <div>
                        <label class="block text-[12px] font-bold text-[#1d2d35] mb-1">Department / Maya Agent</label>
                        <select name="department" class="w-full h-[38px] px-2.5 rounded-[6px] border border-[#d4d0c8] bg-white text-[13px] text-[#1d2d35] focus:outline-none focus:border-[#1b74d8]">
                            @foreach($mayaAgents as $ag)
                                <option value="{{ $ag['slug'] }}" {{ old('department', $isClient ? 'client' : 'hr') === $ag['slug'] ? 'selected' : '' }}>
                                    {{ $ag['name'] }} ({{ $ag['category'] ?? 'Support' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[12px] font-bold text-[#1d2d35] mb-1">Priority</label>
                        <select name="priority" class="w-full h-[38px] px-2.5 rounded-[6px] border border-[#d4d0c8] bg-white text-[13px] text-[#1d2d35] focus:outline-none focus:border-[#1b74d8]">
                            <option value="LOW" {{ old('priority') === 'LOW' ? 'selected' : '' }}>Low</option>
                            <option value="MEDIUM" {{ old('priority', 'MEDIUM') === 'MEDIUM' ? 'selected' : '' }}>Medium</option>
                            <option value="HIGH" {{ old('priority') === 'HIGH' ? 'selected' : '' }}>High</option>
                            <option value="URGENT" {{ old('priority') === 'URGENT' ? 'selected' : '' }}>Urgent</option>
                        </select>
                    </div>

                    @if(!$isClient)
                    <div>
                        <label class="block text-[12px] font-bold text-[#1d2d35] mb-1">Assign To (Team Member)</label>
                        <select name="assigned_to" class="w-full h-[38px] px-2.5 rounded-[6px] border border-[#d4d0c8] bg-white text-[13px] text-[#1d2d35] focus:outline-none focus:border-[#1b74d8]">
                            <option value="">Unassigned (assign later)</option>
                            @foreach($teamMembers as $tm)
                                <option value="{{ $tm->id }}" {{ (string) old('assigned_to') === (string) $tm->id ? 'selected' : '' }}>
                                    {{ $tm->name }}{{ !empty($isFullAccess) && $tm->email ? ' (' . $tm->email . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div>
                        <label class="block text-[12px] font-bold text-[#1d2d35] mb-1">Related Project (Optional)</label>
                        <select name="project_id" class="w-full h-[38px] px-2.5 rounded-[6px] border border-[#d4d0c8] bg-white text-[13px] text-[#1d2d35] focus:outline-none focus:border-[#1b74d8]">
                            <option value="">Workspace-wide / None</option>
                            @foreach($projects as $proj)
                                <option value="{{ $proj->id }}" {{ (string) old('project_id') === (string) $proj->id ? 'selected' : '' }}>
                                    {{ $proj->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-[12px] font-bold text-[#1d2d35] mb-1">Description / Details</label>
                        <textarea name="description" rows="3"
                                  placeholder="Add context, dates, links, or steps so the assigned person & Maya HR Agent can act quickly..."
                                  class="w-full p-3 rounded-[6px] border border-[#d4d0c8] bg-white text-[13px] text-[#1d2d35] focus:outline-none focus:border-[#1b74d8]">{{ old('description') }}</textarea>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    @if(!$isClient)
                    <label class="inline-flex items-center gap-2 text-[12.5px] font-semibold text-[#1d2d35] cursor-pointer">
                        <input type="hidden" name="auto_hr_ack" value="0">
                        <input type="checkbox" name="auto_hr_ack" value="1" checked class="w-4 h-4 rounded border-[#d4d0c8]">
                        <span>Auto-acknowledge immediately via Maya · HR Agent</span>
                    </label>
                    @else
                    <span class="text-[12px] text-[#6b7280]">Your ticket will be routed directly to Ajath Client Support.</span>
                    @endif

                    <button type="submit"
                            class="px-5 py-2 rounded-full bg-[#199849] hover:bg-[#147c3b] text-white text-[13px] font-bold cursor-pointer transition-colors">
                        Create Ticket
                    </button>
                </div>
            </form>
        </div>

        <!-- Filter Tabs & Search Bar -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pt-1">
            <div class="flex flex-wrap items-center gap-1.5 text-[12.5px] font-semibold">
                <a href="{{ route('tickets.index') }}"
                   class="px-3 py-1.5 rounded-full border transition-colors {{ $statusFilter === 'ALL' && $ackFilter === 'all' && $assigneeFilter === 'all' ? 'bg-[#1d2d35] text-white border-[#1d2d35]' : 'bg-white text-[#1d2d35] border-[#d4d0c8] hover:border-[#1b74d8]' }}">
                    All ({{ $stats['total'] }})
                </a>
                <a href="{{ route('tickets.index', ['status' => 'OPEN']) }}"
                   class="px-3 py-1.5 rounded-full border transition-colors {{ $statusFilter === 'OPEN' && $assigneeFilter === 'all' ? 'bg-[#f26b4e] text-white border-[#f26b4e]' : 'bg-white text-[#1d2d35] border-[#d4d0c8] hover:border-[#f26b4e]' }}">
                    Open ({{ $stats['open'] }})
                </a>
                <a href="{{ route('tickets.index', ['status' => 'CLOSED']) }}"
                   class="px-3 py-1.5 rounded-full border transition-colors {{ $statusFilter === 'CLOSED' ? 'bg-[#199849] text-white border-[#199849]' : 'bg-white text-[#1d2d35] border-[#d4d0c8] hover:border-[#199849]' }}">
                    Closed ({{ $stats['closed'] }})
                </a>
                <a href="{{ route('tickets.index', ['ack' => 'acked']) }}"
                   class="px-3 py-1.5 rounded-full border transition-colors {{ $ackFilter === 'acked' ? 'bg-[#9333ea] text-white border-[#9333ea]' : 'bg-white text-[#1d2d35] border-[#d4d0c8] hover:border-[#9333ea]' }}">
                    {{ !empty($isClient) ? 'Acknowledged' : 'HR Ack' }} ({{ $stats['hr_acknowledged'] }})
                </a>
                <a href="{{ route('tickets.index', ['assignee' => 'me']) }}"
                   class="px-3 py-1.5 rounded-full border transition-colors {{ $assigneeFilter === 'me' ? 'bg-[#1b74d8] text-white border-[#1b74d8]' : 'bg-white text-[#1d2d35] border-[#d4d0c8] hover:border-[#1b74d8]' }}">
                    Assigned to Me ({{ $stats['assigned_to_me'] }})
                </a>
            </div>

            <form method="GET" action="{{ route('tickets.index') }}" class="flex flex-wrap items-center gap-2">
                @if($statusFilter !== 'ALL')
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
                <select name="department" onchange="this.form.submit()"
                        class="h-[34px] px-2.5 rounded-[6px] border border-[#d4d0c8] bg-white text-[12.5px] text-[#1d2d35]">
                    <option value="all">All Departments</option>
                    @foreach($mayaAgents as $ag)
                        <option value="{{ $ag['slug'] }}" {{ $deptFilter === $ag['slug'] ? 'selected' : '' }}>{{ $ag['name'] }}</option>
                    @endforeach
                </select>
                <input type="text" name="q" value="{{ $search }}" placeholder="Search #TKT or subject..."
                       class="h-[34px] px-3 rounded-[6px] border border-[#d4d0c8] bg-white text-[12.5px] text-[#1d2d35] w-[190px] focus:outline-none focus:border-[#1b74d8]">
                <button type="submit" class="h-[34px] px-3 rounded-[6px] bg-[#1b74d8] hover:bg-[#1458a6] text-white text-[12px] font-semibold cursor-pointer">
                    Filter
                </button>
            </form>
        </div>

        <!-- Tickets List -->
        <div class="space-y-3">
            @forelse($tickets as $t)
                @php
                    $deptMeta = $agentMap[$t->department] ?? ['name' => ucfirst(str_replace('-', ' ', $t->department)), 'color' => '#64748b'];
                    $pBadge = $priorityBadge[$t->priority] ?? 'bg-[#64748b] text-white';
                @endphp
                <div class="rounded-[10px] p-4 sm:p-5 border border-[#e5e2dc] bg-[#f8fafc] space-y-3">
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-3">
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <!-- Top Badges Row -->
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-mono text-[11.5px] font-extrabold px-2 py-0.5 rounded bg-white border border-[#d4d0c8] text-[#1d2d35]">
                                    {{ $t->ticket_number }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10.5px] font-extrabold uppercase tracking-wide {{ $t->status === 'OPEN' ? 'bg-[#f26b4e] text-white' : 'bg-[#199849] text-white' }}">
                                    {{ $t->status }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold uppercase {{ $pBadge }}">
                                    {{ $t->priority }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10.5px] font-bold text-white"
                                      style="background-color: {{ $deptMeta['color'] ?? '#64748b' }}">
                                    {{ $deptMeta['name'] }}
                                </span>
                                @if($t->hr_acknowledged)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-[#9333ea] text-white inline-flex items-center gap-1">
                                        <span>✓ {{ !empty($isClient) ? 'Acknowledged' : 'HR Acknowledged' }}</span>
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-white border border-[#d4d0c8] text-[#6b7280]">
                                        {{ !empty($isClient) ? 'Pending Review' : 'Pending HR Ack' }}
                                    </span>
                                @endif
                            </div>

                            <!-- Subject & Description -->
                            <h3 class="text-[15.5px] font-extrabold text-[#1d2d35] leading-snug">
                                {{ $t->subject }}
                            </h3>
                            @if($t->description)
                                <div class="text-[13px] text-[#5c6570] leading-relaxed">{!! \App\Support\RichText::render($t->description) !!}</div>
                            @endif

                            <!-- Meta Info -->
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[12px] text-[#6b7280] pt-0.5">
                                <span>Raised by <strong class="text-[#1d2d35]">{{ $t->creator ? $t->creator->name : 'Unknown' }}</strong> · {{ $t->created_at->diffForHumans() }}</span>
                                <span>Assigned to: <strong class="text-[#1d2d35]">{{ $t->assignee ? $t->assignee->name : 'Unassigned' }}</strong></span>
                                @if($t->project)
                                    <span>Project: <a href="{{ route('projects.show', $t->project->id) }}" class="text-[#1b6ac9] hover:underline font-semibold">{{ $t->project->name }}</a></span>
                                @endif
                                @if($t->status === 'CLOSED' && $t->closed_at)
                                    <span>Closed {{ $t->closed_at->diffForHumans() }}@if($t->closer) by {{ $t->closer->name }}@endif</span>
                                @endif
                            </div>

                            <!-- Maya HR Acknowledgement Banner -->
                            @if($t->hr_acknowledged)
                                <div class="mt-2 p-2.5 rounded-[8px] bg-white border border-[#d4d0c8] flex items-start gap-2.5 text-[12px]">
                                    <img src="{{ asset('images/maya-avatar.jpg') }}" alt="Maya HR" class="w-6 h-6 rounded-full object-cover shrink-0 mt-0.5 border border-[#f26b4e]">
                                    <div class="min-w-0">
                                        <div class="font-bold text-[#1d2d35]">
                                            {{ $t->hr_acknowledged_by ?: 'Maya · HR Agent' }}
                                            @if($t->hr_acknowledged_at)
                                                <span class="font-normal text-[#6b7280]">· {{ $t->hr_acknowledged_at->diffForHumans() }}</span>
                                            @endif
                                        </div>
                                        <div class="text-[#5c6570] mt-0.5 whitespace-pre-line">{{ $t->hr_acknowledgement_note }}</div>
                                    </div>
                                </div>
                            @endif

                            @if($t->resolution_note)
                                <div class="mt-1.5 text-[12px] text-[#5c6570] whitespace-pre-line">
                                    <strong class="text-[#1d2d35]">Resolution:</strong> {{ $t->resolution_note }}
                                </div>
                            @endif
                        </div>

                        <!-- Right Action Controls: Assign, Acknowledge by HR Agent, Open/Close, Delete -->
                        <div class="flex flex-col sm:flex-row md:flex-col items-stretch sm:items-center md:items-end gap-2 shrink-0 md:min-w-[210px]">
                            @if(!$isClient)
                            <!-- Inline Assign Dropdown -->
                            <form action="{{ route('tickets.assign', $t->id) }}" method="POST" class="flex items-center gap-1.5 w-full">
                                @csrf
                                <select name="assigned_to"
                                        onchange="this.form.submit()"
                                        title="Assign ticket to team member"
                                        class="flex-1 h-[32px] px-2 rounded-[6px] border border-[#d4d0c8] bg-white text-[12px] text-[#1d2d35] focus:outline-none focus:border-[#1b74d8]">
                                    <option value="">Assign to...</option>
                                    @foreach($teamMembers as $tm)
                                        <option value="{{ $tm->id }}" {{ (int) $t->assigned_to === (int) $tm->id ? 'selected' : '' }}>
                                            {{ $tm->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>

                            <!-- Acknowledge by Maya HR Agent -->
                            @if(!$t->hr_acknowledged)
                                <form action="{{ route('tickets.acknowledge_hr', $t->id) }}" method="POST" class="w-full">
                                    @csrf
                                    <button type="submit"
                                            class="w-full py-1.5 px-3 rounded-[6px] bg-[#9333ea] hover:bg-[#7e22ce] text-white text-[12px] font-bold cursor-pointer transition-colors inline-flex items-center justify-center gap-1.5">
                                        <img src="{{ asset('images/maya-avatar.jpg') }}" alt="Maya" class="w-4 h-4 rounded-full object-cover">
                                        <span>Acknowledge (HR Agent)</span>
                                    </button>
                                </form>
                            @endif
                            @endif

                            <!-- Close / Reopen + Delete Row -->
                            <div class="flex items-center gap-1.5 w-full">
                                @if($t->status === 'OPEN')
                                    <form action="{{ route('tickets.close', $t->id) }}" method="POST" class="flex-1">
                                        @csrf
                                        <button type="submit"
                                                class="w-full py-1.5 px-3 rounded-[6px] bg-[#199849] hover:bg-[#147c3b] text-white text-[12px] font-bold cursor-pointer transition-colors">
                                            ✓ Close Ticket
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('tickets.reopen', $t->id) }}" method="POST" class="flex-1">
                                        @csrf
                                        <button type="submit"
                                                class="w-full py-1.5 px-3 rounded-[6px] bg-[#1b74d8] hover:bg-[#1458a6] text-white text-[12px] font-bold cursor-pointer transition-colors">
                                            ↺ Reopen Ticket
                                        </button>
                                    </form>
                                @endif

                                @if($isFullAccess || (int) $t->created_by === (int) Auth::id())
                                    <form action="{{ route('tickets.destroy', $t->id) }}" method="POST"
                                          onsubmit="return confirm('Delete ticket {{ $t->ticket_number }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                title="Delete ticket"
                                                class="py-1.5 px-2.5 rounded-[6px] bg-white border border-[#d4d0c8] hover:border-[#dc2626] text-[#dc2626] text-[12px] font-bold cursor-pointer transition-colors">
                                            ✕
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-[10px] p-10 border border-dashed border-[#d4d0c8] bg-[#f8fafc] text-center space-y-2.5">
                    <div class="text-[16px] font-bold text-[#1d2d35]">No tickets match this view yet</div>
                    <p class="text-[13px] text-[#6b7280]">{{ !empty($isClient) ? 'Create a Client Support ticket above, or ask Maya Support directly from chat.' : 'Create your first HR or Client Support ticket above, or ask Maya to raise one directly from chat.' }}</p>
                    <button type="button" @click="createOpen = true"
                            class="mt-1 px-4 py-2 rounded-full bg-[#199849] hover:bg-[#147c3b] text-white text-[13px] font-bold cursor-pointer">
                        + Create Ticket
                    </button>
                </div>
            @endforelse
        </div>

    </div>
</div>
@endsection
