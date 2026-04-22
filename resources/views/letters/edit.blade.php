{{-- ================================================================ --}}
{{-- FILE: resources/views/letters/edit.blade.php                     --}}
{{-- ================================================================ --}}
@extends('layouts.app')
@section('title', 'Edit Letter')
@section('page-title', 'Edit Letter — ' . $letter->reference_number)

@section('content')
<form method="POST" action="{{ route('letters.update', $letter) }}">
    @csrf @method('PUT')

    <div class="grid grid-cols-1 xl:grid-cols-4 gap-6">

        {{-- Left: Meta --}}
        <div class="xl:col-span-1 space-y-5">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <h3 class="font-semibold text-gray-700 text-sm mb-4 uppercase tracking-wide">Letter Details</h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Recipient Title</label>
                        <input type="text" name="recipient_title" value="{{ old('recipient_title', $letter->recipient_title) }}"
                            placeholder="Mr. / Mrs. / Dr."
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Recipient Name</label>
                        <input type="text" name="recipient_name" value="{{ old('recipient_name', $letter->recipient_name) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Recipient Address</label>
                        <textarea name="recipient_address" rows="2"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none resize-none">{{ old('recipient_address', $letter->recipient_address) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Recipient Email</label>
                        <input type="email" name="recipient_email" value="{{ old('recipient_email', $letter->recipient_email) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                </div>
            </div>

            {{-- Placeholder helper --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <h3 class="font-semibold text-gray-700 text-sm mb-3 uppercase tracking-wide">Placeholders</h3>
                <div class="flex flex-wrap gap-1">
                    @foreach($availablePlaceholders as $group => $tokens)
                    @foreach($tokens as $token => $desc)
                    <button type="button"
                        onclick="insertPlaceholder('@{{ str_replace(['@{{','}}'], ['',''], $token) }}')"
                        title="{{ $desc }}"
                        class="text-xs bg-blue-50 text-blue-700 border border-blue-200 rounded px-2 py-0.5 hover:bg-blue-600 hover:text-white transition font-mono">
                        {{ $token }}
                    </button>
                    @endforeach
                    @endforeach
                </div>
            </div>

            <div class="flex gap-3">
                <a href="{{ route('letters.show', $letter) }}"
                    class="flex-1 text-center border border-gray-300 text-gray-700 text-sm px-4 py-2.5 rounded-lg hover:bg-gray-50 transition">
                    Cancel
                </a>
                <button type="submit" onclick="syncEditor()"
                    class="flex-1 bg-blue-600 text-white text-sm font-semibold px-4 py-2.5 rounded-lg hover:bg-blue-700 transition">
                    Save
                </button>
            </div>
        </div>

        {{-- Right: editor --}}
        <div class="xl:col-span-3">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="flex items-center gap-1 px-4 py-2 bg-gray-50 border-b border-gray-200 flex-wrap">
                    @foreach(['bold','italic','underline'] as $cmd)
                    <button type="button" onclick="document.execCommand('{{ $cmd }}')"
                        class="w-8 h-8 rounded hover:bg-gray-200 text-sm text-gray-700 capitalize {{ $cmd }}">
                        {{ strtoupper(substr($cmd,0,1)) }}
                    </button>
                    @endforeach
                    <div class="w-px h-5 bg-gray-300 mx-1"></div>
                    <button type="button" onclick="document.execCommand('justifyLeft')" class="w-8 h-8 rounded hover:bg-gray-200 text-xs">≡L</button>
                    <button type="button" onclick="document.execCommand('justifyCenter')" class="w-8 h-8 rounded hover:bg-gray-200 text-xs">≡C</button>
                    <button type="button" onclick="document.execCommand('justifyRight')" class="w-8 h-8 rounded hover:bg-gray-200 text-xs">≡R</button>
                </div>

                <div id="letter-editor"
                    contenteditable="true"
                    class="px-8 py-6 min-h-[600px] text-sm text-gray-800 leading-relaxed focus:outline-none"
                    style="font-family: Arial, sans-serif;"
                    oninput="syncEditor()">
                    {!! old('custom_content', $letter->custom_content ?? $letter->content) !!}
                </div>

                <input type="hidden" name="custom_content" id="custom-content-field"
                    value="{{ old('custom_content', $letter->custom_content ?? $letter->content) }}">
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    function syncEditor() {
        document.getElementById('custom-content-field').value =
            document.getElementById('letter-editor').innerHTML;
    }

    function insertPlaceholder(token) {
        const editor = document.getElementById('letter-editor');
        editor.focus();
        const sel = window.getSelection();
        if (!sel.rangeCount) {
            // Use DOUBLE braces
            editor.innerHTML += `${token}`;
        } else {
            const range = sel.getRangeAt(0);
            range.deleteContents();
            // Use DOUBLE braces
            const textNode = document.createTextNode(`${token}`);
            range.insertNode(textNode);
            range.setStartAfter(textNode);
            range.setEndAfter(textNode);
            sel.removeAllRanges();
            sel.addRange(range);
        }
        syncEditorToTextarea();
    }
    document.addEventListener('DOMContentLoaded', syncEditor);
</script>
@endpush