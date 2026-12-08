@extends('layouts.app')

@section('title', 'Trash - Adminland')

@section('content')
<div class="max-w-[820px] mx-auto pb-20 font-sans text-[#1d2d35]">
    <div class="bg-white rounded-t-[10px] border border-[#e5e2dc] shadow-[0_1px_4px_rgba(0,0,0,0.04)] min-h-[calc(100vh-84px)] overflow-hidden">
        <div class="px-5 py-2.5 border-b border-[#ece9e2] flex items-center justify-between text-[13.5px]">
            <a href="{{ route('adminland.index') }}" class="font-bold text-[#1d2d35] underline decoration-[#8c8881] hover:text-black">Adminland</a>
            <span class="text-[12.5px] text-[#6d6a65]">{{ $trashedProjects->count() }} in trash</span>
        </div>

        <div class="px-8 sm:px-14 pt-8 pb-16 space-y-8">
            <div>
                <h1 class="text-[28px] sm:text-[32px] font-extrabold text-[#1d2d35] tracking-[-0.025em]">Everything in the trash</h1>
                <p class="text-[14.5px] text-[#6d6a65] mt-1">Restore trashed projects at any time, or permanently remove them.</p>
            </div>

            @if(session('success'))
                <div class="px-4 py-2.5 rounded-[8px] bg-[#f0fdf4] border border-[#bbf7d0] text-[#166534] text-[13.5px] font-semibold">{{ session('success') }}</div>
            @endif

            <div>
                <h2 class="text-[16px] font-extrabold text-[#1d2d35] pb-2 border-b border-[#ece9e2]">Trashed Projects ({{ $trashedProjects->count() }})</h2>
                <div class="divide-y divide-[#ece9e2]">
                    @forelse($trashedProjects as $proj)
                        <div class="py-3.5 flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-[15.5px] font-bold text-[#1d2d35]">{{ $proj->name }}</div>
                                <div class="text-[12.5px] text-[#6d6a65]">
                                    Moved to trash {{ $proj->trashed_at ? $proj->trashed_at->timezone('Asia/Kolkata')->format('M j, Y · g:ia') : 'recently' }}
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <form action="{{ route('adminland.trash.restore', $proj->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded-[6px] bg-[#199849] hover:bg-[#127337] text-white text-[13px] font-semibold cursor-pointer">Restore</button>
                                </form>
                                <form action="{{ route('projects.destroy', [$proj->id, 'permanent' => 1]) }}" method="POST" onsubmit="return confirm('Permanently delete this project and all its contents?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1 rounded-[6px] border border-[#fca5a5] text-[#c84b31] hover:bg-[#fef2f2] text-[13px] font-semibold cursor-pointer">Delete forever</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-[14px] text-[#6d6a65]">The trash is empty. Nice and tidy!</p>
                    @endforelse
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between pb-2 border-b border-[#ece9e2]">
                    <h2 class="text-[16px] font-extrabold text-[#1d2d35]">Recently Archived Projects</h2>
                    <a href="{{ route('projects.index', ['archived' => 1]) }}" class="text-[13px] text-[#1b6ac9] hover:underline">View all archived →</a>
                </div>
                <div class="divide-y divide-[#ece9e2]">
                    @forelse($archivedProjects as $arch)
                        <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('projects.show', $arch->id) }}" class="text-[14.5px] font-bold text-[#1d2d35] hover:text-[#1b6ac9]">{{ $arch->name }}</a>
                                <div class="text-[12px] text-[#6d6a65]">
                                    Archived {{ $arch->archived_by ? 'by ' . $arch->archived_by . ' ' : '' }}{{ $arch->archived_at ? 'on ' . $arch->archived_at->format('M j, Y') : '' }}
                                </div>
                            </div>
                            <form action="{{ route('projects.unarchive', $arch->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1 rounded-[6px] border border-[#d8d4cc] bg-white hover:bg-[#f6f4f0] text-[12.5px] font-medium cursor-pointer">Unarchive</button>
                            </form>
                        </div>
                    @empty
                        <p class="py-6 text-[14px] text-[#6d6a65]">No archived projects.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
