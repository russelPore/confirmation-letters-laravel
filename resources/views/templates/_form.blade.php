{{-- Copy the entire form content from templates.edit.blade.php --}}
{{-- This is the drag-and-drop editor with all the functionality --}}
<form method="POST"
      action="{{ isset($template->id) ? route('templates.update', $template) : route('templates.store') }}"
      id="template-form">
    @csrf
    @if(isset($template->id)) @method('PUT') @endif

    @section('header-actions')
@isset($template)
<a href="{{ route('templates.preview', $template) }}" target="_blank"
    class="inline-flex items-center gap-2 border border-gray-300 text-gray-700 text-sm px-4 py-2 rounded-lg hover:bg-gray-50 transition">
    👁 Preview
</a>
@endisset
@endsection

@push('styles')
<style>
    /* Drag-and-drop component styles */
    .component-block {
        cursor: grab;
        transition: all 0.2s;
    }

    .component-block:active {
        cursor: grabbing;
    }

    .component-block.sortable-ghost {
        opacity: 0.4;
        background: #dbeafe;
        border: 2px dashed #3b82f6;
    }

    .component-block.sortable-chosen {
        box-shadow: 0 8px 25px -5px rgba(59, 130, 246, 0.4);
        transform: scale(1.02);
    }

    .placeholder-chip {
        cursor: pointer;
        user-select: none;
    }

    .placeholder-chip:hover {
        background: #3b82f6;
        color: white;
    }

    /* Rich editor styles */
    #letter-editor {
        min-height: 400px;
        outline: none;
    }

    #letter-editor:focus {
        outline: none;
    }
</style>
@endpush

