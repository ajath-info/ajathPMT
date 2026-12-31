@extends('layouts.app')

@section('title', 'Home')

@section('content')
<style>
.bc-card-theme-white  { background-color: #ffffff; border-color: #ebe8e2; }
.bc-card-theme-yellow { background-color: #fef9c3; border-color: #fde047; }
.bc-card-theme-orange { background-color: #ffedd5; border-color: #fdba74; }
.bc-card-theme-coral  { background-color: #fee2e2; border-color: #fca5a5; }
.bc-card-theme-pink   { background-color: #fce7f3; border-color: #f9a8d4; }
.bc-card-theme-purple { background-color: #f3e8ff; border-color: #d8b4fe; }
.bc-card-theme-blue   { background-color: #dbeafe; border-color: #93c5fd; }
.bc-card-theme-green  { background-color: #dcfce7; border-color: #86efac; }
.bc-card-theme-sand   { background-color: #f5efe6; border-color: #e2d5c1; }
.bc-card-theme-gray   { background-color: #f1f5f9; border-color: #cbd5e1; }

html.bc-theme-dark .bc-card-theme-white  { background-color: #202428 !important; border-color: #32383e !important; }
html.bc-theme-dark .bc-card-theme-yellow { background-color: #38321b !important; border-color: #5c5024 !important; }
html.bc-theme-dark .bc-card-theme-orange { background-color: #3a2719 !important; border-color: #633d21 !important; }
html.bc-theme-dark .bc-card-theme-coral  { background-color: #3a2023 !important; border-color: #663036 !important; }
html.bc-theme-dark .bc-card-theme-pink   { background-color: #382032 !important; border-color: #5e3153 !important; }
html.bc-theme-dark .bc-card-theme-purple { background-color: #2e223d !important; border-color: #4f3a6b !important; }
html.bc-theme-dark .bc-card-theme-blue   { background-color: #1d2b3e !important; border-color: #2e4869 !important; }
html.bc-theme-dark .bc-card-theme-green  { background-color: #1b3124 !important; border-color: #2d543d !important; }
html.bc-theme-dark .bc-card-theme-sand   { background-color: #2e2922 !important; border-color: #4a4236 !important; }
html.bc-theme-dark .bc-card-theme-gray   { background-color: #262a2f !important; border-color: #3c424a !important; }
</style>
<div x-data="{ 
    createModal: false, 
    inviteModal: false,
    folderModal: false,
    expandedHome: false,
    showAllProjects: false,
    isAnimating: false,
    animTimer: null,
    toggleProjectStar(projectId, event, projectSlug = null) {
        const btn = event.currentTarget;
        const svg = btn ? btn.querySelector('svg') : null;
        if (svg) {
            const isCurrentlyStarred = svg.classList.contains('fill-[#f5b642]');
            if (isCurrentlyStarred) {
                svg.classList.remove('text-[#f5b642]', 'fill-[#f5b642]');
                svg.classList.add('text-slate-300', 'fill-transparent');
            } else {
                svg.classList.remove('text-slate-300', 'fill-transparent');
                svg.classList.add('text-[#f5b642]', 'fill-[#f5b642]');
            }
        }
        fetch('/projects/' + (projectSlug || projectId) + '/toggle-pin', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        });
    },
    colorMenuProjectId: null,
    cardColorClasses: {
        white:  'bc-card-theme-white',
        yellow: 'bc-card-theme-yellow',
        orange: 'bc-card-theme-orange',
        coral:  'bc-card-theme-coral',
        pink:   'bc-card-theme-pink',
        purple: 'bc-card-theme-purple',
        blue:   'bc-card-theme-blue',
        green:  'bc-card-theme-green',
        sand:   'bc-card-theme-sand',
        gray:   'bc-card-theme-gray'
    },
    cardColors: {},
    setProjectColor(projectId, theme, projectSlug = null) {
        this.cardColors[projectId] = theme;
        this.colorMenuProjectId = null;
        fetch('/projects/' + (projectSlug || projectId) + '/color', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ color_theme: theme })
        });
    },
    toggleExpandedHome() {
        if (this.animTimer) clearTimeout(this.animTimer);
        this.isAnimating = true;
        // Force a style flush so .animating transition rule is active before width changes
        void this.$el.offsetWidth;
        this.expandedHome = !this.expandedHome;
        this.animTimer = setTimeout(() => {
            this.isAnimating = false;
        }, 350);
    },
    editingFolderId: null,
    editingLogo: false,
    displayMode: '{{ $currentOrg->logo_url === 'text_only' ? 'text' : 'logo' }}',
    logoUrl: '{{ ($currentOrg->logo_url && $currentOrg->logo_url !== 'text_only') ? $currentOrg->logo_url : asset('images/logo.png') }}',
    tempPreview: null,
    isDragging: false,
    previewLogo(e) {
        const file = e.target.files[0];
        if (file) {
            this.tempPreview = URL.createObjectURL(file);
        }
    },
    handleLogoDrop(e) {
        this.isDragging = false;
        const file = e.dataTransfer.files[0];
        if (file) {
            this.$refs.logoFileInput.files = e.dataTransfer.files;
            this.tempPreview = URL.createObjectURL(file);
        }
    },
    saveTextOnly() {
        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('mode', 'text');
        fetch('{{ route('organization.logo') }}', {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: formData
        }).then(r => r.json()).then(data => {
            this.displayMode = 'text';
            this.editingLogo = false;
            this.tempPreview = null;
        }).catch(() => {
            window.location.reload();
        });
    }
}" class="bc-home-shell">

    <!-- 3-Column Basecamp Dashboard Layout (Auto-expands into 3-col full-width view when Pings drawer is open, matching Basecamp 5) -->
    <div :class="[(expandedHome || pingsModal) ? 'is-expanded' : '', isAnimating ? 'animating' : '', pingsModal ? 'is-pings-open' : '']"
         class="bc-home-row">

        <!-- ================= 1. LEFT COLUMN ================= -->
        <div x-ref="leftCol"
             x-show="!expandedHome && !pingsModal"
             class="bc-home-left">
            @php
                $hour = (int)now()->timezone('Asia/Kolkata')->format('H');
                $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
                $firstName = explode(' ', trim($user->name))[0];
            @endphp
            <!-- Greeting (1 single line: 'Good morning, Manjot') -->
            <h1 class="text-[15.5px] font-bold text-[#1d2d35] tracking-[-0.02em] leading-tight whitespace-nowrap mb-3">
                {{ $greeting }}, {{ $firstName }}
            </h1>

            <!-- Action Buttons Stack (Compact wrap on mobile, right-aligned stack on desktop) -->
            <div class="flex flex-row flex-wrap justify-center gap-1.5 lg:flex-col lg:items-end lg:gap-2">
                <!-- + New project -->
                @if(in_array($userRole, ['OWNER', 'ADMIN', 'MEMBER']))
                <a href="{{ route('projects.create') }}" class="inline-flex items-center gap-1.5 py-1.5 px-3 bg-white hover:bg-slate-50 text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all cursor-pointer whitespace-nowrap">
                    <span class="text-[#1b6ac9] font-normal text-[16px] leading-none -mt-0.5">+</span>
                    <span>New project</span>
                </a>
                @endif

                <!-- Add a folder -->
                <button type="button" @click="addFolder()" class="inline-flex items-center gap-2 py-1.5 px-3 bg-white hover:bg-slate-50 focus:ring-2 focus:ring-[#1b6ac9] focus:border-[#1b6ac9] focus:outline-none text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all cursor-pointer whitespace-nowrap">
                    <i data-lucide="folder" class="w-4 h-4 text-[#1b6ac9] stroke-[2]"></i>
                    <span>Add a folder</span>
                </button>

                <!-- Invite people -->
                @if(in_array($userRole, ['OWNER', 'ADMIN']))
                <a href="{{ route('enrollments.create') }}" class="inline-flex items-center gap-2 py-1.5 px-3 bg-white hover:bg-slate-50 text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all cursor-pointer whitespace-nowrap">
                    <i data-lucide="user-plus" class="w-4 h-4 text-[#1b6ac9] stroke-[2]"></i>
                    <span>Invite people</span>
                </a>

                <!-- Adminland -->
                <a href="{{ route('adminland.index') }}" class="inline-flex items-center gap-2 py-1.5 px-3 bg-white hover:bg-slate-50 text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all whitespace-nowrap">
                    <i data-lucide="key" class="w-4 h-4 text-[#1b6ac9] stroke-[2]"></i>
                    <span>Adminland</span>
                </a>

                <!-- Invoices & GST Billing (invoice.ajath.com) -->
                <a href="{{ route('invoices.index') }}" class="inline-flex items-center gap-2 py-1.5 px-3 bg-white hover:bg-slate-50 text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all whitespace-nowrap">
                    <i data-lucide="receipt" class="w-4 h-4 text-[#4f46e5] stroke-[2]"></i>
                    <span>Invoices &amp; Billing</span>
                </a>

                <!-- CRM Activity & Billing Approvals (Admin Only) -->
                <a href="{{ route('crm.activity') }}" class="inline-flex items-center gap-2 py-1.5 px-3 bg-white hover:bg-slate-50 text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all whitespace-nowrap">
                    <i data-lucide="activity" class="w-4 h-4 text-[#7c3aed] stroke-[2]"></i>
                    <span>CRM Activity</span>
                </a>
                @endif

                <!-- Support & HR Tickets Dashboard -->
                @php
                    $homeOpenTickets = 0;
                    try {
                        if (\Illuminate\Support\Facades\Schema::hasTable('support_tickets')) {
                            $htq = \App\Models\SupportTicket::where('organization_id', (int) session('active_org_id', 1))->where('status', 'OPEN');
                            if (strtoupper((string) session('user_role', 'MEMBER')) === 'CLIENT') {
                                $htq->where(fn ($q) => $q->where('created_by', Auth::id())->orWhere('assigned_to', Auth::id()));
                            }
                            $homeOpenTickets = $htq->count();
                        }
                    } catch (\Throwable $e) {}
                @endphp
                <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-2 py-1.5 px-3 bg-white hover:bg-slate-50 text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all whitespace-nowrap">
                    <i data-lucide="ticket" class="w-4 h-4 text-[#f26b4e] stroke-[2]"></i>
                    <span>Tickets</span>
                    @if($homeOpenTickets > 0)
                        <span class="px-1.5 py-0.5 rounded-full bg-[#f26b4e] text-white text-[10px] font-extrabold leading-none">{{ $homeOpenTickets }}</span>
                    @endif
                </a>

                <!-- Droplet customize icon (Right-aligned below Adminland) -->
                <div class="pt-1 pr-1">
                    <button type="button" @click="window.toggleBasecampDarkLight && window.toggleBasecampDarkLight()" class="text-[#5a656d] hover:text-[#1d2d35] p-1 rounded-full transition-colors cursor-pointer" title="Toggle Dark / Light Theme">
                        <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24">
                            <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- ================= 2. MIDDLE COLUMN (SHADED WELL OR EXPANDED 3/4-COL VIEW) ================= -->
        <div :class="(expandedHome || pingsModal) ? 'is-expanded' : ''"
             class="bc-home-middle">
            <div data-flip-well
                 :class="(expandedHome || pingsModal) ? 'is-expanded' : ''"
                 class="bc-home-well">
                
                <!-- Expand / Collapse icon in top right (Hidden while Pings drawer auto-expands Home, matching Basecamp 5) -->
                <div x-show="!pingsModal" :class="expandedHome ? 'absolute top-1.5 right-1' : 'absolute top-3.5 right-3.5'" class="absolute top-3.5 right-3.5 z-10">
                    <button type="button" @click="toggleExpandedHome()" class="p-1.5 text-[#283c46] hover:text-black hover:bg-black/5 rounded-lg transition-all duration-200 cursor-pointer" :title="expandedHome ? 'Collapse view' : 'Expand view'">
                        <!-- Maximize icon (shown when collapsed) -->
                        <svg x-show="!expandedHome" class="w-4 h-4 stroke-[2] transition-transform duration-200 hover:scale-110" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 3 21 3 21 9"></polyline>
                            <polyline points="9 21 3 21 3 15"></polyline>
                            <line x1="21" y1="3" x2="14" y2="10"></line>
                            <line x1="3" y1="21" x2="10" y2="14"></line>
                        </svg>
                        <!-- Minimize icon (shown when expanded, matching media_1793274322057_554955ce.jpg) -->
                        <svg x-show="expandedHome" x-cloak class="w-4 h-4 stroke-[2] transition-transform duration-200 hover:scale-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="4 14 10 14 10 20"></polyline>
                            <polyline points="20 10 14 10 14 4"></polyline>
                            <line x1="14" y1="10" x2="21" y2="3"></line>
                            <line x1="3" y1="21" x2="10" y2="14"></line>
                        </svg>
                    </button>
                </div>

                <!-- Center: Purple "Ai" Emblem & Search/Jump shortcut hint -->
                <div class="flex flex-col items-center justify-center pt-1 pb-2.5">
                    <div class="relative group inline-flex items-center justify-center">
                        <img data-flip-logo
                             src="{{ asset('images/logo.png') }}"
                             alt="{{ $currentOrg->name }}"
                             class="bc-home-logo object-contain select-none {{ in_array(strtoupper((string) $userRole), ['OWNER', 'ADMIN'], true) ? 'cursor-pointer group-hover:scale-105 transition-transform' : '' }}"
                             @if(in_array(strtoupper((string) $userRole), ['OWNER', 'ADMIN'], true))
                             @click="editingLogo = true"
                             title="Click to customize workspace logo"
                             @endif>
                    </div>

                    <!-- Search / Jump prompt (keyboard hint on desktop, tappable search trigger on mobile) -->
                    <button type="button"
                            data-flip-prompt
                            class="bc-home-prompt mt-2.5 text-[#6d6a65] font-normal flex items-center justify-center gap-1 cursor-pointer hover:text-[#1d2d35]"
                            @click="navDropdown = true; navSelectedIndex = 0; $nextTick(() => $refs.navSearchInput && $refs.navSearchInput.focus())">
                        <span class="hidden sm:inline-flex items-center gap-1">
                            <span>Press</span>
                            <kbd class="px-1.5 py-0.5 text-[10px] font-semibold font-sans bg-white text-[#6d6a65] border border-[#bfbcb4] rounded-[4px] shadow-[0_1px_0_rgba(0,0,0,0.08)] leading-none">SHIFT</kbd>
                            <kbd class="px-1.5 py-0.5 text-[10px] font-semibold font-sans bg-white text-[#6d6a65] border border-[#bfbcb4] rounded-[4px] shadow-[0_1px_0_rgba(0,0,0,0.08)] leading-none">J</kbd>
                            <span>anytime to search or jump</span>
                        </span>
                        <span class="sm:hidden inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-[#dcd8d0] text-[12.5px] text-[#4a4640]">
                            <svg class="w-3.5 h-3.5 text-[#8c8881]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                            <span>Tap to search or jump...</span>
                        </span>
                    </button>

                    <!-- Horizontal Action Buttons Row (Shown in Expanded Home OR when Pings Drawer is Open — 1:1 Basecamp 5 Match) -->
                    <div x-ref="expandedActions"
                         x-show="expandedHome || pingsModal"
                         x-cloak
                         class="flex flex-wrap items-center justify-center gap-2 mt-4 mb-3">
                        @if(in_array($userRole, ['OWNER', 'ADMIN', 'MEMBER']))
                        <a href="{{ route('projects.create') }}" class="inline-flex items-center gap-1.5 py-1.5 px-3 bg-white hover:bg-slate-50 text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all cursor-pointer whitespace-nowrap">
                            <span class="text-[#1b6ac9] font-normal text-[16px] leading-none -mt-0.5">+</span>
                            <span>New project</span>
                        </a>
                        @endif

                        <button type="button" @click="addFolder()" class="inline-flex items-center gap-2 py-1.5 px-3 bg-white hover:bg-slate-50 focus:ring-2 focus:ring-[#1b6ac9] focus:border-[#1b6ac9] focus:outline-none text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all cursor-pointer whitespace-nowrap">
                            <i data-lucide="folder" class="w-4 h-4 text-[#1b6ac9] stroke-[2]"></i>
                            <span>Add a folder</span>
                        </button>

                        @if(in_array($userRole, ['OWNER', 'ADMIN']))
                        <a href="{{ route('enrollments.create') }}" class="inline-flex items-center gap-2 py-1.5 px-3 bg-white hover:bg-slate-50 text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all cursor-pointer whitespace-nowrap">
                            <i data-lucide="user-plus" class="w-4 h-4 text-[#1b6ac9] stroke-[2]"></i>
                            <span>Invite people</span>
                        </a>

                        <a href="{{ route('adminland.index') }}" class="inline-flex items-center gap-2 py-1.5 px-3 bg-white hover:bg-slate-50 text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all whitespace-nowrap">
                            <i data-lucide="key" class="w-4 h-4 text-[#1b6ac9] stroke-[2]"></i>
                            <span>Adminland</span>
                        </a>

                        <a href="{{ route('invoices.index') }}" class="inline-flex items-center gap-2 py-1.5 px-3 bg-white hover:bg-slate-50 text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all whitespace-nowrap">
                            <i data-lucide="receipt" class="w-4 h-4 text-[#4f46e5] stroke-[2]"></i>
                            <span>Invoices &amp; Billing</span>
                        </a>

                        <a href="{{ route('crm.activity') }}" class="inline-flex items-center gap-2 py-1.5 px-3 bg-white hover:bg-slate-50 text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all whitespace-nowrap">
                            <i data-lucide="activity" class="w-4 h-4 text-[#7c3aed] stroke-[2]"></i>
                            <span>CRM Activity</span>
                        </a>
                        @endif

                        <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-2 py-1.5 px-3 bg-white hover:bg-slate-50 text-[#1d2d35] font-bold text-[12.5px] rounded-[8px] border border-[#e8e5df] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-all whitespace-nowrap">
                            <i data-lucide="ticket" class="w-4 h-4 text-[#f26b4e] stroke-[2]"></i>
                            <span>Tickets</span>
                            @if(($homeOpenTickets ?? 0) > 0)
                                <span class="px-1.5 py-0.5 rounded-full bg-[#f26b4e] text-white text-[10px] font-extrabold leading-none">{{ $homeOpenTickets }}</span>
                            @endif
                        </a>

                        <button type="button" @click="window.toggleBasecampDarkLight && window.toggleBasecampDarkLight()" class="text-[#5a656d] hover:text-[#1d2d35] p-1 rounded-full transition-colors ml-0.5 cursor-pointer" title="Toggle Dark / Light Theme">
                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24">
                                <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Project Cards Grid (2-Col in Default Well, 3/4-Col Full-Width in Expanded & Pings-Open View) -->
                <div :class="(expandedHome || pingsModal) ? 'is-expanded' : ''"
                     class="bc-home-grid">
                    <!-- Dynamic "New folder" Cards Matching media_1793274250796_8f7e9e01.jpg -->
                    <template x-for="folder in folders" :key="folder.id">
                        <div data-flip-card
                             @click="editingFolderId = folder.id"
                             class="bg-white rounded-[10px] p-3.5 border border-[#ebe8e2] shadow-[0_1px_2px_rgba(0,0,0,0.06)] hover:shadow-md transition-shadow flex flex-col items-center justify-center text-center min-h-[128px] cursor-pointer relative group">
                            <template x-if="editingFolderId !== folder.id">
                                <div>
                                    <div class="text-[16px] font-bold text-[#1d2d35] leading-snug tracking-[-0.02em]" x-text="folder.name"></div>
                                    <div class="text-[12.5px] text-[#6d6a65] mt-0.5" x-text="folder.projectsCount + ' projects'"></div>
                                </div>
                            </template>
                            <template x-if="editingFolderId === folder.id">
                                <div class="w-full px-2" @click.stop>
                                    <input type="text"
                                           x-model="folder.name"
                                           @keydown.enter="editingFolderId = null"
                                           @blur="editingFolderId = null"
                                           x-init="$nextTick(() => { $el.focus(); $el.select(); })"
                                           class="w-full text-center text-[15.5px] font-bold text-[#1d2d35] border border-[#1b6ac9] rounded-[6px] px-2 py-1 focus:outline-none">
                                    <div class="text-[12.5px] text-[#6d6a65] mt-1" x-text="folder.projectsCount + ' projects'"></div>
                                </div>
                            </template>
                        </div>
                    </template>

                    @forelse($projects as $idx => $proj)
                    @php
                        $initColor = $proj->color_theme ?: 'white';
                        $colorSwatchMap = [
                            'white'  => '#ffffff',
                            'yellow' => '#fef08a',
                            'orange' => '#fed7aa',
                            'coral'  => '#fecaca',
                            'pink'   => '#fbcfe8',
                            'purple' => '#e9d5ff',
                            'blue'   => '#bfdbfe',
                            'green'  => '#bbf7d0',
                            'sand'   => '#e7dcc8',
                            'gray'   => '#e2e8f0',
                        ];
                    @endphp
                    <div data-flip-card
                         @if($idx >= ($initialProjectCount ?? 22)) x-show="showAllProjects" x-cloak @endif
                         :class="cardColorClasses[cardColors[{{ $proj->id }}] || '{{ $initColor }}'] || 'bc-card-theme-white'"
                         class="relative rounded-[10px] p-3.5 border shadow-[0_1px_2px_rgba(0,0,0,0.06)] hover:shadow-md transition-all flex flex-col justify-between min-h-[120px] group cursor-pointer"
                         onclick="if(!event.target.closest('button') && !event.target.closest('[data-user-badge]') && !event.target.closest('[data-color-picker]')) window.location.href='{{ route('projects.show', $proj->id) }}'">
                        
                        <!-- Basecamp 5 Corner Color Picker Triangle -->
                        <div data-color-picker class="absolute bottom-0 right-0 z-10">
                            <button type="button"
                                    @click.stop="colorMenuProjectId = (colorMenuProjectId === {{ $proj->id }} ? null : {{ $proj->id }})"
                                    class="w-6 h-6 flex items-end justify-end p-1 opacity-50 group-hover:opacity-100 focus:opacity-100 transition-opacity cursor-pointer"
                                    title="Choose a color">
                                <span class="w-0 h-0 border-b-[10px] border-b-[#94a3b8]/80 border-l-[10px] border-l-transparent rounded-br-[3px] block"></span>
                            </button>
                            <div x-show="colorMenuProjectId === {{ $proj->id }}"
                                 x-cloak
                                 @click.outside="if (colorMenuProjectId === {{ $proj->id }}) colorMenuProjectId = null"
                                 @click.stop
                                 class="absolute bottom-6 right-1 bg-white rounded-[8px] border border-[#dcd8d0] shadow-lg p-2 flex items-center gap-1.5 z-30">
                                @foreach($colorSwatchMap as $cKey => $cHex)
                                    <button type="button"
                                            @click.stop="setProjectColor({{ $proj->id }}, '{{ $cKey }}', '{{ \App\Support\Slugger::projectSlug($proj) }}')"
                                            style="background-color: {{ $cHex }};"
                                            :class="(cardColors[{{ $proj->id }}] || '{{ $initColor }}') === '{{ $cKey }}' ? 'ring-2 ring-[#1b6ac9] ring-offset-1' : ''"
                                            class="w-4 h-4 rounded-full border border-[#cbd5e1] hover:scale-110 transition-transform cursor-pointer"
                                            title="{{ ucfirst($cKey) }}"></button>
                                @endforeach
                            </div>
                        </div>
                        
                        <!-- Top: Title & Star Icon -->
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <a href="{{ route('projects.show', $proj->id) }}" class="text-[14px] font-bold text-[#1d2d35] leading-[1.22] tracking-[-0.02em] line-clamp-2">
                                    {{ $proj->name }}
                                </a>

                                <!-- Star button -->
                                <button type="button" 
                                        @click.prevent.stop="toggleProjectStar({{ $proj->id }}, $event, '{{ \App\Support\Slugger::projectSlug($proj) }}')" 
                                        class="flex-shrink-0 p-0.5 hover:scale-110 transition-transform cursor-pointer focus:outline-none -mt-0.5 -mr-0.5"
                                        title="Bookmark project">
                                    <svg class="w-[18px] h-[18px] transition-colors {{ ($proj->display_starred ?? $proj->is_pinned) ? 'text-[#f5b642] fill-[#f5b642]' : 'text-slate-300 fill-transparent hover:text-[#f5b642]' }}" 
                                         viewBox="0 0 24 24">
                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></polygon>
                                    </svg>
                                </button>
                            </div>

                            @if(!empty($proj->display_subtitle) || $proj->client_subtitle || $proj->description)
                            <p class="text-[11.5px] text-[#283c46] mt-1 leading-[1.32] line-clamp-2 font-normal">
                                {{ $proj->display_subtitle ?? ($proj->client_subtitle ?: $proj->description) }}
                            </p>
                            @endif
                        </div>

                        <!-- Bottom: Member Avatars Stack (hidden for clients to match Basecamp) -->
                        @if(strtoupper((string) $userRole) !== 'CLIENT')
                        <div class="flex items-center justify-between mt-3 pt-0.5">
                            <div class="flex items-center -space-x-1">
                                @if($proj->name === 'HARSAC Website Development')
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#d9ebf7] text-[#1d2d35] text-[11px] font-medium leading-tight">All-access</span>
                                @elseif(isset($proj->display_badges) && $proj->display_badges->isNotEmpty())
                                    @foreach($proj->display_badges as $b)
                                        <button type="button" data-user-badge
                                                @click.prevent.stop="openUserProfile({{ json_encode($b) }})"
                                                class="relative w-[22px] h-[22px] rounded-full {{ $b->bg }} border border-white {{ $b->text }} text-[9px] font-bold flex items-center justify-center shadow-2xs select-none hover:scale-110 hover:z-10 transition-transform cursor-pointer focus:outline-none overflow-hidden"
                                                title="{{ $b->name }}">
                                            @if(!empty($b->avatar))
                                                <img src="{{ $b->avatar }}" alt="{{ $b->name }}" class="w-full h-full object-cover">
                                                @if(($b->id ?? 0) == 1 || stripos($b->name ?? '', 'Manjot') !== false)
                                                    <span x-show="localStorage.getItem('bc_ooo_active') === '1'" class="bc-ooo-badge absolute bottom-0 inset-x-0 h-[36%] bg-[#facc15] flex items-center justify-center pointer-events-none">
                                                        <span class="text-[5.5px] font-black text-[#1d1c1b] leading-none tracking-tight">OUT</span>
                                                    </span>
                                                @endif
                                            @else
                                                {{ mb_substr($b->initials, 0, 2) }}
                                            @endif
                                        </button>
                                    @endforeach
                                @else
                                    @php $dashPal = ['bg-[#00897b]', 'bg-[#4f46e5]', 'bg-[#9333ea]', 'bg-[#0284c7]', 'bg-[#db2777]', 'bg-[#ea580c]']; @endphp
                                    @foreach($proj->members->take(6) as $m)
                                        @php
                                            $mSafeAvatar = ($m->avatar_url && !str_contains($m->avatar_url, 'dicebear') && !str_contains($m->avatar_url, 'pravatar')) ? $m->avatar_url : null;
                                            $mCleanName = trim(preg_replace('/\s*\([^)]*\)/', '', (string) $m->name));
                                            $mWords = preg_split('/\s+/', $mCleanName);
                                            $mInit = count($mWords) >= 2
                                                ? strtoupper(substr($mWords[0], 0, 1) . substr(end($mWords), 0, 1))
                                                : strtoupper(substr($mCleanName ?: 'U', 0, 2));
                                        @endphp
                                        @if($mSafeAvatar)
                                            <img src="{{ $mSafeAvatar }}"
                                                 loading="lazy"
                                                 class="w-[22px] h-[22px] rounded-full border border-white object-cover shadow-2xs"
                                                 title="{{ $m->name }}">
                                        @else
                                            <span class="w-[22px] h-[22px] rounded-full {{ $dashPal[$m->id % count($dashPal)] }} border border-white text-[9px] font-bold text-white flex items-center justify-center shadow-2xs select-none" title="{{ $m->name }}">
                                                {{ $mInit }}
                                            </span>
                                        @endif
                                    @endforeach
                                @endif
                            </div>

                            @if(!empty($proj->has_gauge))
                            <!-- Basecamp Circular Rainbow Progress Gauge (ClubGo) -->
                            <span class="w-[20px] h-[20px] rounded-full flex items-center justify-center shrink-0"
                                  style="background: conic-gradient(#ef4444 0deg 72deg, #f59e0b 72deg 144deg, #10b981 144deg 216deg, #3b82f6 216deg 288deg, #8b5cf6 288deg 360deg); padding: 2.5px;"
                                  title="Progress gauge">
                                <span class="w-full h-full rounded-full bg-white block"></span>
                            </span>
                            @endif
                        </div>
                        @endif
                    </div>
                    @empty
                    <div class="col-span-2 text-center py-10 text-slate-400 text-xs">
                        No projects found.
                    </div>
                    @endforelse
                </div>

                <!-- "See all projects" Centered Pill Button at Bottom of Container (Matches media_1793289676143_ec08b18e.jpg & media_1793289703915_4da1ebfa.jpg) -->
                <div class="pt-5 pb-1 flex justify-center">
                    <a href="{{ route('projects.directory') }}"
                       class="px-3.5 py-1.5 rounded-[7px] border border-[#d6d2c9] bg-white hover:bg-[#fbfaf8] text-[13.5px] font-medium text-[#1d2d35] shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition-colors cursor-pointer">
                        See all projects
                    </a>
                </div>

            </div>
        </div>

        <!-- ================= 3. RIGHT COLUMN (MOST RECENT ACTIVITY) ================= -->
        <div x-ref="rightCol"
             x-show="!expandedHome && !pingsModal"
             class="bc-home-right">
            <div class="space-y-2.5">
                <!-- Header ('Most recent activity – View all') -->
                <div class="flex items-baseline gap-1.5">
                    <h2 class="text-[15.5px] font-bold text-[#1d2d35] tracking-[-0.02em]">Most recent activity</h2>
                    <span class="text-[#1d2d35] font-normal text-[13px]">–</span>
                    <a href="{{ route('my.activity', ['scope' => 'all']) }}" class="text-[12.5px] text-[#1d2d35] underline hover:text-black font-normal">View all</a>
                </div>

                <!-- Timeline Items -->
                <div class="space-y-2.5">
                    @forelse($recentActivities as $act)
                    <div class="space-y-0.5">
                        <!-- Timestamp & Icon Indicator -->
                        <div class="flex items-center gap-1.5 text-[12px] text-[#6d6a65]">
                            @if($act->type === 'project_created')
                            <span class="w-3.5 h-3.5 rounded-full bg-[#4a90e2] text-white inline-flex items-center justify-center flex-shrink-0" title="Project created">
                                <svg class="w-2 h-2 fill-current" viewBox="0 0 12 12">
                                    <rect x="1" y="1" width="4" height="4" rx="0.8"/>
                                    <rect x="7" y="1" width="4" height="4" rx="0.8"/>
                                    <rect x="1" y="7" width="4" height="4" rx="0.8"/>
                                    <rect x="7" y="7" width="4" height="4" rx="0.8"/>
                                </svg>
                            </span>
                            @elseif($act->type === 'file')
                            <span class="w-3.5 h-3.5 rounded-full bg-[#f5b642] text-white inline-flex items-center justify-center flex-shrink-0 text-[8px]">📄</span>
                            @elseif($act->type === 'person_added')
                            <span class="w-3.5 h-3.5 rounded-full bg-[#2da562] text-white inline-flex items-center justify-center flex-shrink-0" title="Person added">
                                <svg class="w-2.5 h-2.5 fill-current" viewBox="0 0 20 20"><path d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"/></svg>
                            </span>
                            @elseif($act->type === 'task')
                            <span class="w-3.5 h-3.5 rounded-full bg-[#2da562] text-white inline-flex items-center justify-center flex-shrink-0">
                                <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            @else
                            <span class="w-3.5 h-3.5 rounded-full bg-[#4a90e2] text-white inline-flex items-center justify-center flex-shrink-0 text-[8px]">💬</span>
                            @endif
                            <span class="font-normal">{{ $act->time_str }}</span>
                        </div>

                        <!-- Content Row -->
                        <div class="pl-5 text-[12.5px] leading-[1.35] text-[#1d2d35] break-words">
                            @if(isset($act->badge))
                            <button type="button"
                                    @click="openUserProfile({{ json_encode($act->badge) }})"
                                    class="relative w-[18px] h-[18px] rounded-full {{ $act->badge->bg }} text-white text-[8.5px] font-bold inline-flex items-center justify-center align-text-bottom mr-0.5 select-none hover:scale-110 transition-transform cursor-pointer focus:outline-none overflow-hidden"
                                    title="{{ $act->badge->name }}">
                                @if(!empty($act->badge->avatar))
                                    <img src="{{ $act->badge->avatar }}" alt="{{ $act->badge->name }}" class="w-full h-full object-cover">
                                    @if(($act->badge->id ?? 0) == 1 || stripos($act->badge->name ?? '', 'Manjot') !== false)
                                        <span x-show="localStorage.getItem('bc_ooo_active') === '1'" class="bc-ooo-badge absolute bottom-0 inset-x-0 h-[36%] bg-[#facc15] flex items-center justify-center pointer-events-none">
                                            <span class="text-[4.8px] font-black text-[#1d1c1b] leading-none tracking-tight">OUT</span>
                                        </span>
                                    @endif
                                @else
                                    {{ $act->badge->initials }}
                                @endif
                            </button>
                            @elseif($act->author_avatar)
                            <img src="{{ $act->author_avatar }}" class="w-[18px] h-[18px] rounded-full object-cover inline-block align-text-bottom mr-0.5 cursor-pointer" title="{{ $act->author_name }}">
                            @else
                            <span class="w-[18px] h-[18px] rounded-full bg-teal-600 text-white font-bold text-[8.5px] inline-flex items-center justify-center align-text-bottom mr-0.5 cursor-pointer">
                                {{ $act->author_initials }}
                            </span>
                            @endif

                            @if(isset($act->badge))
                            <button type="button" @click="openUserProfile({{ json_encode($act->badge) }})" class="font-bold text-[#1d2d35] hover:underline cursor-pointer">{{ $act->author_name }}</button>
                            @else
                            <span class="font-bold text-[#1d2d35]">{{ $act->author_name }}</span>
                            @endif
                            <span class="text-[#1d2d35]">{{ $act->action }}</span>
                            @if($act->type === 'person_added')
                                {{-- No underlined target link for person_added --}}
                            @elseif($act->type === 'project_created')
                            <a href="{{ $act->target_url }}" class="text-[#1d2d35] hover:underline font-normal">{{ $act->target_title }}</a>
                            @else
                            <a href="{{ $act->target_url }}" class="text-[#1b6ac9] underline hover:text-[#124b8f] font-normal">{{ $act->target_title }}</a>
                            @endif
                            @if(!empty($act->project_name) && !str_contains($act->target_title, $act->project_name))
                            <span class="text-[#1d2d35]">—</span>
                            <a href="{{ $act->project_url }}" class="text-[#1d2d35] hover:underline">{{ $act->project_name }}</a>
                            @endif
                        </div>
                    </div>
                    @empty
                    <p class="text-slate-400 text-xs">No recent activity recorded.</p>
                    @endforelse
                </div>

                <!-- Active people in the last 24 hours -->
                <div class="pt-2 space-y-1.5">
                    <p class="text-[14px] font-bold text-[#1d2d35]">
                        {{ count($activePeople) }} {{ count($activePeople) === 1 ? 'person' : 'people' }} active in the last 24 hours
                    </p>
                    <div class="flex flex-wrap items-center gap-1">
                        @foreach($activePeople as $p)
                            <button type="button"
                                    @click="openUserProfile({{ json_encode($p) }})"
                                    class="relative w-[28px] h-[28px] rounded-full {{ $p->bg }} text-white font-bold text-[11px] flex items-center justify-center shadow-2xs select-none hover:scale-105 transition-transform cursor-pointer focus:outline-none overflow-hidden"
                                    title="{{ $p->name }}">
                                @if(!empty($p->avatar))
                                    <img src="{{ $p->avatar }}" alt="{{ $p->name }}" class="w-full h-full object-cover">
                                    @if(($p->id ?? 0) == 1 || stripos($p->name ?? '', 'Manjot') !== false)
                                        <span x-show="localStorage.getItem('bc_ooo_active') === '1'" class="bc-ooo-badge absolute bottom-0 inset-x-0 h-[36%] bg-[#facc15] flex items-center justify-center pointer-events-none">
                                            <span class="text-[6px] font-black text-[#1d1c1b] leading-none tracking-tight">OUT</span>
                                        </span>
                                    @endif
                                @else
                                    {{ $p->initials }}
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
                <script>
                    window.addEventListener('pageshow', function (ev) {
                        if (ev.persisted) {
                            window.location.reload();
                        }
                    });
                </script>

            </div>
        </div>

    </div>

    <!-- Edit Logo Modal -->
    <div x-show="editingLogo" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="editingLogo = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity"></div>
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full p-6 border border-slate-200">
                <form action="{{ route('organization.logo') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <h3 class="text-sm font-black text-slate-900">Customize Workspace Logo</h3>
                    <div @click="$refs.logoFileInput.click()" 
                         class="w-full h-32 border-2 border-dashed border-slate-300 rounded-xl flex flex-col items-center justify-center cursor-pointer hover:border-slate-400 transition-colors">
                        <template x-if="!tempPreview">
                            <div class="text-center">
                                <i data-lucide="image" class="w-6 h-6 text-slate-400 mx-auto mb-1"></i>
                                <span class="text-xs font-semibold text-slate-600">Upload new logo PNG / SVG</span>
                            </div>
                        </template>
                        <template x-if="tempPreview">
                            <img :src="tempPreview" class="h-20 max-w-full object-contain">
                        </template>
                        <input x-ref="logoFileInput" type="file" name="logo" accept="image/*" class="hidden" @change="previewLogo($event)">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editingLogo = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Create Project Modal -->
    <div x-show="createModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="createModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity"></div>
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full p-6 border border-slate-200">
                <form action="{{ route('projects.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h3 class="text-base font-bold text-slate-900">Make a new project</h3>
                        <button type="button" @click="createModal = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-4 h-4"></i></button>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Project Name</label>
                        <input type="text" name="name" required placeholder="e.g., Marketing Campaign Q4" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Description (optional)</label>
                        <textarea name="description" rows="2" placeholder="Brief summary of the project goals..." class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs">Create Project</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Invite People Modal -->
    <div x-show="inviteModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="inviteModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity"></div>
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full p-6 border border-slate-200">
                <form action="{{ route('people.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h3 class="text-base font-bold text-slate-900">Invite people to the account</h3>
                        <button type="button" @click="inviteModal = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-4 h-4"></i></button>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Email Address</label>
                        <input type="email" name="email" required placeholder="colleague@company.com" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Role</label>
                        <select name="role" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="MEMBER">Team Member (Engineering / Marketing)</option>
                            <option value="ADMIN">Administrator</option>
                            <option value="CLIENT">Client</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="inviteModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs">Send Invitation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Folder Modal -->
    <div x-show="folderModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div @click="folderModal = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity"></div>
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full p-6 border border-slate-200">
                <div class="space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h3 class="text-base font-bold text-slate-900">Add a folder</h3>
                        <button type="button" @click="folderModal = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-4 h-4"></i></button>
                    </div>
                    <p class="text-xs text-slate-600">Organize your projects into folders for clients, departments, or archive categories.</p>
                    <input type="text" placeholder="Folder Name (e.g. Client Projects, Internal, 2026 Archive)" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="folderModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl">Cancel</button>
                        <button type="button" @click="folderModal = false" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs">Create Folder</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
