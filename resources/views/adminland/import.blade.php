@extends('layouts.app')

@section('title', 'Import & Export - Ajath Workspace')

@section('content')
<div x-data="{ tab: '{{ request()->query('tab', 'delta') }}' }" class="max-w-4xl mx-auto space-y-6">

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-bold">
            {{ session('error') }}
        </div>
    @endif

    <!-- Header & Breadcrumbs -->
    <div class="space-y-1">
        <a href="{{ route('adminland.index') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-700 flex items-center gap-1">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Back to Adminland
        </a>
        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 flex items-center gap-2.5">
            <i data-lucide="arrow-down-to-dot" class="w-7 h-7 text-amber-500"></i>
            <span>Import, Sync &amp; Export Basecamp Data</span>
        </h1>
        <p class="text-xs text-slate-500">Safely sync missing Basecamp #4135299 delta records or import/export full archives for {{ $org->name }}.</p>
    </div>

    <!-- Tabs Navigation -->
    <style>
        .bc-delta-callout { background-color: #ecfdf5; border-color: #a7f3d0; color: #1d2d35; }
        html.bc-theme-dark .bc-delta-callout { background-color: #163026 !important; border-color: #285745 !important; color: #e2f5ec !important; }
        html.bc-theme-dark .bc-delta-callout code { background-color: rgba(0,0,0,0.25); color: #86efac; }
    </style>
    <div class="flex flex-wrap items-center gap-1.5 border-b border-slate-200">
        <button @click="tab = 'delta'" :class="tab === 'delta' ? 'border-emerald-600 text-emerald-700 font-black' : 'border-transparent text-slate-500 hover:text-slate-800 font-semibold'" class="px-3.5 py-2.5 border-b-2 text-xs flex items-center gap-1.5 transition-all cursor-pointer whitespace-nowrap">
            <i data-lucide="sparkles" class="w-4 h-4"></i>
            <span>Basecamp #4135299 Delta Sync</span>
        </button>

        <button @click="tab = 'zip'" :class="tab === 'zip' ? 'border-amber-500 text-amber-600 font-black' : 'border-transparent text-slate-500 hover:text-slate-800 font-semibold'" class="px-3.5 py-2.5 border-b-2 text-xs flex items-center gap-1.5 transition-all cursor-pointer whitespace-nowrap">
            <i data-lucide="file-archive" class="w-4 h-4"></i>
            <span>Upload Basecamp ZIP</span>
        </button>

        <button @click="tab = 'api'" :class="tab === 'api' ? 'border-amber-500 text-amber-600 font-black' : 'border-transparent text-slate-500 hover:text-slate-800 font-semibold'" class="px-3.5 py-2.5 border-b-2 text-xs flex items-center gap-1.5 transition-all cursor-pointer whitespace-nowrap">
            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
            <span>Direct API Sync (#4135299)</span>
        </button>

        <button @click="tab = 'export'" :class="tab === 'export' ? 'border-amber-500 text-amber-600 font-black' : 'border-transparent text-slate-500 hover:text-slate-800 font-semibold'" class="px-3.5 py-2.5 border-b-2 text-xs flex items-center gap-1.5 transition-all cursor-pointer whitespace-nowrap">
            <i data-lucide="download" class="w-4 h-4"></i>
            <span>Export Backup (.zip)</span>
        </button>
    </div>

    <!-- Tab 0: Safe Idempotent Delta Sync -->
    <div x-show="tab === 'delta'" class="space-y-6">
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-xs space-y-5">
            <div class="space-y-2">
                <h2 class="text-base font-black text-slate-900">Incremental Delta Sync from Basecamp #4135299 (Safe &amp; Idempotent)</h2>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Restores all missing data captured from <strong>https://app.basecamp.com/4135299/</strong> while strictly preserving all live Workspace-only posts (e.g., Dec 8 HQ worklogs and Workspace-native projects). Safe to run multiple times without creating duplicates.
                </p>
            </div>

            <ul class="bc-delta-callout text-xs space-y-1.5 border rounded-2xl p-4 list-disc list-inside">
                <li><strong>HQ Message Board</strong>: imports all missing Oct 30 &ndash; Dec 5, 2026 worklogs with exact original authors &amp; UTC timestamps.</li>
                <li><strong>Tender</strong>: adds folder <code>GEM/2026/B/8256474</code> (5 PDFs), all 12 Chat messages, custom tool name <em>Chat</em>, and cleans duplicate tasks.</li>
                <li><strong>Veggie- Pro</strong>: adds Campfire message, active &amp; paused Check-ins, fixes message authors, and enables 3 Message Boards.</li>
                <li><strong>Ajath Management - 2026</strong>: adds missing Jan 22 &amp; Jan 23 comments on Daily Scrum MoM and enables both Card Tables.</li>
                <li><strong>Directory &amp; People</strong>: syncs archived status/real archive dates (incl. Audit Team, Medivarsity, MonumentsApp) and all 78 active people across 43 companies.</li>
            </ul>

            <form action="{{ route('adminland.sync.delta') }}" method="POST" class="flex items-center justify-between pt-2">
                @csrf
                <span class="text-[11px] text-slate-400">CLI equivalent: <code>php artisan basecamp:sync-delta</code></span>
                <button type="submit" class="px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-2xl text-xs shadow-sm transition-all flex items-center gap-2 cursor-pointer">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Run Safe Delta Sync Now</span>
                </button>
            </form>
        </div>

        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-xs space-y-4">
            <div class="space-y-1">
                <h2 class="text-base font-black text-slate-900">Full Basecamp JSON Batch Sync (HTML Bodies, Comments, Tasks &amp; Docs)</h2>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Upload a Basecamp JSON/Gzip batch (<code>.json</code> or <code>.json.gz</code>) to safely backfill complete non-truncated HTML message bodies, discussion comments, to-do notes, check-in answers, docs, and schedule events without overwriting Workspace-native items.
                </p>
            </div>
            <form action="{{ route('adminland.sync.json') }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center justify-between gap-3 pt-1">
                @csrf
                <input type="file" name="sync_file" accept=".json,.gz,application/json,application/gzip" required class="text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 file:cursor-pointer cursor-pointer">
                <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-2xl text-xs shadow-sm transition-all cursor-pointer">
                    Sync JSON Batch
                </button>
            </form>
        </div>
    </div>

    <!-- Tab 1: ZIP Upload -->
    <div x-show="tab === 'zip'" class="space-y-6">
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-xs space-y-6">
            <div class="space-y-2">
                <h2 class="text-base font-black text-slate-900">Upload your Basecamp Export File</h2>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Basecamp allows you to export all your company's data into a single downloadable ZIP archive. Once uploaded here, the importer will parse every live project, archived project, to-do list, task, message board discussion, document, and team member.
                </p>
            </div>

            <!-- How to get export from Basecamp -->
            <div class="p-4 bg-amber-50/60 rounded-2xl border border-amber-200/60 space-y-2 text-xs text-amber-900">
                <p class="font-bold flex items-center gap-1.5">
                    <i data-lucide="info" class="w-4 h-4 text-amber-600"></i>
                    <span>How to get the ZIP export file from Basecamp:</span>
                </p>
                <ol class="list-decimal list-inside space-y-1 pl-1 text-[11px] text-amber-800 font-medium">
                    <li>Log into your Basecamp account at <a href="https://app.basecamp.com/4135299/" target="_blank" class="underline font-bold">https://app.basecamp.com/4135299/</a>.</li>
                    <li>Click on <strong>Adminland</strong> on the home dashboard.</li>
                    <li>Under the <strong>Export</strong> section, click <strong>"Export your data"</strong>.</li>
                    <li>Basecamp will generate your archive and email you a download link for the <strong>.zip</strong> file.</li>
                    <li>Upload that <strong>.zip</strong> file below.</li>
                </ol>
            </div>

            <!-- Upload Form -->
            <form action="{{ route('adminland.import.zip') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                <div class="border-2 border-dashed border-slate-300 hover:border-amber-400 rounded-2xl p-8 text-center bg-slate-50/50 hover:bg-amber-50/20 transition-all cursor-pointer">
                    <input type="file" name="zip_file" accept=".zip" required class="block w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-500 file:text-white hover:file:bg-amber-600 file:cursor-pointer cursor-pointer">
                    <p class="text-[11px] text-slate-400 mt-2">Upload the full Basecamp export ZIP archive (up to 100MB)</p>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <span class="text-[11px] text-slate-400">All data will be safely mapped to {{ $org->name }}</span>
                    <button type="submit" class="px-6 py-3 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-2xl text-xs shadow-sm transition-all flex items-center gap-2">
                        <i data-lucide="upload" class="w-4 h-4"></i>
                        <span>Start Basecamp ZIP Import</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tab 2: API Direct Sync -->
    <div x-show="tab === 'api'" x-cloak class="space-y-6">
        <!-- Official Basecamp OAuth 2.0 Integration -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-xs space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1.5">
                    <h2 class="text-base font-black text-slate-900">Official Basecamp OAuth 2.0 Sync (All 171 Projects)</h2>
                    <p class="text-xs text-slate-600 leading-relaxed max-w-2xl">
                        Connect directly to the official Basecamp 4 REST API via 37signals OAuth 2.0 to pull complete HTML message bodies, comments, to-dos, documents, check-ins, schedules, and Campfire history while preserving all Workspace-native records.
                    </p>
                </div>
                @if(!empty($oauthCfg['is_connected']))
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Connected{{ !empty($oauthCfg['connected_as']) ? ': ' . $oauthCfg['connected_as'] : '' }}
                    </span>
                @endif
            </div>

            <div class="p-4 bg-blue-50/70 rounded-2xl border border-blue-200/70 space-y-1.5 text-xs text-blue-950">
                <p class="font-bold">1. Register an OAuth Integration in Basecamp Launchpad:</p>
                <p class="text-[11px] text-blue-900">
                    Open <a href="https://launchpad.37signals.com/integrations" target="_blank" rel="noopener noreferrer" class="underline font-bold">https://launchpad.37signals.com/integrations</a>, click <strong>Register another application</strong>, enable <strong>Basecamp 4</strong>, and set the <strong>Redirect URI</strong> to:
                </p>
                <code class="block px-3 py-2 rounded-xl bg-white border border-blue-200 text-[11px] font-mono text-slate-800 select-all break-all">{{ $oauthCfg['redirect_uri'] ?? url('/adminland/import/basecamp/oauth/callback') }}</code>
            </div>

            <form action="{{ route('adminland.basecamp.oauth.save') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Basecamp Account ID *</label>
                        <input type="text" name="account_id" value="{{ $oauthCfg['account_id'] ?? '4135299' }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">OAuth Client ID *</label>
                        <input type="text" name="client_id" value="{{ $oauthCfg['client_id'] ?? '' }}" required placeholder="Paste Client ID" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">OAuth Client Secret {{ !empty($oauthCfg['has_secret']) ? '(saved)' : '*' }}</label>
                        <input type="password" name="client_secret" {{ !empty($oauthCfg['has_secret']) ? '' : 'required' }} placeholder="{{ !empty($oauthCfg['has_secret']) ? 'Leave blank to keep saved secret' : 'Paste Client Secret' }}" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                    <button type="submit" class="px-5 py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-2xl text-xs transition-all cursor-pointer">
                        Save OAuth Credentials
                    </button>

                    @if(!empty($oauthCfg['client_id']) && !empty($oauthCfg['has_secret']))
                        <a href="{{ route('adminland.basecamp.oauth.start') }}" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-2xl text-xs shadow-sm transition-all inline-flex items-center gap-2">
                            <i data-lucide="link" class="w-4 h-4"></i>
                            <span>{{ !empty($oauthCfg['is_connected']) ? 'Reconnect with Basecamp' : 'Connect with Basecamp' }}</span>
                        </a>
                    @endif
                </div>
            </form>

            @if(!empty($oauthCfg['is_connected']))
                <div class="pt-4 border-t border-slate-200 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs text-slate-600">
                            <strong>Run Sync:</strong> Active/priority projects can run below; for all 171 projects (active + archived), run <code class="px-1.5 py-0.5 bg-slate-100 rounded text-[11px]">php artisan basecamp:sync-oauth --scope=all</code> in terminal.
                        </div>
                        <form action="{{ route('adminland.basecamp.oauth.sync') }}" method="POST" class="flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="scope" value="active">
                            <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-2xl text-xs shadow-sm transition-all inline-flex items-center gap-2 cursor-pointer">
                                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                                <span>Sync Active Projects Now</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        <!-- Legacy Direct Bearer Token Form -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-xs space-y-5">
            <div class="space-y-1">
                <h2 class="text-sm font-black text-slate-900">Quick Manual Bearer Token Sync</h2>
                <p class="text-xs text-slate-500">If you already have a Basecamp OAuth Bearer token, paste it below to sync immediately.</p>
            </div>

            <form action="{{ route('adminland.import.api') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Basecamp Account ID *</label>
                        <input type="text" name="account_id" value="{{ $oauthCfg['account_id'] ?? '4135299' }}" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Basecamp Bearer Access Token *</label>
                        <input type="password" name="api_token" required placeholder="Bearer token" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                </div>

                <div class="flex items-center justify-end pt-2 border-t border-slate-100">
                    <button type="submit" class="px-5 py-2.5 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-2xl text-xs shadow-sm transition-all flex items-center gap-2 cursor-pointer">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                        <span>Sync with Bearer Token</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tab 3: Export Backup -->
    <div x-show="tab === 'export'" x-cloak class="space-y-6">
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-xs space-y-6 text-center">
            <div class="w-14 h-14 bg-blue-50 text-blue-600 rounded-3xl flex items-center justify-center mx-auto">
                <i data-lucide="download" class="w-7 h-7"></i>
            </div>
            <div class="max-w-md mx-auto space-y-2">
                <h2 class="text-lg font-black text-slate-900">Download Complete Workspace Archive</h2>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Export all your organization's projects (both active and archived), to-dos, message boards, comments, docs, and team members into a single structured ZIP archive.
                </p>
            </div>

            <form action="{{ route('adminland.export') }}" method="POST">
                @csrf
                <button type="submit" class="px-8 py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-2xl text-xs shadow-md transition-all flex items-center gap-2 mx-auto">
                    <i data-lucide="download" class="w-4 h-4"></i>
                    <span>Generate & Download ZIP Archive</span>
                </button>
            </form>
        </div>
    </div>

</div>
@endsection

