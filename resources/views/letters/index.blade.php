{{-- ============================================================
FILE: resources/views/letters/index.blade.php
============================================================ --}}
@extends('layouts.app')
@section('title', 'Letters')
@section('page-title', 'Confirmation Letters')

@section('content')
{{-- Filters --}}
<form method="GET" class="bg-white rounded-xl border border-gray-200 p-4 mb-6 flex flex-wrap gap-3 items-end shadow-sm">
    <div class="flex-1 min-w-[180px]">
        <label class="block text-xs font-medium text-gray-600 mb-1">Search Employee</label>
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Name or employee number…"
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
        <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
            <option value="">All</option>
            @foreach(['pending','queued','generating','generated','outdated','failed'] as $s)
            <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700 transition font-medium">Filter</button>
    @if(request()->anyFilled(['search','status']))
    <a href="{{ route('letters.index') }}" class="text-sm text-gray-500 hover:text-gray-700 px-2 py-2">Clear</a>
    @endif
</form>

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Reference</th>
                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden sm:table-cell">Employee</th>
                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden md:table-cell">Template</th>
                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden lg:table-cell">Generated</th>
                <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-100">
            @forelse($letters as $letter)
            @php $badge = $letter->status_badge; @endphp
            <tr class="hover:bg-gray-50 transition">
                <td class="px-5 py-4">
                    <p class="text-sm font-medium text-gray-900 font-mono">{{ $letter->reference_number }}</p>
                    @if($letter->is_batch)
                    <span class="text-xs text-gray-400">Batch</span>
                    @endif
                </td>
                <td class="px-5 py-4 hidden sm:table-cell">
                    <a href="{{ route('employees.show', $letter->employee) }}"
                       class="text-sm text-blue-600 hover:text-blue-800 font-medium">
                        {{ $letter->employee->full_name }}
                    </a>
                    <p class="text-xs text-gray-400">{{ $letter->employee->employee_number }}</p>
                </td>
                <td class="px-5 py-4 text-sm text-gray-500 hidden md:table-cell">
                    {{ $letter->template?->name ?? '—' }}
                </td>
                <td class="px-5 py-4">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                 bg-{{ $badge['color'] }}-100 text-{{ $badge['color'] }}-800">
                        {{ $badge['label'] }}
                    </span>
                    @if($letter->needs_update)
                    <span class="text-xs text-orange-500 block mt-0.5">⚠ Outdated</span>
                    @endif
                </td>
                <td class="px-5 py-4 text-sm text-gray-500 hidden lg:table-cell">
                    {{ $letter->generated_at?->format('d M Y') ?? '—' }}
                </td>
                <td class="px-5 py-4 text-right">
                    <div class="flex items-center justify-end gap-2">
                        <a href="{{ route('letters.show', $letter) }}"
                           class="text-xs text-blue-600 hover:text-blue-800 font-medium">View</a>
                        @if($letter->status === 'generated')
                        <a href="{{ route('letters.download', $letter) }}"
                           class="text-xs text-green-600 hover:text-green-800 font-medium">PDF</a>
                        @endif
                        @can('edit letters')
                        <a href="{{ route('letters.edit', $letter) }}"
                           class="text-xs text-gray-500 hover:text-gray-700 font-medium">Edit</a>
                        @endcan
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-5 py-16 text-center text-gray-400">
                    No letters found.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    @if($letters->hasPages())
    <div class="px-5 py-4 border-t border-gray-100">{{ $letters->links() }}</div>
    @endif
</div>
@endsection