@section('content')
<form method="POST"
    action="{{ isset($template) ? route('templates.update', $template) : route('templates.store') }}"
    id="template-form">
    @csrf
    @isset($template) @method('PUT') @endisset

    <div class="grid grid-cols-1 xl:grid-cols-4 gap-6">

        {{-- ===== LEFT PANEL: Settings ===== --}}
        <div class="xl:col-span-1 space-y-5">

            {{-- Basic Info --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <h3 class="font-semibold text-gray-700 text-sm mb-4 uppercase tracking-wide">Template Settings</h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $template->name ?? '') }}" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Category</label>
                        <select name="category"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                            @foreach(['confirmation'=>'Confirmation','offer'=>'Offer Letter','warning'=>'Warning Letter','general'=>'General'] as $val=>$lbl)
                            <option value="{{ $val }}" {{ old('category', $template->category ?? 'confirmation') === $val ? 'selected' : '' }}>
                                {{ $lbl }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Description</label>
                        <textarea name="description" rows="2"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none resize-none">{{ old('description', $template->description ?? '') }}</textarea>
                    </div>
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-medium text-gray-600">Set as Default</label>
                        <input type="checkbox" name="is_default" value="1"
                            {{ old('is_default', $template->is_default ?? false) ? 'checked' : '' }}
                            class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                    </div>
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-medium text-gray-600">Active</label>
                        <input type="checkbox" name="is_active" value="1"
                            {{ old('is_active', $template->is_active ?? true) ? 'checked' : '' }}
                            class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            {{-- Draggable Component Blocks --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5"
                x-data="componentEditor()">
                <h3 class="font-semibold text-gray-700 text-sm mb-1 uppercase tracking-wide">Letter Components</h3>
                <p class="text-xs text-gray-400 mb-3">Drag to reorder sections</p>

                <div id="component-list" class="space-y-2">
                    <template x-for="(comp, index) in components" :key="comp.id">
                        <div class="component-block bg-gray-50 border border-gray-200 rounded-lg px-3 py-2.5
                                    flex items-center gap-3 text-sm text-gray-700"
                            :data-id="comp.id">
                            <span class="text-gray-300 cursor-grab">⠿⠿</span>
                            <span x-text="comp.label" class="flex-1 font-medium"></span>
                            <label class="flex items-center gap-1 text-xs text-gray-400 cursor-pointer">
                                <input type="checkbox" x-model="comp.enabled"
                                    class="w-3.5 h-3.5 rounded border-gray-300 text-blue-600">
                                On
                            </label>
                        </div>
                    </template>
                </div>

                <input type="hidden" name="components" :value="JSON.stringify(components)" x-ref="componentsInput">
            </div>

            {{-- Placeholder reference --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <h3 class="font-semibold text-gray-700 text-sm mb-3 uppercase tracking-wide">Available Placeholders</h3>
                <p class="text-xs text-gray-400 mb-3">Click to insert into editor</p>

                @foreach($availablePlaceholders as $group => $tokens)
                <div class="mb-3">
                    <p class="text-xs font-semibold text-gray-500 uppercase mb-1">{{ $group }}</p>
                    <div class="flex flex-wrap gap-1">
                        @foreach($tokens as $token => $desc)
                        <button type="button"
                            onclick="insertPlaceholder('{{ $token }}')"
                            title="{{ $desc }}"
                            class="placeholder-chip text-xs bg-blue-50 text-blue-700 border border-blue-200 rounded px-2 py-0.5 transition font-mono">
                            {{ $token }}
                        </button>
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- ===== RIGHT PANEL: Rich HTML Editor ===== --}}
        <div class="xl:col-span-3">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">

                {{-- Toolbar --}}
                <div class="flex items-center gap-1 px-4 py-2 bg-gray-50 border-b border-gray-200 flex-wrap">
                    @php
                    $btns = [
                    ['cmd'=>'bold', 'icon'=>'B', 'title'=>'Bold', 'class'=>'font-bold'],
                    ['cmd'=>'italic', 'icon'=>'I', 'title'=>'Italic', 'class'=>'italic'],
                    ['cmd'=>'underline', 'icon'=>'U', 'title'=>'Underline', 'class'=>'underline'],
                    ];
                    @endphp
                    @foreach($btns as $btn)
                    <button type="button" onclick="execCmd('{{ $btn['cmd'] }}')"
                        title="{{ $btn['title'] }}"
                        class="w-8 h-8 rounded hover:bg-gray-200 transition text-sm text-gray-700 {{ $btn['class'] }}">
                        {{ $btn['icon'] }}
                    </button>
                    @endforeach

                    <div class="w-px h-5 bg-gray-300 mx-1"></div>

                    <button type="button" onclick="execCmd('justifyLeft')"
                        class="w-8 h-8 rounded hover:bg-gray-200 transition text-xs">≡L</button>
                    <button type="button" onclick="execCmd('justifyCenter')"
                        class="w-8 h-8 rounded hover:bg-gray-200 transition text-xs">≡C</button>
                    <button type="button" onclick="execCmd('justifyRight')"
                        class="w-8 h-8 rounded hover:bg-gray-200 transition text-xs">≡R</button>

                    <div class="w-px h-5 bg-gray-300 mx-1"></div>

                    <select onchange="execCmd('fontSize', this.value); this.value='';"
                        class="text-xs border border-gray-300 rounded px-1 py-1 outline-none h-8">
                        <option value="">Size</option>
                        @foreach([1=>'Tiny',2=>'Small',3=>'Normal',4=>'Medium',5=>'Large',6=>'X-Large',7=>'Huge'] as $v=>$l)
                        <option value="{{ $v }}">{{ $l }}</option>
                        @endforeach
                    </select>

                    <select onchange="execCmd('formatBlock', this.value); this.value='';"
                        class="text-xs border border-gray-300 rounded px-1 py-1 outline-none h-8">
                        <option value="">Format</option>
                        <option value="p">Paragraph</option>
                        <option value="h1">Heading 1</option>
                        <option value="h2">Heading 2</option>
                        <option value="h3">Heading 3</option>
                        <option value="blockquote">Blockquote</option>
                    </select>

                    <div class="w-px h-5 bg-gray-300 mx-1"></div>

                    <label class="flex items-center gap-1 text-xs text-gray-600 cursor-pointer">
                        <input type="checkbox" id="toggleSource" onchange="toggleSourceMode(this.checked)"
                            class="w-3.5 h-3.5 rounded">
                        HTML Source
                    </label>
                </div>

                {{-- Editor area --}}
                <div class="relative">
                    {{-- Visual editor --}}
                    <div id="letter-editor"
                        contenteditable="true"
                        class="px-8 py-6 min-h-[600px] text-sm text-gray-800 leading-relaxed focus:outline-none"
                        style="font-family: Arial, sans-serif;"
                        oninput="syncEditorToTextarea()">
                        {!! old('content', $template->content ?? '') !!}
                    </div>

                    {{-- Source editor (hidden by default) --}}
                    <textarea id="source-editor"
                        class="hidden w-full px-8 py-6 min-h-[600px] font-mono text-xs text-gray-700 border-0 focus:ring-0 outline-none resize-none bg-gray-900 text-green-400"
                        oninput="syncSourceToEditor()"></textarea>
                </div>

                {{-- Hidden field for form submission --}}
                <input type="hidden" name="content" id="content-field" value="{{ old('content', $template->content ?? '') }}">

                {{-- Submit bar --}}
                <div class="flex items-center justify-between px-5 py-4 bg-gray-50 border-t border-gray-200">
                    <a href="{{ route('templates.index') }}" class="text-sm text-gray-500 hover:text-gray-700">
                        ← Back to templates
                    </a>
                    <div class="flex gap-3">
                        @isset($template)
                        <a href="{{ route('templates.preview', $template) }}" target="_blank"
                            class="text-sm border border-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-50 transition">
                            Preview
                        </a>
                        @endisset
                        <button type="submit" onclick="syncEditorToTextarea()"
                            class="bg-blue-600 text-white font-semibold px-6 py-2 rounded-lg hover:bg-blue-700 transition text-sm">
                            {{ isset($template) ? 'Save Changes' : 'Create Template' }}
                        </button>
                    </div>
                </div>
            </div>

            @if($errors->any())
            <div class="mt-4 bg-red-50 border border-red-200 rounded-lg px-4 py-3">
                <p class="text-red-700 text-sm font-medium mb-1">Please fix the following errors:</p>
                <ul class="list-disc list-inside text-sm text-red-600 space-y-1">
                    @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>

    </div>
</form>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
<script>
    // ---- Alpine.js component editor data ----
    function componentEditor() {
        const defaults = [{
                id: 'header',
                label: '🏢 Company Header',
                order: 1,
                enabled: true
            },
            {
                id: 'date',
                label: '📅 Date & Reference',
                order: 2,
                enabled: true
            },
            {
                id: 'address',
                label: '📍 Recipient Address',
                order: 3,
                enabled: true
            },
            {
                id: 'subject',
                label: '📌 Subject Line',
                order: 4,
                enabled: true
            },
            {
                id: 'body',
                label: '📝 Letter Body',
                order: 5,
                enabled: true
            },
            {
                id: 'terms',
                label: '📋 Terms & Conditions',
                order: 6,
                enabled: true
            },
            {
                id: 'sign',
                label: '✍️ Signature Block',
                order: 7,
                enabled: true
            },
            {
                id: 'footer',
                label: '📄 Footer',
                order: 8,
                enabled: true
            },
        ];

        // Load saved components from template or use defaults
        let saved = @js(isset($template) ? ($template->components ?? []) : []);
        let components = saved.length > 0 ? saved.map(s => ({
            ...defaults.find(d => d.id === s.id) || s,
            order: s.order,
            enabled: s.enabled !== false,
        })) : defaults;

        return {
            components,
            init() {
                this.$nextTick(() => {
                    const el = document.getElementById('component-list');
                    if (el) {
                        Sortable.create(el, {
                            animation: 150,
                            ghostClass: 'sortable-ghost',
                            chosenClass: 'sortable-chosen',
                            onEnd: (evt) => {
                                const moved = this.components.splice(evt.oldIndex, 1)[0];
                                this.components.splice(evt.newIndex, 0, moved);
                                this.components = this.components.map((c, i) => ({
                                    ...c,
                                    order: i + 1
                                }));
                                this.$refs.componentsInput.value = JSON.stringify(this.components);
                            }
                        });
                    }
                });
            }
        };
    }

    // ---- Editor helpers ----
    function execCmd(cmd, value = null) {
        document.getElementById('letter-editor').focus();
        document.execCommand(cmd, false, value);
        syncEditorToTextarea();
    }

    function syncEditorToTextarea() {
        document.getElementById('content-field').value =
            document.getElementById('letter-editor').innerHTML;
    }

    function insertPlaceholder(token) {
        const editor = document.getElementById('letter-editor');
        editor.focus();
        const sel = window.getSelection();
        if (!sel.rangeCount) {
            editor.innerHTML += `@{{${token}}}`;
        } else {
            const range = sel.getRangeAt(0);
            range.deleteContents();
            const textNode = document.createTextNode(`@{{${token}}}`);
            range.insertNode(textNode);
            range.setStartAfter(textNode);
            range.setEndAfter(textNode);
            sel.removeAllRanges();
            sel.addRange(range);
        }
        syncEditorToTextarea();
    }

    function toggleSourceMode(isSource) {
        const visual = document.getElementById('letter-editor');
        const source = document.getElementById('source-editor');
        if (isSource) {
            source.value = visual.innerHTML;
            visual.classList.add('hidden');
            source.classList.remove('hidden');
        } else {
            visual.innerHTML = source.value;
            source.classList.add('hidden');
            visual.classList.remove('hidden');
            syncEditorToTextarea();
        }
    }

    function syncSourceToEditor() {
        document.getElementById('content-field').value =
            document.getElementById('source-editor').value;
    }

    // Sync on page load so existing content is captured
    document.addEventListener('DOMContentLoaded', () => syncEditorToTextarea());
</script>
@endpush
</form>

{{-- ... scripts section ... --}}