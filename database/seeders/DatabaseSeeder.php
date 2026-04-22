<?php
// ============================================================
// FILE: database/seeders/DatabaseSeeder.php
// ============================================================
namespace Database\Seeders;

use App\Models\Employee;
use App\Models\LetterTemplate;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
  public function run(): void
  {
    // Clear permission cache
    app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

    // -----------------------------------------------
    // 1. Create all permissions
    // -----------------------------------------------
    $permissions = [
      // Employees
      'view employees',
      'manage employees',

      // Letters
      'view letters',
      'generate letters',
      'edit letters',
      'delete letters',

      // Templates
      'view templates',
      'manage templates',

      // Users
      'manage users',

      // Batches
      'view batches',
    ];

    foreach ($permissions as $perm) {
      Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }

    // -----------------------------------------------
    // 2. Create roles and assign permissions
    // -----------------------------------------------
    $superAdmin = Role::firstOrCreate(['name' => 'super_admin']);
    $superAdmin->syncPermissions(Permission::all());

    $hrManager = Role::firstOrCreate(['name' => 'hr_manager']);
    $hrManager->syncPermissions([
      'view employees',
      'manage employees',
      'view letters',
      'generate letters',
      'edit letters',
      'view templates',
      'manage templates',
      'view batches',
    ]);

    $hrStaff = Role::firstOrCreate(['name' => 'hr_staff']);
    $hrStaff->syncPermissions([
      'view employees',
      'view letters',
      'generate letters',
      'edit letters',
      'view templates',
      'view batches',
    ]);

    $employeeRole = Role::firstOrCreate(['name' => 'employee']);
    $employeeRole->syncPermissions([
      'view letters',
    ]);

    // -----------------------------------------------
    // 3. Create demo users
    // -----------------------------------------------
    $superAdminUser = User::firstOrCreate(
      ['email' => 'superadmin@example.com'],
      [
        'name'     => 'Super Admin',
        'password' => Hash::make('password'),
        'is_active' => true,
      ]
    );
    $superAdminUser->syncRoles(['super_admin']);

    $hrManagerUser = User::firstOrCreate(
      ['email' => 'hrmanager@example.com'],
      [
        'name'     => 'Sarah HR Manager',
        'password' => Hash::make('password'),
        'is_active' => true,
      ]
    );
    $hrManagerUser->syncRoles(['hr_manager']);

    $hrStaffUser = User::firstOrCreate(
      ['email' => 'hrstaff@example.com'],
      [
        'name'     => 'Tom HR Staff',
        'password' => Hash::make('password'),
        'is_active' => true,
      ]
    );
    $hrStaffUser->syncRoles(['hr_staff']);

    $employeeUser = User::firstOrCreate(
      ['email' => 'employee@example.com'],
      [
        'name'     => 'John Doe',
        'password' => Hash::make('password'),
        'is_active' => true,
      ]
    );
    $employeeUser->syncRoles(['employee']);

    // -----------------------------------------------
    // 4. Create default letter template
    // -----------------------------------------------
    LetterTemplate::firstOrCreate(
      ['slug' => 'default-confirmation'],
      [
        'name'        => 'Standard Confirmation Letter',
        'description' => 'Default employee confirmation letter template',
        'category'    => 'confirmation',
        'is_default'  => true,
        'is_active'   => true,
        'created_by'  => $superAdminUser->id,
        'updated_by'  => $superAdminUser->id,
        'placeholders' => ['employee_name', 'position', 'department', 'hire_date', 'confirmation_date', 'company_name', 'letter_date', 'reference_number', 'salary', 'recipient_name', 'recipient_title'],
        'components'  => [
          ['id' => 'header',  'type' => 'header',  'order' => 1],
          ['id' => 'address', 'type' => 'address', 'order' => 2],
          ['id' => 'subject', 'type' => 'subject', 'order' => 3],
          ['id' => 'body',    'type' => 'body',    'order' => 4],
          ['id' => 'terms',   'type' => 'terms',   'order' => 5],
          ['id' => 'footer',  'type' => 'footer',  'order' => 6],
        ],
        'content'     => self::defaultTemplateContent(),
      ]
    );

    // -----------------------------------------------
    // 5. Create sample employees
    // -----------------------------------------------
    $departments = ['Engineering', 'Finance', 'Marketing', 'Operations', 'HR'];
    $positions   = ['Software Developer', 'Accountant', 'Marketing Analyst', 'Operations Manager', 'HR Coordinator'];

    for ($i = 1; $i <= 10; $i++) {

      $deptIndex = ($i - 1) % count($departments);

      Employee::firstOrCreate(
        ['employee_number' => sprintf('EMP-%04d', $i)],
        [
          'first_name'      => fake()->firstName(),
          'last_name'       => fake()->lastName(),
          'email'           => "employee{$i}@example.com",
          'phone'           => fake()->phoneNumber(),

          'position'        => $positions[$deptIndex],
          'department'      => $departments[$deptIndex],

          // 'company_name'    => 'Acme Corporation',
          // 'company_address' => '123 Business Park, Johannesburg, 2001',

          'hire_date'       => now()->subMonths(rand(3, 12)),
          'probation_end_date' => now()->subMonths(rand(0, 2)),
          'confirmation_date'  => null,

          'basic_salary'    => rand(20000, 80000),
          'salary_currency' => 'USD',
          'pay_frequency'   => 'monthly',

          'employment_type' => 'permanent', // ✅ matches migration
          'status'          => $i <= 6 ? 'probation' : 'confirmed',
        ]
      );
    }


    $this->command->info('✓ Roles, permissions, users, templates and employees seeded!');
  }

  private static function defaultTemplateContent(): string
  {
    return <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
  body { 
    font-family: Arial, sans-serif; 
    font-size: 13px; 
    color: #222; 
    line-height: 1.7; 
    margin: 0; 
    padding: 0; 
  }
  .letter-wrap { 
    max-width: 750px; 
    margin: 40px auto; 
    padding: 40px 50px; 
  }
  .company-header { 
    text-align: center; 
    border-bottom: 2px solid {{primary_color}}; 
    padding-bottom: 18px; 
    margin-bottom: 28px; 
  }
  .company-logo {
    max-height: 80px;
    margin-bottom: 10px;
    display: block;
    margin-left: auto;
    margin-right: auto;
  }
  .company-name { 
    font-size: 22px; 
    font-weight: bold; 
    color: {{primary_color}}; 
    letter-spacing: 1px; 
  }
  .company-tagline { 
    font-size: 11px; 
    color: #666; 
    margin-top: 2px; 
  }
  .letter-date { 
    text-align: right; 
    margin-bottom: 20px; 
    color: #555; 
    font-size: 12px; 
  }
  .recipient-block { 
    margin-bottom: 24px; 
  }
  .subject-line { 
    font-weight: bold; 
    text-decoration: underline; 
    margin: 24px 0 16px; 
    font-size: 14px; 
    color: {{primary_color}}; 
  }
  .body-text p { 
    margin: 0 0 14px; 
  }
  .highlight { 
    background: #f0f4ff; 
    border-left: 4px solid {{primary_color}}; 
    padding: 12px 18px; 
    margin: 20px 0; 
    border-radius: 3px; 
  }
  .conditions { 
    margin: 16px 0; 
    padding-left: 20px; 
  }
  .conditions li { 
    margin-bottom: 8px; 
  }
  .signature-block { 
    margin-top: 40px; 
  }
  .signature-image {
    max-height: 60px;
    max-width: 200px;
    margin: 20px 0 10px 0;
    display: block;
  }
  .signature-name { 
    font-weight: bold; 
    margin-top: 5px; 
  }
  .ref-number { 
    font-size: 11px; 
    color: #888; 
    margin-top: 4px; 
  }
  .footer-bar { 
    border-top: 1px solid #ccc; 
    margin-top: 40px; 
    padding-top: 12px; 
    text-align: center; 
    font-size: 10px; 
    color: #999; 
  }
  /* Hide images if data is empty */
  img[src=""], img[src="data:;base64,"], img:not([src]) {
    display: none !important;
  }
</style>
</head>
<body>
<div class="letter-wrap">

  <!-- HEADER -->
  <div class="company-header">
    <img src="{{company_logo_url}}" alt="{{company_name}} Logo" class="company-logo">
    <div class="company-name">{{company_name}}</div>
    <div class="company-tagline">Human Resources Department</div>
  </div>

  <!-- DATE & REF -->
  <div class="letter-date">{{letter_date}}</div>
  <div class="ref-number">Ref: {{reference_number}}</div>

  <!-- RECIPIENT -->
  <div class="recipient-block">
    <strong>{{recipient_title}} {{recipient_name}}</strong><br>
    {{position}}<br>
    {{department}} Department<br>
    {{company_name}}
  </div>

  <!-- SUBJECT -->
  <div class="subject-line">RE: CONFIRMATION OF EMPLOYMENT</div>

  <!-- BODY -->
  <div class="body-text">
    <p>Dear {{recipient_title}} {{recipient_name}},</p>

    <p>We are pleased to confirm your permanent employment with <strong>{{company_name}}</strong> with effect from <strong>{{confirmation_date}}</strong>.</p>

    <p>Your confirmed position is as follows:</p>

    <div class="highlight">
      <strong>Position:</strong> {{position}}<br>
      <strong>Department:</strong> {{department}}<br>
      <strong>Date of Appointment:</strong> {{hire_date}}<br>
      <strong>Confirmation Effective Date:</strong> {{confirmation_date}}<br>
      <strong>Remuneration:</strong> {{salary}} per month (Cost to Company)
    </div>

    <p>Your employment is subject to the following conditions:</p>
    <ul class="conditions">
      <li>You are required to comply with all company policies and procedures as amended from time to time.</li>
      <li>This letter of confirmation is subject to your continued satisfactory performance.</li>
      <li>Standard terms and conditions of employment as per your original contract of employment remain in force.</li>
      <li>Leave entitlements will be in accordance with the Basic Conditions of Employment Act and company policy.</li>
    </ul>

    <p>We congratulate you on your successful completion of the probationary period and look forward to your continued contribution to the organisation.</p>

    <p>Should you have any queries regarding the above, please do not hesitate to contact the Human Resources department.</p>
  </div>

  <!-- SIGNATURE BLOCK -->
  <div class="signature-block">
    <p>Yours sincerely,</p>
    
    <!-- This will show either the actual signed signature or the default signature -->
    <img src="{{default_signature_url}}" alt="Signature" class="signature-image">
    
    <div class="signature-name">{{signatory_name}}</div>
    <div>{{signatory_title}}</div>
    <div>{{company_name}}</div>
  </div>

  <!-- FOOTER -->
  <div class="footer-bar">
    {{company_name}} | {{company_address}} | {{company_phone}} | {{company_email}}<br>
    Reg: {{company_registration}} | VAT: {{company_tax_number}} | Confidential Document
  </div>

</div>
</body>
</html>
HTML;
  }
}
