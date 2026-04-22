{{-- ============================================================
FILE: resources/views/batches/show.blade.php
============================================================ --}}
@extends('layouts.app')
@section('title', 'Batch: ' . $batch->name)
@section('page-title', 'Batch: ' . $batch->name)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- Batch info --}}
    <div class="space-y-5">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            @php
                $statusColors = ['queued'=>'blue','processing'=>'indigo','completed'=>'green','failed'=>'red'];
                $c = $statusColors[$batch->status] ?? 'gray';
            @endphp
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-semibold text-gray-700 text-sm uppercase tracking-wide">Batch Info</h3>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold
                             bg-{{ $c }}-100 text-{{ $c }}-800">
                    {{ ucfirst($batch->status) }}
                </span>
            </div>

            {{-- Progress bar --}}
            <div class="mb-5">
                <div class="flex items-center justify-between text-xs text-gray-500 mb-1.5">
                    <span>Progress</span>
                    <span>{{ $batch->processed_count }} / {{ $batch->total_count }}</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-blue-600 h-2 rounded-full transition-all duration-500"
                         style="width: {{ $batch->progress_percent }}%"></div>
                </div>
                <p class="text-right text-xs text-gray-400 mt-1">{{ $batch->progress_percent }}%</p>
            </div>

            <dl class="space-y-2">
                @foreach([
                    ['label'=>'Template',   'value'=>$batch->template?->name ?? '—'],
                    ['label'=>'Created By', 'value'=>$batch->creator?->name],
                    ['label'=>'Started',    'value'=>$batch->started_at?->format('d M Y H:i') ?? '—'],
                    ['label'=>'Completed',  'value'=>$batch->completed_at?->format('d M Y H:i') ?? '—'],
                    ['label'=>'Processed',  'value'=>$batch->processed_count . ' / ' . $batch->total_count],
                    ['label'=>'Failed',     'value'=>$batch->failed_count],
                ] as $item)
                <div class="flex justify-between">
                    <dt class="text-xs text-gray-400 uppercase">{{ $item['label'] }}</dt>
                    <dd class="text-sm text-gray-800">{{ $item['value'] }}</dd>
                </div>
                @endforeach
            </dl>
        </div>

        @if($batch->status === 'processing')
        <div class="bg-blue-50 border border-blue-200 rounded-xl px-4 py-3 text-sm text-blue-700">
            ⏳ Processing in background… Refresh to see updates.
            <br>
            <button onclick="location.reload()" class="text-blue-800 underline text-xs mt-1">Refresh now</button>
        </div>
        @endif
    </div>

    {{-- Letters in batch --}}
    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 text-sm font-medium text-gray-700">
                Letters in this batch
            </div>
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Employee</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($letters as $letter)
                    @php $badge = $letter->status_badge; @endphp
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-5 py-3">
                            <p class="font-medium text-sm text-gray-900">{{ $letter->employee->full_name }}</p>
                            <p class="text-xs text-gray-400">{{ $letter->reference_number }}</p>
                        </td>
                        <td class="px-5 py-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                         bg-{{ $badge['color'] }}-100 text-{{ $badge['color'] }}-800">
                                {{ $badge['label'] }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right">
                            <div class="flex items-center justify-end gap-2">
                                @if($letter->status === 'generated')
                                <a href="{{ route('letters.show', $letter) }}"
                                   class="text-xs text-blue-600 hover:text-blue-800 font-medium">View</a>
                                <a href="{{ route('letters.download', $letter) }}"
                                   class="text-xs text-green-600 hover:text-green-800 font-medium">PDF</a>
                                @elseif($letter->status === 'failed')
                                <form method="POST" action="{{ route('letters.regenerate', $letter) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs text-purple-600 hover:text-purple-800 font-medium">Retry</button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="px-5 py-8 text-center text-gray-400 text-sm">No letters yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            @if($letters->hasPages())
            <div class="px-5 py-3 border-t">{{ $letters->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection