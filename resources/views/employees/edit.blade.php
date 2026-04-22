{{-- ============================================================
FILE: resources/views/employees/edit.blade.php
(same as create but with @method('PUT') and existing values)
============================================================ --}}
@extends('layouts.app')
@section('title', 'Edit: ' . $employee->full_name)
@section('page-title', 'Edit Employee')

@section('content')
<div class="max-w-3xl">
    <form method="POST" action="{{ route('employees.update', $employee) }}">
        @csrf @method('PUT')
        {{-- Identical fields to create view but pre-filled with $employee values --}}
        {{-- Use: value="{{ old('field_name', $employee->field_name) }}" on all inputs --}}
        {{-- Copy the full create.blade.php form and replace route + add @method('PUT') --}}
        {{-- Key difference: employee_number is READ-ONLY on edit --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            <div class="bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 mb-6 text-xs text-amber-700">
                ⚠️ Saving changes will automatically mark any existing generated letters as <strong>outdated</strong>.
            </div>
            {{-- ... same fields as create, but prefilled + read-only employee_number ... --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">First Name</label>
                    <input type="text" name="first_name" value="{{ old('first_name', $employee->first_name) }}" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Last Name</label>
                    <input type="text" name="last_name" value="{{ old('last_name', $employee->last_name) }}" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Employee Number (read-only)</label>
                    <input type="text" value="{{ $employee->employee_number }}" disabled
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-gray-50 text-gray-400 cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email', $employee->email) }}" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Position</label>
                    <input type="text" name="position" value="{{ old('position', $employee->position) }}" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Department</label>
                    <input type="text" name="department" value="{{ old('department', $employee->department) }}" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
                    <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        @foreach(['probation','confirmed','terminated'] as $s)
                        <option value="{{ $s }}" {{ old('status', $employee->status) === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Hire Date</label>
                    <input type="date" name="hire_date" value="{{ old('hire_date', $employee->hire_date?->format('Y-m-d')) }}" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Confirmation Date</label>
                    <input type="date" name="confirmation_date" value="{{ old('confirmation_date', $employee->confirmation_date?->format('Y-m-d')) }}"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Salary ({{$employee->salary_currency}})</label>
                    <input type="number" name="basic_salary" value="{{ old('basic_salary', $employee->basic_salary) }}" step="0.01"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Employment Type</label>
                    <select name="employment_type" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        @foreach(['full_time','part_time','contract'] as $t)
                        <option value="{{ $t }}" {{ old('employment_type', $employee->employment_type) === $t ? 'selected' : '' }}>{{ ucwords(str_replace('_',' ',$t)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                </div>

                <div class="bg-blue-50 border border-blue-200 rounded-lg px-4 py-3 text-sm text-blue-700">
                    ℹ️ Company information (name, address, branding) is managed centrally in
                    <a href="{{ route('settings.company') }}" class="underline font-medium">Company Settings</a>.
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-gray-600 mb-1">Notes</label>
                    <textarea name="notes" rows="3"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none resize-none">{{ old('notes', $employee->notes) }}</textarea>
                </div>
            </div>
            <div class="flex gap-3 pt-4 border-t border-gray-100">
                <a href="{{ route('employees.show', $employee) }}"
                    class="flex-1 text-center border border-gray-300 text-gray-700 text-sm px-4 py-2.5 rounded-lg hover:bg-gray-50 transition">
                    Cancel
                </a>
                <button type="submit"
                    class="flex-1 bg-blue-600 text-white text-sm font-semibold px-4 py-2.5 rounded-lg hover:bg-blue-700 transition">
                    Save Changes
                </button>
            </div>
        </div>
    </form>
</div>
@endsection