{{-- FILE: resources/views/dashboard.blade.php --}}
@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('header-actions')
    @can('generate letters')
        <a href="{{ route('batches.create') }}"
           class="inline-flex items-center gap-2 bg-blue-600 text-white text-sm font-medium px-4 py-2 rounded-lg hover:bg-blue-700 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Batch Generate
        </a>
    @endcan
@endsection

@section('content')

{{-- Stat cards --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    @php
        $cards = [
            ['label' => 'Total Employees',   'value' => $stats['total_employees'],   'color' => 'blue',   'icon' => 'users'],
            ['label' => 'On Probation',       'value' => $stats['on_probation'],      'color' => 'yellow', 'icon' => 'clock'],
            ['label' => 'Letters Generated',  'value' => $stats['letters_generated'], 'color' => 'green',  'icon' => 'document'],
            ['label' => 'Need Attention',     'value' => $stats['letters_outdated'] + $stats['letters_failed'], 'color' => 'red', 'icon' => 'warning'],
        ];
    @endphp

    @foreach($cards as $card)
    <div class="bg-white rounded-xl border border-gray-200 p-5 flex items-center gap-4 shadow-sm hover:shadow transition">
        <div class="w-12 h-12 rounded-xl bg-{{ $card['color'] }}-100 flex items-center justify-center shrink-0">
            <svg class="w-6 h-6 text-{{ $card['color'] }}-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                @if($card['icon'] === 'users')
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                @elseif($card['icon'] === 'document')
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                @elseif($card['icon'] === 'clock')
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                @else
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                @endif
            </svg>
        </div>
        <div>
            <p class="text-2xl font-bold text-gray-900">{{ number_format($card['value']) }}</p>
            <p class="text-sm text-gray-500">{{ $card['label'] }}</p>
        </div>
    </div>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    {{-- Needs Confirmation --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <h2 class="font-semibold text-gray-800">⚠️ Ready for Confirmation</h2>
            <span class="text-xs text-gray-400">Employees past 3-month probation</span>
        </div>
        @if($needsConfirmation->isEmpty())
            <p class="text-gray-500 text-sm text-center py-10">All employees are up to date 🎉</p>
        @else
            <ul class="divide-y divide-gray-100">
                @foreach($needsConfirmation as $emp)
                <li class="flex items-center gap-4 px-5 py-3 hover:bg-gray-50 transition">
                    <div class="w-9 h-9 rounded-full bg-amber-100 flex items-center justify-center text-amber-700 font-semibold text-sm shrink-0">
                        {{ strtoupper(substr($emp->first_name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-gray-900 text-sm truncate">{{ $emp->full_name }}</p>
                        <p class="text-xs text-gray-500">{{ $emp->position }} &middot; {{ $emp->department }}</p>
                    </div>
                    @can('generate letters')
                    <a href="{{ route('employees.show', $emp) }}"
                       class="text-xs text-blue-600 hover:text-blue-800 font-medium whitespace-nowrap">
                        Generate →
                    </a>
                    @endcan
                </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Recent Letters --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <h2 class="font-semibold text-gray-800">📄 Recent Letters</h2>
            <a href="{{ route('letters.index') }}" class="text-xs text-blue-600 hover:underline">View all</a>
        </div>
        @if($recentLetters->isEmpty())
            <p class="text-gray-500 text-sm text-center py-10">No letters generated yet.</p>
        @else
            <ul class="divide-y divide-gray-100">
                @foreach($recentLetters as $letter)
                @php $badge = $letter->status_badge; @endphp
                <li class="flex items-center gap-4 px-5 py-3 hover:bg-gray-50 transition">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-gray-900 truncate">{{ $letter->employee->full_name }}</p>
                        <p class="text-xs text-gray-500">{{ $letter->reference_number }}</p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                 bg-{{ $badge['color'] }}-100 text-{{ $badge['color'] }}-800">
                        {{ $badge['label'] }}
                    </span>
                    <a href="{{ route('letters.show', $letter) }}" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </li>
                @endforeach
            </ul>
        @endif
    </div>

</div>
@endsection