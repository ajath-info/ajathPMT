@extends('layouts.app')

@section('title', 'Manage Public Items - Adminland')

@section('content')
<div class="max-w-[820px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center text-[13.5px]">
            <a href="{{ route('adminland.index') }}" class="font-bold text-[#1d2d35] underline decoration-[#8c8881] hover:text-black">Adminland</a>
        </div>

        <div class="px-8 sm:px-14 pt-8 pb-16 space-y-8">
            <div>
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">Manage public &amp; shared items</h1>
                <p class="text-[14.5px] text-[#6d6a65] mt-1">Review client-visible documents and external Doors linked across <strong>{{ $org->name }}</strong>.</p>
            </div>

            <div>
                <h2 class="text-[16px] font-extrabold text-[#1d2d35] pb-2 border-b border-[#ece9e2]">External Links / Doors ({{ $doors->count() }})</h2>
                <div class="divide-y divide-[#ece9e2]">
                    @forelse($doors as $door)
                        <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ $door->url }}" target="_blank" rel="noopener noreferrer" class="text-[14.5px] font-bold text-[#1b6ac9] hover:underline">{{ $door->title }} ↗</a>
                                <div class="text-[12.5px] text-[#6d6a65]">{{ $door->project->name ?? 'Project' }} &middot; {{ $door->url }}</div>
                            </div>
                            <form action="{{ route('projects.doors.destroy', [$door->project_id, $door->id]) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded border border-[#fca5a5] text-[#c84b31] text-[12px] font-semibold cursor-pointer">Remove</button>
                            </form>
                        </div>
                    @empty
                        <p class="py-5 text-[14px] text-[#6d6a65]">No external Doors configured yet.</p>
                    @endforelse
                </div>
            </div>

            <div>
                <h2 class="text-[16px] font-extrabold text-[#1d2d35] pb-2 border-b border-[#ece9e2]">Client-Shared Documents ({{ $clientVisibleDocs->count() }})</h2>
                <div class="divide-y divide-[#ece9e2]">
                    @forelse($clientVisibleDocs as $doc)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('projects.docs', ['id' => $doc->project_id, 'doc_id' => $doc->id]) }}" class="text-[14.5px] font-bold text-[#1d2d35] hover:text-[#1b6ac9]">{{ $doc->title }}</a>
                                <div class="text-[12.5px] text-[#6d6a65]">{{ $doc->project->name ?? 'Project' }} &middot; {{ $doc->author->name ?? 'Team' }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="py-5 text-[14px] text-[#6d6a65]">No individually shared public documents right now.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
