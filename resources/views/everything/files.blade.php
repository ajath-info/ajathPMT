@extends('layouts.app')

@section('title', 'All Docs & Files - Everything')

@section('content')
@php
    $fmtSize = function ($b) {
        $b = (int) $b;
        if ($b <= 0) return '';
        if ($b >= 1048576) return number_format($b / 1048576, 2) . ' MB';
        if ($b >= 1024) return number_format($b / 1024, 1) . ' KB';
        return $b . ' B';
    };
@endphp
<div class="max-w-[960px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center gap-1.5 text-[13.5px]">
            <a href="{{ route('everything.index') }}" class="font-bold text-[#1d2d35] underline">Everything</a>
            <span class="text-[#8c8881]">‹</span>
            <span>All Docs &amp; Files</span>
        </div>

        <div class="px-7 sm:px-12 pt-8 pb-16">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">All Docs &amp; Files</h1>
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    <select name="type" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px]">
                        <option value="all" @selected($typeFilter === 'all')>All types</option>
                        <option value="pdf" @selected($typeFilter === 'pdf')>PDFs</option>
                        <option value="image" @selected($typeFilter === 'image')>Images</option>
                        <option value="doc" @selected($typeFilter === 'doc')>Documents</option>
                        <option value="sheet" @selected($typeFilter === 'sheet')>Spreadsheets</option>
                        <option value="media" @selected($typeFilter === 'media')>Audio &amp; Video</option>
                    </select>
                    <select name="project_id" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px] max-w-[190px]">
                        <option value="">All projects</option>
                        @foreach($projects as $p)
                            <option value="{{ $p->id }}" @selected((string) request('project_id') === (string) $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Filter filename..." class="px-3 py-1.5 rounded-[6px] border border-[#d8d4cc] bg-white text-[13px] w-40">
                    <label class="inline-flex items-center gap-1 text-[12.5px] text-[#6d6a65]">
                        <input type="checkbox" name="archived" value="1" onchange="this.form.submit()" @checked($includeArchived)>
                        <span>Archived</span>
                    </label>
                </form>
            </div>

            <div class="mt-6 divide-y divide-[#ece9e2]">
                @forelse($files as $f)
                    @php $ext = strtoupper(pathinfo($f->title, PATHINFO_EXTENSION) ?: 'DOC'); $sz = $fmtSize($f->file_size); @endphp
                    <a href="{{ route('projects.docs', ['id' => $f->project_id, 'doc_id' => $f->id]) }}" class="py-3 flex items-center justify-between gap-3 hover:bg-[#fbfaf8] px-2 -mx-2 rounded">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-10 h-11 rounded bg-[#f2f0ec] border border-[#e5e2dc] text-[10px] font-extrabold text-[#6d6a65] flex items-center justify-center shrink-0">{{ substr($ext, 0, 4) }}</span>
                            <div class="min-w-0">
                                <div class="text-[14.5px] font-bold text-[#1d2d35] truncate">{{ $f->title }}</div>
                                <div class="text-[12.5px] text-[#6d6a65] truncate">
                                    <strong>{{ $f->project->name ?? 'Project' }}</strong>
                                    @if($f->folder_name) / {{ $f->folder_name }} @endif
                                    &middot; {{ $f->author->name ?? 'Team' }} &middot; {{ $f->created_at?->timezone('Asia/Kolkata')->format('M j, Y') }}
                                    @if($sz) &middot; {{ $sz }} @endif
                                </div>
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="py-10 text-center text-[#6d6a65]">No files match your filter.</p>
                @endforelse
            </div>

            <div class="mt-6">{{ $files->links() }}</div>
        </div>
    </div>
</div>
@endsection
