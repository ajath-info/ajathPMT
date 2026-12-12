@props([
    'name' => 'content',
    'value' => '',
    'placeholder' => 'Type here...',
    'minHeight' => '130px',
    'required' => false,
    'media' => true,
    'stickyToolbar' => false,
    'borderless' => false,
    'inputId' => null,
    'onChange' => null,
])

@php
    $editorUid = $inputId ?: ('bc_ed_' . \Illuminate\Support\Str::random(8));
    $initialHtml = (string) ($value ?? '');
    if ($initialHtml !== '' && !\App\Support\RichText::isHtml($initialHtml)) {
        $initialHtml = nl2br(e($initialHtml), false);
    } elseif ($initialHtml !== '') {
        $initialHtml = \App\Support\RichText::sanitize($initialHtml);
    }
@endphp

<div x-data="window.bcRichEditor({
        initialHtml: {{ \Illuminate\Support\Js::from($initialHtml, JSON_INVALID_UTF8_SUBSTITUTE) }},
        required: {{ $required ? 'true' : 'false' }},
        uploadUrl: '{{ route('editor.upload') }}'
    })"
     x-init="init($refs.editable, $refs.hiddenField, $el)"
     @bc-rich-change="{{ $onChange ?? '' }}"
     class="{{ $borderless ? 'flex-1 flex flex-col' : 'rounded-[8px] border border-[#d8d4cc] focus-within:border-[#1b6ac9] bg-white' }}">

    {{-- Hidden synced form field --}}
    <textarea x-ref="hiddenField"
              name="{{ $name }}"
              class="hidden"
              tabindex="-1"
              aria-hidden="true">{{ $initialHtml }}</textarea>

    {{-- Hidden File Inputs (Image & Any Attachment) --}}
    @if($media)
        <input type="file" x-ref="imgFileInput" accept="image/*" class="hidden" @change="handleFileSelect($event, true)">
        <input type="file" x-ref="attachFileInput" class="hidden" @change="handleFileSelect($event, false)">
    @endif

    {{-- Basecamp 17-Icon Rich Text Toolbar --}}
    <div class="{{ $stickyToolbar ? 'px-4 sm:px-14 py-2.5 sticky top-[45px] z-20 bg-white' : 'px-3 py-2 bg-white rounded-t-[8px]' }} border-b border-[#ece9e2] flex flex-wrap items-center justify-between gap-2 text-[#1d2d35] select-none relative">
        <div class="flex flex-wrap items-center gap-1 sm:gap-1.5 text-[#1d2d35]">
            @if($media)
                {{-- 1. Image --}}
                <button type="button"
                        @mousedown.prevent="saveSelection()"
                        @click="$refs.imgFileInput.click()"
                        class="p-1.5 rounded hover:bg-[#f2f0ec] transition-colors cursor-pointer inline-flex items-center"
                        title="Insert image (or drag & drop / paste)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <circle cx="8.5" cy="9.5" r="1.5"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 15l-5-5L5 20"/>
                    </svg>
                </button>

                {{-- 2. Paperclip Attachment --}}
                <button type="button"
                        @mousedown.prevent="saveSelection()"
                        @click="$refs.attachFileInput.click()"
                        class="p-1.5 rounded hover:bg-[#f2f0ec] transition-colors cursor-pointer inline-flex items-center"
                        title="Attach a file">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                    </svg>
                </button>

                <span class="h-4 w-px bg-[#e5e2dc] mx-0.5"></span>
            @endif

            {{-- 3. Bold --}}
            <button type="button"
                    @mousedown.prevent="exec('bold')"
                    :class="active.bold ? 'bg-[#dbeafe] text-[#1b6ac9]' : 'hover:bg-[#f2f0ec]'"
                    class="w-7 h-7 rounded font-extrabold text-[13.5px] transition-colors cursor-pointer inline-flex items-center justify-center leading-none"
                    title="Bold (Ctrl+B)">B</button>

            {{-- 4. Italic --}}
            <button type="button"
                    @mousedown.prevent="exec('italic')"
                    :class="active.italic ? 'bg-[#dbeafe] text-[#1b6ac9]' : 'hover:bg-[#f2f0ec]'"
                    class="w-7 h-7 rounded italic font-serif font-semibold text-[14.5px] transition-colors cursor-pointer inline-flex items-center justify-center leading-none"
                    title="Italic (Ctrl+I)">I</button>

            {{-- 5. Strikethrough --}}
            <button type="button"
                    @mousedown.prevent="exec('strikeThrough')"
                    :class="active.strike ? 'bg-[#dbeafe] text-[#1b6ac9]' : 'hover:bg-[#f2f0ec]'"
                    class="w-7 h-7 rounded line-through font-semibold text-[13.5px] transition-colors cursor-pointer inline-flex items-center justify-center leading-none"
                    title="Strikethrough">S</button>

            {{-- 6. Heading Tt Dropdown --}}
            <div class="relative" @click.outside="if (openMenu === 'heading') openMenu = null">
                <button type="button"
                        @mousedown.prevent="saveSelection(); openMenu = (openMenu === 'heading' ? null : 'heading')"
                        :class="openMenu === 'heading' || active.heading ? 'bg-[#dbeafe] text-[#1b6ac9]' : 'hover:bg-[#f2f0ec]'"
                        class="px-1.5 h-7 rounded font-semibold text-[12.5px] transition-colors cursor-pointer inline-flex items-center gap-0.5 leading-none"
                        title="Text style / Heading">
                    <span>Tt</span>
                    <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="openMenu === 'heading'" x-cloak
                     class="absolute left-0 top-[calc(100%+4px)] w-[170px] rounded-[8px] bg-white border border-[#dfe3e8] shadow-[0_8px_24px_rgba(0,0,0,0.14)] py-1 z-40 text-left">
                    <button type="button" @mousedown.prevent="applyHeading('P')" class="w-full text-left px-3 py-1.5 hover:bg-[#f2f4f7] text-[13px] text-[#1d2d35] cursor-pointer">Normal text</button>
                    <button type="button" @mousedown.prevent="applyHeading('H2')" class="w-full text-left px-3 py-1.5 hover:bg-[#f2f4f7] text-[17px] font-extrabold text-[#1d2d35] cursor-pointer">Large heading</button>
                    <button type="button" @mousedown.prevent="applyHeading('H3')" class="w-full text-left px-3 py-1.5 hover:bg-[#f2f4f7] text-[14.5px] font-bold text-[#1d2d35] cursor-pointer">Subheading</button>
                </div>
            </div>

            {{-- 7. Text Color & Highlight Dropdown --}}
            <div class="relative" @click.outside="if (openMenu === 'color') openMenu = null">
                <button type="button"
                        @mousedown.prevent="saveSelection(); openMenu = (openMenu === 'color' ? null : 'color')"
                        :class="openMenu === 'color' ? 'bg-[#dbeafe] text-[#1b6ac9]' : 'hover:bg-[#f2f0ec]'"
                        class="px-1.5 h-7 rounded transition-colors cursor-pointer inline-flex items-center gap-0.5"
                        title="Text color & highlight">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11l-8-8-8.6 8.6a2 2 0 000 2.8l5.2 5.2c.8.8 2 .8 2.8 0L19 11zM5 2l5 5M2 13h15M20 16s2 2.2 2 3.5a2 2 0 11-4 0c0-1.3 2-3.5 2-3.5z"/>
                    </svg>
                    <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="openMenu === 'color'" x-cloak
                     class="absolute left-0 top-[calc(100%+4px)] w-[216px] rounded-[10px] bg-white border border-[#dfe3e8] shadow-[0_8px_24px_rgba(0,0,0,0.14)] p-2.5 z-40 space-y-2.5 text-left">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase tracking-wide text-[#6d6a65] mb-1.5">Text color</div>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="c in textColors" :key="'tc_' + c.hex">
                                <button type="button"
                                        @mousedown.prevent="applyColor('foreColor', c.hex)"
                                        :title="c.name"
                                        :style="'background-color:' + c.hex"
                                        class="w-6 h-6 rounded-full border border-black/15 hover:scale-110 transition-transform cursor-pointer"></button>
                            </template>
                        </div>
                    </div>
                    <div class="border-t border-[#ece9e2] pt-2">
                        <div class="text-[10.5px] font-bold uppercase tracking-wide text-[#6d6a65] mb-1.5">Highlight</div>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="h in highlightColors" :key="'hc_' + h.hex">
                                <button type="button"
                                        @mousedown.prevent="applyColor('hiliteColor', h.hex)"
                                        :title="h.name"
                                        :style="'background-color:' + (h.hex === 'transparent' ? '#ffffff' : h.hex)"
                                        class="w-6 h-6 rounded-full border border-black/20 hover:scale-110 transition-transform cursor-pointer flex items-center justify-center text-[10px] font-bold text-[#6d6a65]"
                                        x-text="h.hex === 'transparent' ? '×' : ''"></button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 8. Link Popover --}}
            <div class="relative" @click.outside="if (openMenu === 'link') openMenu = null">
                <button type="button"
                        @mousedown.prevent="openLinkPopover()"
                        :class="openMenu === 'link' ? 'bg-[#dbeafe] text-[#1b6ac9]' : 'hover:bg-[#f2f0ec]'"
                        class="p-1.5 rounded transition-colors cursor-pointer inline-flex items-center"
                        title="Insert link">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                    </svg>
                </button>
                <div x-show="openMenu === 'link'" x-cloak
                     class="absolute left-0 top-[calc(100%+4px)] w-[275px] rounded-[10px] bg-white border border-[#dfe3e8] shadow-[0_8px_24px_rgba(0,0,0,0.16)] p-3 z-40 space-y-2 text-left">
                    <div class="text-[11.5px] font-bold text-[#1d2d35]">Insert link</div>
                    <input type="url"
                           x-ref="linkUrlInput"
                           x-model="linkUrl"
                           @keydown.enter.prevent="applyLink()"
                           placeholder="https://example.com"
                           class="w-full px-2.5 py-1.5 rounded-[6px] border border-[#d8d4cc] text-[12.5px] text-[#1d2d35] focus:outline-none focus:border-[#1b6ac9]">
                    <input type="text"
                           x-model="linkLabel"
                           @keydown.enter.prevent="applyLink()"
                           placeholder="Link text (optional)"
                           class="w-full px-2.5 py-1.5 rounded-[6px] border border-[#d8d4cc] text-[12.5px] text-[#1d2d35] focus:outline-none focus:border-[#1b6ac9]">
                    <div class="flex items-center justify-between gap-2 pt-0.5">
                        <button type="button" @click="applyLink()" class="px-3 py-1 rounded-[6px] bg-[#1b6ac9] hover:bg-[#1557a8] text-white text-[12px] font-semibold cursor-pointer">Apply</button>
                        <button type="button" @click="removeLink()" class="px-2.5 py-1 rounded-[6px] hover:bg-[#f2f0ec] text-[#6d6a65] text-[12px] cursor-pointer">Unlink</button>
                    </div>
                </div>
            </div>

            <span class="h-4 w-px bg-[#e5e2dc] mx-0.5"></span>

            {{-- 9. Quote --}}
            <button type="button"
                    @mousedown.prevent="toggleQuote()"
                    :class="active.quote ? 'bg-[#dbeafe] text-[#1b6ac9]' : 'hover:bg-[#f2f0ec]'"
                    class="w-7 h-7 rounded font-serif font-extrabold text-[17px] transition-colors cursor-pointer inline-flex items-center justify-center leading-none"
                    title="Quote">”</button>

            {{-- 10. Code --}}
            <button type="button"
                    @mousedown.prevent="toggleCode()"
                    :class="active.code ? 'bg-[#dbeafe] text-[#1b6ac9]' : 'hover:bg-[#f2f0ec]'"
                    class="px-1.5 h-7 rounded font-mono text-[12px] font-bold transition-colors cursor-pointer inline-flex items-center justify-center leading-none"
                    title="Code / Code block">&lt;&gt;</button>

            {{-- 11. Bullet list --}}
            <button type="button"
                    @mousedown.prevent="exec('insertUnorderedList')"
                    :class="active.ul ? 'bg-[#dbeafe] text-[#1b6ac9]' : 'hover:bg-[#f2f0ec]'"
                    class="p-1.5 rounded transition-colors cursor-pointer inline-flex items-center"
                    title="Bullet list">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
                </svg>
            </button>

            {{-- 12. Numbered list --}}
            <button type="button"
                    @mousedown.prevent="exec('insertOrderedList')"
                    :class="active.ol ? 'bg-[#dbeafe] text-[#1b6ac9]' : 'hover:bg-[#f2f0ec]'"
                    class="p-1.5 rounded transition-colors cursor-pointer inline-flex items-center"
                    title="Numbered list">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6h11M10 12h11M10 18h11M4 6h1v4M4 10h2M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/>
                </svg>
            </button>

            {{-- 13. Table Picker --}}
            <div class="relative" @click.outside="if (openMenu === 'table') openMenu = null">
                <button type="button"
                        @mousedown.prevent="saveSelection(); openMenu = (openMenu === 'table' ? null : 'table')"
                        :class="openMenu === 'table' ? 'bg-[#dbeafe] text-[#1b6ac9]' : 'hover:bg-[#f2f0ec]'"
                        class="p-1.5 rounded transition-colors cursor-pointer inline-flex items-center"
                        title="Insert table">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <rect x="3" y="3" width="18" height="18" rx="2"/>
                        <path d="M3 12h18M12 3v18"/>
                    </svg>
                </button>
                <div x-show="openMenu === 'table'" x-cloak
                     class="absolute left-0 top-[calc(100%+4px)] w-[180px] rounded-[10px] bg-white border border-[#dfe3e8] shadow-[0_8px_24px_rgba(0,0,0,0.14)] p-2.5 z-40 space-y-2 text-left">
                    <div class="text-[11px] font-bold text-[#1d2d35]">Insert table</div>
                    <div class="grid grid-cols-2 gap-1.5 text-[12px]">
                        <button type="button" @mousedown.prevent="insertTable(2, 2)" class="px-2 py-1 rounded border border-[#e5e2dc] hover:bg-[#f2f4f7] text-[#1d2d35] cursor-pointer">2 × 2</button>
                        <button type="button" @mousedown.prevent="insertTable(3, 3)" class="px-2 py-1 rounded border border-[#e5e2dc] hover:bg-[#f2f4f7] text-[#1d2d35] cursor-pointer">3 × 3</button>
                        <button type="button" @mousedown.prevent="insertTable(4, 3)" class="px-2 py-1 rounded border border-[#e5e2dc] hover:bg-[#f2f4f7] text-[#1d2d35] cursor-pointer">4 × 3</button>
                        <button type="button" @mousedown.prevent="insertTable(4, 4)" class="px-2 py-1 rounded border border-[#e5e2dc] hover:bg-[#f2f4f7] text-[#1d2d35] cursor-pointer">4 × 4</button>
                    </div>
                </div>
            </div>

            {{-- 14. Horizontal Divider Line --}}
            <button type="button"
                    @mousedown.prevent="insertDivider()"
                    class="p-1.5 rounded hover:bg-[#f2f0ec] transition-colors cursor-pointer inline-flex items-center"
                    title="Insert horizontal line">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M6 7h12M3 12h18M6 17h12"/>
                </svg>
            </button>

            @if($media)
                {{-- 15. Voice Recording (Microphone) --}}
                <button type="button"
                        @mousedown.prevent="saveSelection()"
                        @click="recording ? stopRecording(true) : startRecording()"
                        :class="recording ? 'bg-[#fee2e2] text-[#dc2626]' : 'hover:bg-[#f2f0ec]'"
                        class="p-1.5 rounded transition-colors cursor-pointer inline-flex items-center"
                        :title="recording ? 'Stop & insert voice clip' : 'Record voice clip'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 1a3 3 0 00-3 3v8a3 3 0 006 0V4a3 3 0 00-3-3z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 10v2a7 7 0 01-14 0v-2M12 19v4M8 23h8"/>
                    </svg>
                </button>
            @endif
        </div>

        {{-- 16 & 17. Undo / Redo --}}
        <div class="flex items-center gap-1 text-[#8c8881]">
            <button type="button"
                    @mousedown.prevent="exec('undo')"
                    class="p-1.5 rounded hover:bg-[#f2f0ec] hover:text-[#1d2d35] transition-colors cursor-pointer inline-flex items-center"
                    title="Undo (Ctrl+Z)">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a5 5 0 015 5v2M3 10l4-4M3 10l4 4"/>
                </svg>
            </button>
            <button type="button"
                    @mousedown.prevent="exec('redo')"
                    class="p-1.5 rounded hover:bg-[#f2f0ec] hover:text-[#1d2d35] transition-colors cursor-pointer inline-flex items-center"
                    title="Redo (Ctrl+Y)">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 10H11a5 5 0 00-5 5v2M21 10l-4-4M21 10l-4 4"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Live Voice Recording Status Bar --}}
    <div x-show="recording" x-cloak
         class="px-3.5 py-2 bg-[#fef2f2] border-b border-[#fecaca] flex items-center justify-between gap-2 text-[12.5px]">
        <div class="flex items-center gap-2 text-[#b91c1c] font-semibold">
            <span class="w-2.5 h-2.5 rounded-full bg-[#dc2626] animate-pulse"></span>
            <span>Recording voice note...</span>
            <span class="font-mono text-[#6d6a65]" x-text="Math.floor(recordSec / 60) + ':' + String(recordSec % 60).padStart(2, '0')"></span>
        </div>
        <div class="flex items-center gap-1.5">
            <button type="button" @click="stopRecording(true)" class="px-2.5 py-1 rounded-full bg-[#199849] hover:bg-[#147a3a] text-white font-bold text-[11.5px] cursor-pointer">Insert clip</button>
            <button type="button" @click="stopRecording(false)" class="px-2.5 py-1 rounded-full border border-[#d8d4cc] bg-white text-[#6d6a65] text-[11.5px] cursor-pointer">Cancel</button>
        </div>
    </div>

    {{-- Inline Upload / Error Status Banner --}}
    <div x-show="statusMsg" x-cloak
         :class="statusError ? 'bg-[#fef2f2] text-[#b91c1c] border-[#fecaca]' : 'bg-[#eff6ff] text-[#1d4ed8] border-[#bfdbfe]'"
         class="px-3.5 py-1.5 border-b text-[12px] font-medium flex items-center justify-between gap-2">
        <span x-text="statusMsg"></span>
        <button type="button" @click="statusMsg = ''" class="text-xs opacity-70 hover:opacity-100 cursor-pointer">✕</button>
    </div>

    {{-- True WYSIWYG Contenteditable Area --}}
    <div id="{{ $editorUid }}"
         x-ref="editable"
         contenteditable="true"
         role="textbox"
         aria-multiline="true"
         data-placeholder="{{ $placeholder }}"
         @input="sync()"
         @keyup="updateActiveStates(); sync()"
         @mouseup="updateActiveStates()"
         @focus="updateActiveStates()"
         @paste="handlePaste($event)"
         @drop.prevent="handleDrop($event)"
         @dragover.prevent
         @keydown.tab.prevent="exec($event.shiftKey ? 'outdent' : 'indent')"
         style="min-height: {{ $minHeight }};"
         class="bc-rich-editable bc-rich-content w-full {{ $borderless ? 'px-4 sm:px-14 pt-5 sm:pt-6 pb-8 flex-1 text-[15.5px]' : 'px-4 py-3.5 text-[14.5px] rounded-b-[8px]' }} text-[#1d2d35] leading-[1.55] focus:outline-none overflow-y-auto break-words"></div>
</div>
