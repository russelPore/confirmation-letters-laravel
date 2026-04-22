{{-- FILE: resources/views/batches/create.blade.php --}}
@extends('layouts.app')
@section('title', 'Batch Generate Letters')
@section('page-title', 'Batch Letter Generation')

@section('content')
<form method="POST" action="{{ route('batches.store') }}" x-data="batchForm()">
    @csrf

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Left: Config --}}
        <div class="space-y-5">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <h3 class="font-semibold text-gray-700 text-sm mb-4 uppercase tracking-wide">Batch Settings</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Batch Name (optional)</label>
                        <input type="text" name="batch_name"
                               value="{{ old('batch_name') }}"
                               placeholder="e.g. Q1 2024 Confirmations"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Template <span class="text-red-500">*</span></label>
                        <select name="template_id" required
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                            <option value="">Select template…</option>
                            @foreach($templates as $tpl)
                            <option value="{{ $tpl->id }}" {{ $tpl->is_default ? 'selected' : '' }}>
                                {{ $tpl->name }}{{ $tpl->is_default ? ' (Default)' : '' }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Filter helpers --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <h3 class="font-semibold text-gray-700 text-sm mb-3 uppercase tracking-wide">Quick Select</h3>
                <div class="space-y-2">
                    <button type="button" @click="selectAll()"
                            class="w-full text-sm border border-gray-300 rounded-lg px-3 py-2 hover:bg-gray-50 transition text-left">
                        ✅ Select all visible
                    </button>
                    <button type="button" @click="selectNone()"
                            class="w-full text-sm border border-gray-300 rounded-lg px-3 py-2 hover:bg-gray-50 transition text-left">
                        ☐ Deselect all
                    </button>
                    <button type="button" @click="selectProbation()"
                            class="w-full text-sm border border-amber-300 text-amber-700 rounded-lg px-3 py-2 hover:bg-amber-50 transition text-left">
                        ⚠️ Only overdue probation
                    </button>
                </div>

                <div class="mt-4 pt-4 border-t border-gray-100">
                    <div class="bg-blue-50 rounded-lg p-3">
                        <p class="text-xs text-blue-700 font-semibold">Selected:</p>
                        <p class="text-2xl font-bold text-blue-800" x-text="selectedCount"></p>
                        <p class="text-xs text-blue-600">employees</p>
                    </div>
                </div>
            </div>

            {{-- Filter by dept --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <h3 class="font-semibold text-gray-700 text-sm mb-3 uppercase tracking-wide">Filter by Department</h3>
                <div class="space-y-1.5">
                    <button type="button" @click="filterDept = ''"
                            :class="filterDept === '' ? 'bg-blue-600 text-white' : 'bg-gray-50 text-gray-700 hover:bg-gray-100'"
                            class="w-full text-xs rounded-lg px-3 py-1.5 text-left transition">
                        All Departments
                    </button>
                    @foreach($departments as $dept)
                    <button type="button" @click="filterDept = '{{ $dept }}'"
                            :class="filterDept === '{{ $dept }}' ? 'bg-blue-600 text-white' : 'bg-gray-50 text-gray-700 hover:bg-gray-100'"
                            class="w-full text-xs rounded-lg px-3 py-1.5 text-left transition">
                        {{ $dept }}
                    </button>
                    @endforeach
                </div>
            </div>

            <div class="flex gap-3">
                <a href="{{ route('batches.index') }}"
                   class="flex-1 text-center border border-gray-300 text-gray-700 text-sm px-4 py-2.5 rounded-lg hover:bg-gray-50 transition">
                    Cancel
                </a>
                <button type="submit"
                        :disabled="selectedCount === 0"
                        class="flex-1 bg-blue-600 text-white text-sm font-semibold px-4 py-2.5 rounded-lg hover:bg-blue-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    🚀 Queue Batch
                </button>
            </div>
        </div>

        {{-- Right: Employee table --}}
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="flex items-center gap-3 px-5 py-3 bg-gray-50 border-b border-gray-200">
                    <input type="text" placeholder="Search employees…"
                           x-model="search"
                           class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    <span class="text-xs text-gray-400" x-text="filteredEmployees.length + ' shown'"></span>
                </div>
                <div class="overflow-y-auto" style="max-height: 600px;">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50 sticky top-0">
                            <tr>
                                <th class="w-12 px-4 py-3">
                                    <input type="checkbox" @click="toggleAll()"
                                           class="w-4 h-4 text-blue-600 rounded border-gray-300">
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Employee</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden sm:table-cell">Department</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase hidden md:table-cell">Hire Date</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            <template x-for="emp in filteredEmployees" :key="emp.id">
                                <tr :class="isSelected(emp.id) ? 'bg-blue-50' : 'hover:bg-gray-50'"
                                    class="cursor-pointer transition"
                                    @click="toggleEmployee(emp.id)">
                                    <td class="px-4 py-3" @click.stop>
                                        <input type="checkbox"
                                               :name="isSelected(emp.id) ? 'employee_ids[]' : ''"
                                               :value="emp.id"
                                               :checked="isSelected(emp.id)"
                                               @change="toggleEmployee(emp.id)"
                                               class="w-4 h-4 text-blue-600 rounded border-gray-300">
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2">
                                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-semibold text-xs shrink-0"
                                                 x-text="emp.first_name[0]"></div>
                                            <div>
                                                <p class="text-sm font-medium text-gray-900" x-text="emp.first_name + ' ' + emp.last_name"></p>
                                                <p class="text-xs text-gray-400" x-text="emp.employee_number"></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-500 hidden sm:table-cell" x-text="emp.department"></td>
                                    <td class="px-4 py-3 text-sm text-gray-500 hidden md:table-cell" x-text="emp.hire_date"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</form>
@endsection

@push('scripts')
<script>
function batchForm() {
    const allEmployees = @js($employees->map(fn($e) => [
        'id'              => $e->id,
        'first_name'      => $e->first_name,
        'last_name'       => $e->last_name,
        'employee_number' => $e->employee_number,
        'department'      => $e->department,
        'hire_date'       => $e->hire_date?->format('d M Y'),
        'status'          => $e->status,
        'needs_conf'      => $e->needsConfirmation(),
    ]));

    return {
        allEmployees,
        selected: [],
        search: '',
        filterDept: '',

        get filteredEmployees() {
            return this.allEmployees.filter(e => {
                const matchSearch = !this.search ||
                    (e.first_name + ' ' + e.last_name + e.employee_number + e.department)
                    .toLowerCase().includes(this.search.toLowerCase());
                const matchDept = !this.filterDept || e.department === this.filterDept;
                return matchSearch && matchDept;
            });
        },

        get selectedCount() { return this.selected.length; },

        isSelected(id)    { return this.selected.includes(id); },
        toggleEmployee(id) {
            if (this.isSelected(id)) {
                this.selected = this.selected.filter(s => s !== id);
            } else {
                this.selected.push(id);
            }
        },
        selectAll()      { this.filteredEmployees.forEach(e => { if (!this.isSelected(e.id)) this.selected.push(e.id); }); },
        selectNone()     { this.selected = []; },
        selectProbation(){ this.filteredEmployees.filter(e => e.needs_conf).forEach(e => { if (!this.isSelected(e.id)) this.selected.push(e.id); }); },
        toggleAll()      { this.selectedCount === this.filteredEmployees.length ? this.selectNone() : this.selectAll(); },
    };
}
</script>
@endpush