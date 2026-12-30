@extends('layouts.app')

@section('title', 'CRM Activity & Billing Approvals')

@section('content')
@php
    $summary = $crmData['summary'] ?? [];
    $approvals = $crmData['approvals'] ?? [];
    $invoices = $crmData['invoices'] ?? [];
    $quotes = $crmData['quotes'] ?? [];
    $syncedLeads = $crmData['synced_leads'] ?? [];
    $auditLogs = $crmData['audit_logs'] ?? [];
    $fmtInr = fn ($v) => '₹ ' . number_format((float) $v, 2);
@endphp

<div class="max-w-[1160px] mx-auto pb-24 px-4 sm:px-6 font-sans text-[#1d2d35]" x-data="{ tab: 'approvals' }">
    <div class="bg-white rounded-[12px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] p-6 sm:p-9">
        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-[#e5e2dc]">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full bg-[#fef3c7] text-[#92400e] text-[11px] font-bold uppercase tracking-wide">Admin Only</span>
                    <span class="px-2.5 py-0.5 rounded-full {{ $crmError ? 'bg-[#fef2f2] text-[#b91c1c]' : 'bg-[#dcfce7] text-[#166534]' }} text-[11px] font-bold">
                        {{ $crmError ? 'Offline / Error' : 'Live from crm.ajath.com' }}
                    </span>
                </div>
                <h1 class="text-[26px] sm:text-[30px] font-extrabold tracking-[-0.025em] leading-tight">
                    CRM Activity &amp; Billing Approvals
                </h1>
                <p class="text-[14px] text-[#6d6a65] mt-1">
                    Track who approved invoice &amp; quote generation, inspect live CRM activity logs, and view synced leads for <strong>{{ $org->name }}</strong>.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('crm.activity') }}" class="px-3.5 py-2 rounded-[7px] border border-[#d8d4cc] bg-white hover:bg-[#f8f7f4] text-[13px] font-semibold">
                    ↻ Refresh Live
                </a>
                <a href="{{ $crmUrl }}/approvals" target="_blank" rel="noopener" class="px-3.5 py-2 rounded-[7px] bg-[#1b6ac9] hover:bg-[#1557a8] text-white text-[13px] font-bold">
                    Open CRM Approvals ↗
                </a>
            </div>
        </div>

        @if($crmError)
            <div class="mt-5 p-3.5 rounded-[8px] bg-[#fef2f2] border border-[#fecaca] text-[#991b1b] text-[13.5px]">
                <strong>CRM Feed Error:</strong> {{ $crmError }}
            </div>
        @endif

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 mt-6">
            <div class="rounded-[10px] border border-[#e5e2dc] bg-[#fbfaf8] p-4">
                <div class="text-[11px] uppercase font-bold tracking-wider text-[#6d6a65]">Synced CRM Projects</div>
                <div class="text-[26px] font-extrabold text-[#1b6ac9] mt-1">{{ $workspaceProjects->count() }}</div>
                <div class="text-[12px] text-[#6d6a65]">{{ (int) ($summary['synced_leads_count'] ?? 0) }} linked leads in CRM</div>
            </div>
            <div class="rounded-[10px] border border-[#e5e2dc] bg-[#fbfaf8] p-4">
                <div class="text-[11px] uppercase font-bold tracking-wider text-[#6d6a65]">Pending Approvals</div>
                <div class="text-[26px] font-extrabold text-[#d97706] mt-1">{{ (int) ($summary['pending_approvals_count'] ?? 0) }}</div>
                <div class="text-[12px] text-[#6d6a65]">Awaiting admin decision</div>
            </div>
            <div class="rounded-[10px] border border-[#e5e2dc] bg-[#fbfaf8] p-4">
                <div class="text-[11px] uppercase font-bold tracking-wider text-[#6d6a65]">Approved Invoices/Quotes</div>
                <div class="text-[26px] font-extrabold text-[#15803d] mt-1">{{ (int) ($summary['approved_approvals_count'] ?? 0) }}</div>
                <div class="text-[12px] text-[#6d6a65]">{{ $fmtInr($summary['total_approved_billing'] ?? 0) }} approved</div>
            </div>
            <div class="rounded-[10px] border border-[#e5e2dc] bg-[#fbfaf8] p-4">
                <div class="text-[11px] uppercase font-bold tracking-wider text-[#6d6a65]">CRM Collected Revenue</div>
                <div class="text-[24px] font-extrabold text-[#1d2d35] mt-1">{{ $fmtInr($summary['total_paid_revenue'] ?? 0) }}</div>
                <div class="text-[12px] text-[#6d6a65]">Outstanding: {{ $fmtInr($summary['total_outstanding'] ?? 0) }}</div>
            </div>
        </div>

        {{-- Section Tabs --}}
        <div class="flex flex-wrap gap-2 mt-7 pb-3 border-b border-[#e5e2dc]">
            <button type="button" @click="tab = 'approvals'" :class="tab === 'approvals' ? 'bg-[#1d2d35] text-white' : 'bg-[#f4f2ee] text-[#1d2d35] hover:bg-[#e8e4dc]'" class="px-4 py-1.5 rounded-full text-[13px] font-bold cursor-pointer">
                Approvals &amp; Who Approved ({{ count($approvals) }})
            </button>
            <button type="button" @click="tab = 'billing'" :class="tab === 'billing' ? 'bg-[#1d2d35] text-white' : 'bg-[#f4f2ee] text-[#1d2d35] hover:bg-[#e8e4dc]'" class="px-4 py-1.5 rounded-full text-[13px] font-bold cursor-pointer">
                Invoices &amp; Quotes ({{ count($invoices) + count($quotes) }})
            </button>
            <button type="button" @click="tab = 'leads'" :class="tab === 'leads' ? 'bg-[#1d2d35] text-white' : 'bg-[#f4f2ee] text-[#1d2d35] hover:bg-[#e8e4dc]'" class="px-4 py-1.5 rounded-full text-[13px] font-bold cursor-pointer">
                Synced Leads &amp; Projects ({{ $workspaceProjects->count() }})
            </button>
            <button type="button" @click="tab = 'logs'" :class="tab === 'logs' ? 'bg-[#1d2d35] text-white' : 'bg-[#f4f2ee] text-[#1d2d35] hover:bg-[#e8e4dc]'" class="px-4 py-1.5 rounded-full text-[13px] font-bold cursor-pointer">
                CRM Audit Activity ({{ count($auditLogs) }})
            </button>
        </div>

        {{-- 1. Approvals Table (Who approved invoice/quote generation) --}}
        <div x-show="tab === 'approvals'" class="mt-5 overflow-x-auto">
            <table class="w-full text-left border-collapse text-[13px]">
                <thead>
                    <tr class="border-b-2 border-[#e5e2dc] text-[11.5px] uppercase text-[#6d6a65]">
                        <th class="py-2.5 pr-3">Request</th>
                        <th class="py-2.5 pr-3">Type</th>
                        <th class="py-2.5 pr-3 text-right">Amount</th>
                        <th class="py-2.5 pr-3">Requested By</th>
                        <th class="py-2.5 pr-3">Approved / Decided By</th>
                        <th class="py-2.5 pr-3">Status</th>
                        <th class="py-2.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f0ede7]">
                    @forelse($approvals as $a)
                        <tr>
                            <td class="py-3 pr-3 font-semibold">
                                {{ $a['title'] }}
                                @if(!empty($a['comments']))
                                    <div class="text-[11.5px] font-normal text-[#6d6a65] mt-0.5">{{ $a['comments'] }}</div>
                                @endif
                            </td>
                            <td class="py-3 pr-3"><span class="px-2 py-0.5 rounded bg-[#eff6ff] text-[#1d4ed8] text-[11px] font-bold uppercase">{{ $a['module'] }}</span></td>
                            <td class="py-3 pr-3 text-right font-bold whitespace-nowrap">{{ $fmtInr($a['amount']) }}</td>
                            <td class="py-3 pr-3">
                                <div class="font-medium">{{ $a['requested_by'] ?: '—' }}</div>
                                <div class="text-[11px] text-[#6d6a65]">{{ $a['requested_by_email'] ?? '' }}</div>
                            </td>
                            <td class="py-3 pr-3">
                                @if(!empty($a['approved_by']))
                                    <div class="font-bold text-[#15803d]">{{ $a['approved_by'] }}</div>
                                    <div class="text-[11px] text-[#6d6a65]">{{ $a['approved_by_email'] ?? '' }} @if(!empty($a['decided_at'])) &middot; {{ \Carbon\Carbon::parse($a['decided_at'])->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} @endif</div>
                                @else
                                    <span class="text-[#9ca3af]">Pending decision</span>
                                @endif
                            </td>
                            <td class="py-3 pr-3">
                                @php $st = strtolower((string) ($a['status'] ?? 'pending')); @endphp
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $st === 'approved' ? 'bg-[#dcfce7] text-[#166534]' : ($st === 'rejected' ? 'bg-[#fef2f2] text-[#b91c1c]' : 'bg-[#fef3c7] text-[#92400e]') }}">
                                    {{ ucfirst($st) }}
                                </span>
                            </td>
                            <td class="py-3 text-right whitespace-nowrap">
                                <a href="{{ $a['crm_url'] }}" target="_blank" rel="noopener" class="text-[#1b6ac9] font-semibold hover:underline">Open ↗</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-[#6d6a65]">No invoice or quote approval requests recorded yet in CRM.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- 2. Invoices & Quotes Table --}}
        <div x-show="tab === 'billing'" x-cloak class="mt-5 space-y-6">
            <div>
                <h2 class="text-[16px] font-extrabold mb-3">Recent Invoices</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-[13px]">
                        <thead>
                            <tr class="border-b-2 border-[#e5e2dc] text-[11.5px] uppercase text-[#6d6a65]">
                                <th class="py-2 pr-3">Invoice #</th>
                                <th class="py-2 pr-3">Client / Subject</th>
                                <th class="py-2 pr-3">Owner</th>
                                <th class="py-2 pr-3">Approved By</th>
                                <th class="py-2 pr-3 text-right">Total</th>
                                <th class="py-2 pr-3 text-right">Balance</th>
                                <th class="py-2 pr-3">Status</th>
                                <th class="py-2 text-right">CRM</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#f0ede7]">
                            @forelse($invoices as $inv)
                                <tr>
                                    <td class="py-2.5 pr-3 font-mono font-bold whitespace-nowrap">{{ $inv['invoice_number'] }}</td>
                                    <td class="py-2.5 pr-3"><div class="font-semibold">{{ $inv['account_name'] ?: 'Customer' }}</div><div class="text-[11.5px] text-[#6d6a65]">{{ $inv['subject'] }}</div></td>
                                    <td class="py-2.5 pr-3">{{ $inv['owner_name'] ?: '—' }}</td>
                                    <td class="py-2.5 pr-3 font-semibold text-[#15803d]">{{ $inv['approved_by'] ?: '—' }}</td>
                                    <td class="py-2.5 pr-3 text-right font-semibold whitespace-nowrap">{{ $fmtInr($inv['grand_total']) }}</td>
                                    <td class="py-2.5 pr-3 text-right whitespace-nowrap">{{ $fmtInr($inv['balance_due']) }}</td>
                                    <td class="py-2.5 pr-3"><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#f3f4f6] text-[#374151]">{{ ucwords(str_replace('_', ' ', $inv['status'])) }}</span></td>
                                    <td class="py-2.5 text-right"><a href="{{ $inv['crm_url'] }}" target="_blank" rel="noopener" class="text-[#1b6ac9] font-semibold hover:underline">Open ↗</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="py-6 text-center text-[#6d6a65]">No invoices found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <h2 class="text-[16px] font-extrabold mb-3">Recent Quotes</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-[13px]">
                        <thead>
                            <tr class="border-b-2 border-[#e5e2dc] text-[11.5px] uppercase text-[#6d6a65]">
                                <th class="py-2 pr-3">Quote #</th>
                                <th class="py-2 pr-3">Client / Subject</th>
                                <th class="py-2 pr-3">Owner</th>
                                <th class="py-2 pr-3">Approved By</th>
                                <th class="py-2 pr-3 text-right">Total</th>
                                <th class="py-2 pr-3">Status</th>
                                <th class="py-2 text-right">CRM</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#f0ede7]">
                            @forelse($quotes as $q)
                                <tr>
                                    <td class="py-2.5 pr-3 font-mono font-bold whitespace-nowrap">{{ $q['quote_number'] }}</td>
                                    <td class="py-2.5 pr-3"><div class="font-semibold">{{ $q['account_name'] ?: 'Customer' }}</div><div class="text-[11.5px] text-[#6d6a65]">{{ $q['subject'] }}</div></td>
                                    <td class="py-2.5 pr-3">{{ $q['owner_name'] ?: '—' }}</td>
                                    <td class="py-2.5 pr-3 font-semibold text-[#15803d]">
                                        {{ $q['approved_by'] ?: '—' }}
                                        @if(!empty($q['approved_at']))<div class="text-[11px] font-normal text-[#6d6a65]">{{ \Carbon\Carbon::parse($q['approved_at'])->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</div>@endif
                                    </td>
                                    <td class="py-2.5 pr-3 text-right font-semibold whitespace-nowrap">{{ $fmtInr($q['grand_total']) }}</td>
                                    <td class="py-2.5 pr-3"><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#f3f4f6] text-[#374151]">{{ ucwords(str_replace('_', ' ', $q['status'])) }}</span></td>
                                    <td class="py-2.5 text-right"><a href="{{ $q['crm_url'] }}" target="_blank" rel="noopener" class="text-[#1b6ac9] font-semibold hover:underline">Open ↗</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-6 text-center text-[#6d6a65]">No quotes found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- 3. Synced Leads & Workspace Projects --}}
        <div x-show="tab === 'leads'" x-cloak class="mt-5 overflow-x-auto">
            <table class="w-full text-left border-collapse text-[13px]">
                <thead>
                    <tr class="border-b-2 border-[#e5e2dc] text-[11.5px] uppercase text-[#6d6a65]">
                        <th class="py-2.5 pr-3">Workspace Project</th>
                        <th class="py-2.5 pr-3">Client / Company</th>
                        <th class="py-2.5 pr-3">CRM Lead UUID</th>
                        <th class="py-2.5 pr-3">Created</th>
                        <th class="py-2.5 text-right">Links</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f0ede7]">
                    @forelse($workspaceProjects as $proj)
                        @php $pData = is_array($proj->crm_payload) ? $proj->crm_payload : []; @endphp
                        <tr>
                            <td class="py-3 pr-3 font-bold">{{ $proj->name }} <span class="text-[#6d6a65] font-normal">#{{ $proj->id }}</span></td>
                            <td class="py-3 pr-3"><div>{{ $pData['client_name'] ?? $proj->client_subtitle ?? '—' }}</div><div class="text-[11.5px] text-[#6d6a65]">{{ $pData['client_company'] ?? '' }} @if(!empty($pData['client_email'])) &middot; {{ $pData['client_email'] }} @endif</div></td>
                            <td class="py-3 pr-3 font-mono text-[11.5px] text-[#6d6a65]">{{ $proj->crm_lead_uuid }}</td>
                            <td class="py-3 pr-3 text-[#6d6a65]">{{ $proj->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                            <td class="py-3 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('projects.show', $proj->slug ?: $proj->id) }}" class="text-[#199849] font-semibold hover:underline">Project</a>
                                @if(!empty($pData['lead_url']))
                                    <a href="{{ $pData['lead_url'] }}" target="_blank" rel="noopener" class="text-[#1b6ac9] font-semibold hover:underline">CRM Lead ↗</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-[#6d6a65]">No projects synced from Ajath CRM yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- 4. CRM Audit Activity --}}
        <div x-show="tab === 'logs'" x-cloak class="mt-5 overflow-x-auto">
            <table class="w-full text-left border-collapse text-[13px]">
                <thead>
                    <tr class="border-b-2 border-[#e5e2dc] text-[11.5px] uppercase text-[#6d6a65]">
                        <th class="py-2.5 pr-3">Time (IST)</th>
                        <th class="py-2.5 pr-3">User</th>
                        <th class="py-2.5 pr-3">Action</th>
                        <th class="py-2.5 pr-3">Description</th>
                        <th class="py-2.5 text-right">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f0ede7]">
                    @forelse($auditLogs as $log)
                        <tr>
                            <td class="py-2.5 pr-3 text-[12px] text-[#6d6a65] whitespace-nowrap">{{ !empty($log['created_at']) ? \Carbon\Carbon::parse($log['created_at'])->timezone('Asia/Kolkata')->format('d M Y, h:i A') : '—' }}</td>
                            <td class="py-2.5 pr-3"><div class="font-medium">{{ $log['user_name'] }}</div><div class="text-[11px] text-[#6d6a65]">{{ $log['user_email'] ?? '' }}</div></td>
                            <td class="py-2.5 pr-3"><code class="text-[11.5px] bg-[#f4f2ee] px-1.5 py-0.5 rounded">{{ $log['action'] }}</code></td>
                            <td class="py-2.5 pr-3">{{ $log['description'] }}</td>
                            <td class="py-2.5 text-right font-mono text-[11.5px] text-[#6d6a65]">{{ $log['ip_address'] ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-[#6d6a65]">No audit logs available.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
