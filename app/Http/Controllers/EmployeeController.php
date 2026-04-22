<?php
// ============================================================
// FILE: app/Http/Controllers/EmployeeController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\LetterTemplate;
use App\Services\LetterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EmployeeController extends Controller
{
    public function __construct(private LetterService $letterService)
    {
        $this->middleware('auth');
        $this->middleware('permission:view employees')->only(['index', 'show']);
        $this->middleware('permission:manage employees')->only(['create', 'store', 'edit', 'update', 'destroy']);
    }

    public function index(Request $request)
    {
        $employees = Employee::query()
            ->when($request->search, fn($q, $v) => $q->search($v))
            ->when($request->status, fn($q, $v) => $q->byStatus($v))
            ->when($request->department, fn($q, $v) => $q->where('department', $v))
            ->withCount('letters')
            ->with(['letters' => fn($q) => $q->latest()->limit(1)])
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $departments = Employee::distinct()->pluck('department')->sort()->values();

        $stats = [
            'total'      => Employee::count(),
            'probation'  => Employee::byStatus('probation')->count(),
            'confirmed'  => Employee::byStatus('confirmed')->count(),
            'needs_conf' => Employee::byStatus('probation')
                ->where('hire_date', '<=', now()->subMonths(3))
                ->count(),
        ];

        return view('employees.index', compact('employees', 'departments', 'stats'));
    }

    public function create()
    {
        return view('employees.create');
    }

    public function store(Request $request)
    {

        $validated = $request->validate([
            'employee_number'  => 'required|string|unique:employees',
            'first_name'       => 'required|string|max:100',
            'last_name'        => 'required|string|max:100',
            'email'            => 'required|email|unique:employees',
            'phone'            => 'nullable|string|max:20',
            'position'         => 'required|string|max:150',
            'department'       => 'required|string|max:100',
            // 'company_name'     => 'required|string|max:200',
            // 'company_address'  => 'nullable|string',
            'hire_date'        => 'required|date',
            'confirmation_date' => 'nullable|date',
            'basic_salary'           => 'nullable|numeric|min:0',
            'employment_type'  => 'required|in:full_time,part_time,contract',
            'status'           => 'required|in:probation,confirmed,terminated',
            'notes'            => 'nullable|string',
        ]);

        Log::info("validated", [$validated]);

        $employee = Employee::create($validated);

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', "Employee {$employee->full_name} created successfully.");
    }

    public function show(Employee $employee)
    {
        $employee->load(['letters.template', 'letters.generatedBy']);

        $letters = $employee->letters()
            ->with(['template', 'generatedBy'])
            ->orderByDesc('created_at')
            ->paginate(10);

        $templates = LetterTemplate::active()->get();
        Log::info($employee);

        $availablePlaceholders = [
            'Employee Details' => [
                'employee_name' => 'Full name of the employee',
                'employee_email' => 'Employee email address',
                'employee_id' => 'Internal employee ID',
            ],
            'Company Details' => [
                'company_name' => 'Company registered name',
                'company_address' => 'Company physical address',
            ],
        ];

        return view('employees.show', compact(
            'employee',
            'letters',
            'templates',
            'availablePlaceholders' // 👈 REQUIRED
        ));
    }

    public function edit(Employee $employee)
    {
        $availablePlaceholders = [
            'Employee Details' => [
                'employee_name' => 'Full name of the employee',
                'employee_email' => 'Employee email address',
                'employee_id' => 'Internal employee ID',
            ],
            'Company Details' => [
                'company_name' => 'Company registered name',
                'company_address' => 'Company physical address',
            ],
        ];
        return view('employees.edit', compact('employee', 'availablePlaceholders'));
    }

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'first_name'       => 'required|string|max:100',
            'last_name'        => 'required|string|max:100',
            'email'            => 'required|email|unique:employees,email,' . $employee->id,
            'phone'            => 'nullable|string|max:20',
            'position'         => 'required|string|max:150',
            'department'       => 'required|string|max:100',
            // 'company_name'     => 'required|string|max:200',
            // 'company_address'  => 'nullable|string',
            'hire_date'        => 'required|date',
            'confirmation_date' => 'nullable|date',
            'basic_salary'           => 'nullable|numeric|min:0',
            'employment_type'  => 'required|in:full_time,part_time,contract',
            'status'           => 'required|in:probation,confirmed,terminated',
            'notes'            => 'nullable|string',
        ]);

        Log::info("Update validated Data: ", $validated);

        $employee->update($validated);

        // Mark any existing generated letters as outdated
        $this->letterService->markExistingLettersOutdated($employee, 'Employee details were updated');

        return redirect()
            ->route('employees.show', $employee)
            ->with('success', 'Employee updated. Existing letters have been marked as outdated.');
    }

    public function destroy(Employee $employee)
    {
        $employee->delete();
        return redirect()
            ->route('employees.index')
            ->with('success', 'Employee removed.');
    }
}
