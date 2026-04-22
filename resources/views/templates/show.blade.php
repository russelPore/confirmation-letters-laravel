@extends('layouts.app')
@section('title', $template->name)
@section('page-title', 'Template: ' . $template->name)

@section('header-actions')
<a href="{{ route('templates.preview', $template) }}" target="_blank"
    class="inline-flex items-center gap-2 border border-gray-300 text-gray-700 text-sm px-4 py-2 rounded-lg hover:bg-gray-50 transition">
    👁 Preview
</a>
@can('manage templates')
<a href="{{ route('templates.edit', $template) }}"
    class="inline-flex items-center gap-2 bg-blue-600 text-white text-sm font-medium px-4 py-2 rounded-lg hover:bg-blue-700 transition">
    ✏️ Edit Template
</a>
@endcan
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- Left: Template Info --}}
    <div class="space-y-5">

        {{-- Details Card --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-gray-700 text-sm uppercase tracking-wide">Template Details</h3>
                <div class="flex gap-2">
                    @if($template->is_default)
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                        Default
                    </span>
                    @endif
                    @if($template->is_active)
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                        Active
                    </span>
                    @else
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-500">
                        Inactive
                    </span>
                    @endif
                </div>
            </div>

            <dl class="space-y-3">
                @foreach([
                ['label' => 'Name', 'value' => $template->name],
                ['label' => 'Category', 'value' => ucfirst($template->category)],
                ['label' => 'Slug', 'value' => $template->slug],
                ['label' => 'Created By', 'value' => $template->creator?->name ?? 'Unknown'],
                ['label' => 'Created', 'value' => $template->created_at->format('d M Y')],
                ['label' => 'Last Updated', 'value' => $template->updated_at->diffForHumans()],
                ['label' => 'Times Used', 'value' => $template->letters()->count() . ' letter(s)'],
                ] as $item)
                <div>
                    <dt class="text-xs text-gray-400 font-medium uppercase">{{ $item['label'] }}</dt>
                    <dd class="text-sm text-gray-800 mt-0.5">{{ $item['value'] }}</dd>
                </div>
                @endforeach
            </dl>

            @if($template->description)
            <div class="mt-4 pt-4 border-t border-gray-100">
                <p class="text-xs text-gray-400 uppercase font-medium mb-1">Description</p>
                <p class="text-sm text-gray-600">{{ $template->description }}</p>
            </div>
            @endif
        </div>

        {{-- Actions Card --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-2">
            <h3 class="font-semibold text-gray-700 text-sm uppercase tracking-wide mb-3">Actions</h3>

            <a href="{{ route('templates.preview', $template) }}" target="_blank"
                class="flex items-center gap-2 w-full px-3 py-2 rounded-lg border border-gray-200 text-sm text-gray-700 hover:bg-gray-50 transition">
                👁 Preview in browser
            </a>

            @can('manage templates')
            <a href="{{ route('templates.edit', $template) }}"
                class="flex items-center gap-2 w-full px-3 py-2 rounded-lg border border-blue-200 text-sm text-blue-700 hover:bg-blue-50 transition">
                ✏️ Edit template
            </a>

            <form method="POST" action="{{ route('templates.duplicate', $template) }}">
                @csrf
                <button type="submit"
                    class="flex items-center gap-2 w-full px-3 py-2 rounded-lg border border-purple-200 text-sm text-purple-700 hover:bg-purple-50 transition">
                    📋 Duplicate template
                </button>
            </form>

            @if($template->letters()->count() === 0)
            <form method="POST" action="{{ route('templates.destroy', $template) }}"
                onsubmit="return confirm('Delete this template? This cannot be undone.')">
                @csrf @method('DELETE')
                <button type="submit"
                    class="flex items-center gap-2 w-full px-3 py-2 rounded-lg border border-red-200 text-sm text-red-600 hover:bg-red-50 transition">
                    🗑 Delete template
                </button>
            </form>
            @endif
            @endcan
        </div>

        {{-- Placeholders Reference --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <h3 class="font-semibold text-gray-700 text-sm uppercase tracking-wide mb-3">Placeholders Used</h3>

            @php
            $usedPlaceholders = $template->placeholders ?? $template->extractPlaceholders();
            @endphp

            @if(empty($usedPlaceholders))
            <p class="text-xs text-gray-400">No placeholders detected in this template.</p>
            @else
            <div class="flex flex-wrap gap-1.5">
                @foreach($usedPlaceholders as $placeholder)
                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-mono bg-blue-50 text-blue-700 border border-blue-200">
                    {{ $placeholder }}
                </span>
                @endforeach
            </div>
            @endif
        </div>

        {{-- Available Placeholders --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <h3 class="font-semibold text-gray-700 text-sm uppercase tracking-wide mb-3">All Available Placeholders</h3>

            @foreach($availablePlaceholders as $group => $tokens)
            <div class="mb-3">
                <p class="text-xs font-semibold text-gray-500 uppercase mb-1.5">{{ $group }}</p>
                <div class="flex flex-wrap gap-1">
                    @foreach($tokens as $token => $desc)
                    <button type="button"
                        title="{{ $desc }}"
                        class="text-xs bg-gray-50 text-gray-600 border border-gray-200 rounded px-2 py-0.5 font-mono cursor-help hover:bg-gray-100 transition">
                        {{ $token }}
                    </button>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>

    </div>

    {{-- Right: Template Preview --}}
    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3 bg-gray-50 border-b border-gray-200">
                <span class="text-sm font-medium text-gray-700">Template Preview</span>
                <span class="text-xs text-gray-400">Sample data shown</span>
            </div>

            <div class="overflow-auto" style="max-height: 80vh;">
                <iframe id="template-frame"
                    src="{{ route('templates.preview', $template) }}"
                    class="w-full border-0"
                    style="min-height: 800px;"
                    sandbox="allow-same-origin allow-scripts"
                    onload="this.style.height = (this.contentWindow.document.body.scrollHeight + 40) + 'px'">
                </iframe>
            </div>
        </div>

        {{-- Letters using this template --}}
        @if($template->letters()->count() > 0)
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm mt-6 overflow-hidden">
            <div class="px-5 py-3 bg-gray-50 border-b border-gray-200">
                <h3 class="text-sm font-medium text-gray-700">
                    Letters Using This Template ({{ $template->letters()->count() }})
                </h3>
            </div>
            <div class="divide-y divide-gray-100">
                @foreach($template->letters()->with('employee')->latest()->limit(10)->get() as $letter)
                <div class="px-5 py-3 flex items-center justify-between hover:bg-gray-50 transition">
                    <div>
                        <a href="{{ route('letters.show', $letter) }}"
                            class="text-sm font-medium text-blue-600 hover:text-blue-800">
                            {{ $letter->reference_number }}
                        </a>
                        <p class="text-xs text-gray-500">
                            {{ $letter->employee->full_name }} · {{ $letter->created_at->diffForHumans() }}
                        </p>
                    </div>
                    @php $badge = $letter->status_badge; @endphp
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                 bg-{{ $badge['color'] }}-100 text-{{ $badge['color'] }}-800">
                        {{ $badge['label'] }}
                    </span>
                </div>
                @endforeach
            </div>
            @if($template->letters()->count() > 10)
            <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 text-center">
                <a href="{{ route('letters.index', ['template_id' => $template->id]) }}"
                    class="text-xs text-blue-600 hover:text-blue-800 font-medium">
                    View all {{ $template->letters()->count() }} letters →
                </a>
            </div>
            @endif
        </div>
        @endif
    </div>

</div>
@endsection