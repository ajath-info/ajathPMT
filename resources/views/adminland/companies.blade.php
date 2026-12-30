@extends('layouts.app')

@section('title', 'Manage companies - Ajath Workspace')

@section('content')
@php
    $initialCompanies = $companies ?? [];
@endphp

<div class="max-w-[780px] mx-auto pb-20 font-sans text-[#1d2d35]"
     x-data="{
         companies: @js($initialCompanies),
         search: '',
         expandedIds: {},
         editingCompany: null,
         renameValue: '',
         addingCompany: false,
         newCompanyName: '',
         newCompanyIsClient: true,
         togglePeople(id) {
             this.expandedIds[id] = !this.expandedIds[id];
         },
         openEditModal(comp) {
             this.editingCompany = comp;
             this.renameValue = comp.name;
             this.$nextTick(() => {
                 if (this.$refs.renameInput) {
                     this.$refs.renameInput.focus();
                     this.$refs.renameInput.select();
                 }
             });
         },
         async saveRename() {
             const val = (this.renameValue || '').trim();
             if (!val || !this.editingCompany) return;
             const oldName = this.editingCompany.name;
             await fetch('{{ route('adminland.companies.update') }}', {
                 method: 'PUT',
                 headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                 body: JSON.stringify({ old_name: oldName, new_name: val })
             });
             const target = this.companies.find(c => c.id === this.editingCompany.id);
             if (target) target.name = val;
             this.editingCompany = null;
         },
         async deleteCompany(comp) {
             if (!window.confirm('Are you sure you want to delete ' + comp.name + '? Deleting a company won\'t delete its people or their access to projects.')) {
                 return;
             }
             await fetch('{{ route('adminland.companies.destroy') }}', {
                 method: 'DELETE',
                 headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                 body: JSON.stringify({ name: comp.name })
             });
             this.companies = this.companies.filter(c => c.id !== comp.id);
         }
     }">

    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">

        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center justify-between text-[13.5px] bg-white">
            <a href="{{ route('adminland.index') }}" class="font-bold text-[#1d2d35] underline decoration-[#8c8881] hover:text-black">
                Adminland
            </a>
            <span class="text-[12.5px] text-[#6d6a65]" x-text="companies.length + ' client &amp; external companies'"></span>
        </div>

        <div class="px-8 sm:px-14 pt-8 pb-16">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em] leading-[1.15]">
                    Manage companies
                </h1>
                <button type="button" @click="addingCompany = !addingCompany" class="px-3.5 py-1.5 rounded-full bg-[#199849] hover:bg-[#127337] text-white text-[13px] font-bold cursor-pointer">
                    + Add a company
                </button>
            </div>

            <form x-show="addingCompany" x-cloak action="{{ route('adminland.companies.store') }}" method="POST" class="mt-4 p-4 rounded-[8px] border border-[#e5e2dc] bg-[#fbfaf8] flex flex-wrap items-center gap-3">
                @csrf
                <input type="text" name="name" x-model="newCompanyName" required placeholder="Company name..." class="flex-1 min-w-[200px] px-3 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[14px]">
                <label class="inline-flex items-center gap-1.5 text-[13px] text-[#1d2d35]">
                    <input type="checkbox" name="is_client" value="1" checked class="rounded border-[#b8b3aa]">
                    <span>Client company</span>
                </label>
                <button type="submit" class="px-4 py-1.5 rounded-[6px] bg-[#1b6ac9] text-white text-[13px] font-semibold cursor-pointer">Add</button>
                <button type="button" @click="addingCompany = false" class="px-3 py-1.5 text-[13px] text-[#6d6a65] cursor-pointer">Cancel</button>
            </form>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                <p class="text-[13.5px] text-[#6d6a65]">
                    Deleting a company won’t delete its people or their access to projects.
                </p>
                <input type="text" x-model="search" placeholder="Filter companies..." class="px-3 py-1 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px] w-48 focus:outline-none focus:border-[#1b6ac9]">
            </div>

            <div class="mt-5 divide-y divide-[#ece9e2]">
                <template x-for="comp in companies.filter(c => !search.trim() || c.name.toLowerCase().includes(search.trim().toLowerCase()))" :key="comp.id">
                    <div class="py-3.5">
                        <div class="flex items-center justify-between gap-4">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-[17px] font-extrabold text-[#1d2d35] leading-snug" x-text="comp.name"></span>
                                    <template x-if="comp.isClient">
                                        <span class="px-2 py-0.5 rounded-[4px] bg-[#9c7338] text-white text-[11px] font-bold leading-none select-none">Client</span>
                                    </template>
                                </div>

                                <template x-if="comp.people && comp.people.length > 0">
                                    <div class="text-[13px] text-[#1d2d35] mt-0.5">
                                        <span x-text="comp.people.length === 1 ? '1 person' : (comp.people.length + ' people')"></span>
                                        <span>(</span><button type="button" @click="togglePeople(comp.id)" class="underline hover:opacity-80 cursor-pointer" x-text="expandedIds[comp.id] ? 'hide them' : 'show them'"></button><span>)</span>
                                    </div>
                                </template>
                            </div>

                            <div class="flex items-center gap-2.5 flex-shrink-0">
                                <button type="button" @click="deleteCompany(comp)" class="p-1.5 text-[#8c8881] hover:text-[#c84b31] transition-colors cursor-pointer" title="Delete company">
                                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                </button>
                                <button type="button" @click="openEditModal(comp)" class="px-3 py-1 rounded-[6px] border border-[#d6d2c9] bg-white hover:bg-[#f2f0ec] text-[13px] text-[#1d2d35] transition-colors cursor-pointer">
                                    Edit
                                </button>
                            </div>
                        </div>

                        <div x-show="expandedIds[comp.id]" x-cloak class="mt-2.5 pl-1 flex flex-wrap items-center gap-3 text-[13.5px] text-[#1d2d35]">
                            <template x-for="(p, pIdx) in comp.people" :key="pIdx">
                                <div class="inline-flex items-center gap-2">
                                    <span class="w-[26px] h-[26px] rounded-full text-white font-bold text-[10.5px] flex items-center justify-center select-none" :class="p.bg" x-text="p.initials"></span>
                                    <span x-text="p.name"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Edit Company Modal -->
    <div x-show="editingCompany" x-cloak @keydown.escape.window="editingCompany = null" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-black/45 transition-opacity" @click="editingCompany = null"></div>
        <div class="relative z-10 w-[500px] max-w-[95vw] rounded-[10px] bg-white border border-[#e5e2dc] shadow-2xl px-7 py-6 text-[#1d2d35]">
            <form @submit.prevent="saveRename()">
                <h2 class="text-[24px] font-extrabold text-[#1d2d35] tracking-[-0.02em] leading-tight" x-text="editingCompany ? ('Edit ' + editingCompany.name) : ''"></h2>
                <div class="mt-4">
                    <label class="block text-[14px] font-bold text-[#1d2d35] mb-1.5" x-text="editingCompany ? ('Rename ' + editingCompany.name + ' to...') : ''"></label>
                    <input type="text" x-ref="renameInput" x-model="renameValue" required class="w-full h-[40px] px-3.5 rounded-[6px] border-[1.5px] border-[#1b6ac9] bg-white text-[14.5px] text-[#1d2d35] focus:outline-none">
                </div>
                <div class="mt-5 flex items-center gap-2">
                    <button type="submit" class="px-4 py-2 rounded-[6px] bg-[#1b6ac9] hover:bg-[#1557a8] text-white font-semibold text-[14px] cursor-pointer">Save</button>
                    <button type="button" @click="editingCompany = null" class="px-4 py-2 rounded-[6px] border border-[#d6d2c9] bg-white hover:bg-[#f6f4f0] text-[#1d2d35] text-[14px] cursor-pointer">Never mind</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

