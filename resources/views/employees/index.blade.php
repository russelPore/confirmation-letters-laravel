{{-- ============================================================ --}}
{{-- FILE: resources/views/employees/index.blade.php             --}}
{{-- ============================================================ --}}
@extends('layouts.app')
@section('title', 'Employees')
@section('page-title', 'Employees')

@section('header-actions')
    @can('manage employees')
    <a href="{{ route('employees.create') }}"
       class="inline-flex items-center gap-2 bg-blue-600 text-white text-sm font-medium px-4 py-2 rounded-lg hover:bg-blue-700 transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Add Employee
    </a>
    @endcan
@endsection

@section('content')

{{-- Stat row --}}
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
    @foreach([
        ['label'=>'Total', 'value'=>$stats['total'], 'color'=>'gray'],
        ['label'=>'Probation', 'value'=>$stats['probation'], 'color'=>'yellow'],
        ['label'=>'Confirmed', 'value'=>$stats['confirmed'], 'color'=>'green'],
        ['label'=>'Need Confirmation', 'value'=>$stats['needs_conf'], 'color'=>'red'],
    ] as $s)
    <div class="bg-white rounded-lg border border-gray-200 px-4 py-3 text-center">
        <p class="text-xl font-bold text-{{ $s['color'] }}-600">{{ $s['value'] }}</p>
        <p class="text-xs text-gray-500">{{ $s['label'] }}</p>
    </div>
    @endforeach
</div>

{{-- Filters --}}
<form method="GET" class="bg-white rounded-xl border border-gray-200 p-4 mb-6 flex flex-wrap gap-3 items-end shadow-sm">
    <div class="flex-1 min-w-[200px]">
        <label class="block text-xs font-medium text-gray-600 mb-1">Search</label>
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Name, email, employee number..."
               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
        <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
            <option value="">All Statuses</option>
            <option value="probation"  {{ request('status') === 'probation'  ? 'selected' : '' }}>Probation</option>
            <option value="confirmed"  {{ request('status') === 'confirmed'  ? 'selected' : '' }}>Confirmed</option>
            <option value="terminated" {{ request('status') === 'terminated' ? 'selected' : '' }}>Terminated</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-600 mb-1">Department</label>
        <select name="department" class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
            <option value="">All Departments</option>
            @foreach($departments as $dept)
            <option value="{{ $dept }}" {{ request('department') === $dept ? 'selected' : '' }}>{{ $dept }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700 transition font-medium">Filter</button>
    @if(request()->anyFilled(['search','status','department']))
    <a href="{{ route('employees.index') }}" class="text-sm text-gray-500 hover:text-gray-700 px-2 py-2">Clear</a>
    @endif
</form>

{{-- Table --}}
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Employee</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider hidden md:table-cell">Position</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider hidden lg:table-cell">Department</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider hidden lg:table-cell">Letters</th>
                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-100">
            @forelse($employees as $employee)
            <tr class="hover:bg-gray-50 transition">
                <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-semibold text-sm shrink-0">
                            {{ strtoupper(substr($employee->first_name, 0, 1)) }}
                        </div>
                        <div>
                            <p class="font-medium text-gray-900 text-sm">{{ $employee->full_name }}</p>
                            <p class="text-xs text-gray-500">{{ $employee->employee_number }}</p>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4 text-sm text-gray-600 hidden md:table-cell">{{ $employee->position }}</td>
                <td class="px-6 py-4 text-sm text-gray-600 hidden lg:table-cell">{{ $employee->department }}</td>
                <td class="px-6 py-4">
                    @php
                        $statusColors = ['probation'=>'yellow','confirmed'=>'green','terminated'=>'red'];
                        $c = $statusColors[$employee->status] ?? 'gray';
                    @endphp
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $c }}-100 text-{{ $c }}-800">
                        {{ ucfirst($employee->status) }}
                    </span>
                    @if($employee->needs_confirmation)
                    <span class="ml-1 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700">
                        Due!
                    </span>
                    @endif
                </td>
                <td class="px-6 py-4 text-sm text-gray-600 hidden lg:table-cell">
                    {{ $employee->letters_count }} letter(s)
                    @if($employee->hasOutdatedLetter())
                    <span class="text-orange-500 text-xs ml-1">⚠ Outdated</span>
                    @endif
                </td>
                <td class="px-6 py-4 text-right">
                    <div class="flex items-center justify-end gap-2">
                        <a href="{{ route('employees.show', $employee) }}"
                           class="text-blue-600 hover:text-blue-800 text-xs font-medium">View</a>
                        @can('manage employees')
                        <a href="{{ route('employees.edit', $employee) }}"
                           class="text-gray-500 hover:text-gray-700 text-xs font-medium">Edit</a>
                        @endcan
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="px-6 py-16 text-center text-gray-400">
                    <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    No employees found.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    @if($employees->hasPages())
    <div class="px-6 py-4 border-t border-gray-100">{{ $employees->links() }}</div>
    @endif
</div>
@endsection