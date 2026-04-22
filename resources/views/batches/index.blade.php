{{-- ============================================================
FILE: resources/views/batches/index.blade.php
============================================================ --}}
@extends('layouts.app')
@section('title', 'Batch Jobs')
@section('page-title', 'Batch Letter Jobs')

@section('header-actions')
    @can('generate letters')
    <a href="{{ route('batches.create') }}"
       class="inline-flex items-center gap-2 bg-blue-600 text-white text-sm font-medium px-4 py-2 rounded-lg hover:bg-blue-700 transition">
        + New Batch
    </a>
    @endcan
@endsection

@section('content')
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Batch Name</th>
                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden sm:table-cell">Template</th>
                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Progress</th>
                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden lg:table-cell">Created</th>
                <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Action</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-100">
            @forelse($batches as $batch)
            @php
                $sc = ['queued'=>'blue','processing'=>'indigo','completed'=>'green','failed'=>'red'];
                $c  = $sc[$batch->status] ?? 'gray';
            @endphp
            <tr class="hover:bg-gray-50 transition">
                <td class="px-5 py-4">
                    <p class="font-medium text-gray-900 text-sm">{{ $batch->name }}</p>
                    <p class="text-xs text-gray-400">{{ $batch->total_count }} employees</p>
                </td>
                <td class="px-5 py-4 text-sm text-gray-500 hidden sm:table-cell">{{ $batch->template?->name ?? '—' }}</td>
                <td class="px-5 py-4">
                    <div class="w-24">
                        <div class="w-full bg-gray-200 rounded-full h-1.5">
                            <div class="bg-blue-500 h-1.5 rounded-full" style="width: {{ $batch->progress_percent }}%"></div>
                        </div>
                        <p class="text-xs text-gray-400 mt-0.5">{{ $batch->processed_count }}/{{ $batch->total_count }}</p>
                    </div>
                </td>
                <td class="px-5 py-4">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $c }}-100 text-{{ $c }}-800">
                        {{ ucfirst($batch->status) }}
                    </span>
                </td>
                <td class="px-5 py-4 text-sm text-gray-500 hidden lg:table-cell">
                    {{ $batch->created_at->format('d M Y') }}<br>
                    <span class="text-xs text-gray-400">by {{ $batch->creator?->name }}</span>
                </td>
                <td class="px-5 py-4 text-right">
                    <a href="{{ route('batches.show', $batch) }}"
                       class="text-xs text-blue-600 hover:text-blue-800 font-medium">View</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-5 py-16 text-center text-gray-400">No batch jobs yet.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    @if($batches->hasPages())
    <div class="px-5 py-4 border-t border-gray-100">{{ $batches->links() }}</div>
    @endif
</div>
@endsection