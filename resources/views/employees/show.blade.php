{{-- FILE: resources/views/employees/show.blade.php --}}
@extends('layouts.app')
@section('title', $employee->full_name)
@section('page-title', $employee->full_name)

@section('header-actions')
@can('manage employees')
<a href="{{ route('employees.edit', $employee) }}"
    class="inline-flex items-center gap-2 border border-gray-300 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg hover:bg-gray-50 transition">
    Edit Employee
</a>
@endcan
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- LEFT: Employee profile --}}
    <div class="space-y-5">

        {{-- Profile card --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 text-center">
            <div class="w-20 h-20 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-bold text-3xl mx-auto mb-3">
                {{ strtoupper(substr($employee->first_name, 0, 1)) }}
            </div>
            <h2 class="text-xl font-bold text-gray-900">{{ $employee->full_name }}</h2>
            <p class="text-gray-500 text-sm">{{ $employee->position }}</p>
            <p class="text-gray-400 text-xs mt-1">{{ $employee->employee_number }}</p>
            <div class="mt-4">
                @php
                $statusColors = ['probation'=>'yellow','confirmed'=>'green','terminated'=>'red'];
                $c = $statusColors[$employee->status] ?? 'gray';
                @endphp
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-{{ $c }}-100 text-{{ $c }}-800">
                    {{ ucfirst($employee->status) }}
                </span>
            </div>
            @if($employee->needs_confirmation)
            <div class="mt-3 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 text-xs text-amber-700">
                ⚠️ Probation period exceeded — confirmation letter due
            </div>
            @endif
        </div>

        {{-- Details --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
            <h3 class="font-semibold text-gray-700 mb-4 text-sm uppercase tracking-wide">Employee Details</h3>
            <dl class="space-y-3">
                @foreach([
                ['label'=>'Email', 'value'=>$employee->email],
                ['label'=>'Phone', 'value'=>$employee->phone ?? '—'],
                ['label'=>'Department', 'value'=>$employee->department],
                ['label'=>'Employment Type', 'value'=>ucwords(str_replace('_',' ',$employee->employment_type))],
                ['label'=>'Hire Date', 'value'=>$employee->hire_date?->format('d M Y')],
                ['label'=>'Confirmation Date', 'value'=>$employee->confirmation_date?->format('d M Y') ?? '—'],
                ['label'=>'Salary', 'value'=>$employee->formatted_salary],
                ['label'=>'Company', 'value'=>$employee->company_name],
                ] as $item)
                <div class="flex justify-between gap-2">
                    <dt class="text-xs text-gray-400 font-medium uppercase tracking-wide shrink-0">{{ $item['label'] }}</dt>
                    <dd class="text-sm text-gray-800 text-right">{{ $item['value'] }}</dd>
                </div>
                @endforeach
            </dl>
        </div>
    </div>

    {{-- RIGHT: Letters + Generate --}}
    <div class="lg:col-span-2 space-y-5">

        {{-- Generate letter form --}}
        @can('generate letters')
        <div class="bg-white rounded-xl border border-blue-200 shadow-sm p-6" x-data="{ showExtra: false, extraFields: [] }">
            <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 4v16m8-8H4" />
                </svg>
                Generate Confirmation Letter
            </h3>
            <form method="POST" action="{{ route('letters.store') }}">
                @csrf
                <input type="hidden" name="employee_id" value="{{ $employee->id }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                    {{-- Template --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-gray-600 mb-1">Template <span class="text-red-500">*</span></label>
                        <select name="template_id" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                            <option value="">Select a template…</option>
                            @foreach($templates as $tpl)
                            <option value="{{ $tpl->id }}" {{ $tpl->is_default ? 'selected' : '' }}>
                                {{ $tpl->name }} {{ $tpl->is_default ? '(Default)' : '' }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Override recipient --}}
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Recipient Title</label>
                        <input type="text" name="recipient_title" placeholder="Mr. / Mrs. / Dr."
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Recipient Name</label>
                        <input type="text" name="recipient_name" value="{{ $employee->full_name }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Recipient Email</label>
                        <input type="email" name="recipient_email" value="{{ $employee->email }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Recipient Address</label>
                        <input type="text" name="recipient_address"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                </div>

                {{-- Extra fields --}}
                <div class="mb-4">
                    <button type="button" @click="showExtra = !showExtra"
                        class="text-xs text-blue-600 hover:text-blue-800 font-medium flex items-center gap-1">
                        <span x-text="showExtra ? '▼' : '▶'"></span>
                        Add custom fields (optional)
                    </button>
                    <div x-show="showExtra" x-transition class="mt-3 space-y-2">
                        <template x-for="(field, i) in extraFields" :key="i">
                            <div class="flex gap-2">
                                <input type="text" :name="`extra_fields[${i}][key]`" x-model="field.key"
                                    placeholder="Field key (e.g. bonus_amount)"
                                    class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                                <input type="text" :name="`extra_fields[${i}][value]`" x-model="field.value"
                                    placeholder="Value"
                                    class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                                <button type="button" @click="extraFields.splice(i,1)"
                                    class="text-red-400 hover:text-red-600 px-2">✕</button>
                            </div>
                        </template>
                        <button type="button" @click="extraFields.push({key:'',value:''})"
                            class="text-xs text-gray-500 hover:text-gray-700 border border-dashed border-gray-300 rounded-lg px-3 py-2 w-full hover:bg-gray-50 transition">
                            + Add field
                        </button>
                    </div>
                </div>

                <button type="submit"
                    class="w-full bg-blue-600 text-white font-semibold py-2.5 rounded-lg hover:bg-blue-700 transition text-sm">
                    📄 Queue Letter Generation
                </button>
            </form>
        </div>
        @endcan

        {{-- Letters list --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h3 class="font-semibold text-gray-800">Letter History</h3>
                <span class="text-xs text-gray-400">{{ $letters->total() }} total</span>
            </div>
            @if($letters->isEmpty())
            <p class="text-gray-400 text-sm text-center py-12">No letters generated yet.</p>
            @else
            <ul class="divide-y divide-gray-100">
                @foreach($letters as $letter)
                @php $badge = $letter->status_badge; @endphp
                <li class="px-5 py-4 hover:bg-gray-50 transition">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                <span class="font-medium text-gray-900 text-sm">{{ $letter->reference_number }}</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                             bg-{{ $badge['color'] }}-100 text-{{ $badge['color'] }}-800">
                                    {{ $badge['label'] }}
                                </span>
                                @if($letter->needs_update)
                                <span class="text-xs text-orange-600 font-medium">⚠ Needs Update</span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-500">
                                Template: {{ $letter->template?->name ?? 'N/A' }} ·
                                By: {{ $letter->generatedBy?->name }} ·
                                {{ $letter->created_at->diffForHumans() }}
                            </p>
                            @if($letter->needs_update_reason)
                            <p class="text-xs text-orange-500 mt-1">{{ $letter->needs_update_reason }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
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
                            @can('generate letters')
                            @if(in_array($letter->status, ['outdated','failed']))
                            <form method="POST" action="{{ route('letters.regenerate', $letter) }}" class="inline">
                                @csrf
                                <button type="submit" class="text-xs text-purple-600 hover:text-purple-800 font-medium">Regenerate</button>
                            </form>
                            @endif
                            @endcan
                        </div>
                    </div>
                </li>
                @endforeach
            </ul>
            @if($letters->hasPages())
            <div class="px-5 py-3 border-t border-gray-100">{{ $letters->links() }}</div>
            @endif
            @endif
        </div>
    </div>
</div>
@endsection