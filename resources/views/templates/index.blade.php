{{-- ============================================================
FILE: resources/views/templates/index.blade.php
============================================================ --}}
@extends('layouts.app')
@section('title', 'Letter Templates')
@section('page-title', 'Letter Templates')

@section('header-actions')
    @can('manage templates')
    <a href="{{ route('templates.create') }}"
       class="inline-flex items-center gap-2 bg-blue-600 text-white text-sm font-medium px-4 py-2 rounded-lg hover:bg-blue-700 transition">
        + New Template
    </a>
    @endcan
@endsection

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
    @forelse($templates as $template)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm hover:shadow-md transition flex flex-col">
        <div class="p-5 flex-1">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <h3 class="font-semibold text-gray-900 text-sm">{{ $template->name }}</h3>
                    <p class="text-xs text-gray-400 mt-0.5">{{ ucfirst($template->category) }}</p>
                </div>
                <div class="flex gap-1">
                    @if($template->is_default)
                    <span class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full font-medium">Default</span>
                    @endif
                    @if(!$template->is_active)
                    <span class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded-full">Inactive</span>
                    @endif
                </div>
            </div>
            @if($template->description)
            <p class="text-xs text-gray-500 mb-3 line-clamp-2">{{ $template->description }}</p>
            @endif
            <div class="flex items-center gap-3 text-xs text-gray-400">
                <span>{{ $template->letters_count }} letters</span>
                <span>·</span>
                <span>By {{ $template->creator?->name }}</span>
                <span>·</span>
                <span>{{ $template->updated_at->diffForHumans() }}</span>
            </div>
        </div>
        <div class="border-t border-gray-100 px-5 py-3 flex items-center gap-3">
            <a href="{{ route('templates.show', $template) }}"
               class="text-xs text-blue-600 hover:text-blue-800 font-medium">View</a>
            @can('manage templates')
            <a href="{{ route('templates.edit', $template) }}"
               class="text-xs text-gray-500 hover:text-gray-700 font-medium">Edit</a>
            <form method="POST" action="{{ route('templates.duplicate', $template) }}" class="inline">
                @csrf
                <button type="submit" class="text-xs text-purple-600 hover:text-purple-800 font-medium">Duplicate</button>
            </form>
            @if($template->letters_count === 0)
            <form method="POST" action="{{ route('templates.destroy', $template) }}"
                  class="ml-auto" onsubmit="return confirm('Delete this template?')">
                @csrf @method('DELETE')
                <button type="submit" class="text-xs text-red-500 hover:text-red-700 font-medium">Delete</button>
            </form>
            @endif
            @endcan
            <a href="{{ route('templates.preview', $template) }}" target="_blank"
               class="text-xs text-gray-400 hover:text-gray-600 font-medium {{ request()->routeIs('templates.index') && !auth()->user()->can('manage templates') ? '' : 'ml-auto' }}">
               Preview ↗
            </a>
        </div>
    </div>
    @empty
    <div class="col-span-3 text-center py-20 text-gray-400">
        <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5z"/>
        </svg>
        <p>No templates yet.</p>
        @can('manage templates')
        <a href="{{ route('templates.create') }}" class="text-blue-600 hover:underline text-sm mt-2 inline-block">Create your first template</a>
        @endcan
    </div>
    @endforelse
</div>
@if(isset($templates) && method_exists($templates, 'hasPages') && $templates->hasPages())
<div class="mt-6">{{ $templates->links() }}</div>
@endif
@endsection