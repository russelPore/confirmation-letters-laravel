<?php
/*
══════════════════════════════════════════════════════════════════
FILE: app/Services/TemplateService.php
══════════════════════════════════════════════════════════════════
*/

namespace App\Services;

use App\Models\Employee;
use App\Models\LetterTemplate;

class TemplateService
{
    /**
     * All supported placeholder keys with human labels.
     */
    public static function getAvailablePlaceholders(): array
    {
        return [
            // Employee
            'employee_name'        => 'Full Name',
            'employee_first_name'  => 'First Name',
            'employee_last_name'   => 'Last Name',
            'employee_number'      => 'Employee Number',
            'employee_email'       => 'Employee Email',
            'employee_phone'       => 'Employee Phone',
            // Employment
            'position'             => 'Position / Job Title',
            'department'           => 'Department',
            'grade'                => 'Grade / Level',
            'employment_type'      => 'Employment Type',
            'hire_date'            => 'Date of Hire',
            'probation_end_date'   => 'Probation End Date',
            'confirmation_date'    => 'Confirmation Date',
            // Compensation
            'basic_salary'         => 'Basic Salary',
            'salary_currency'      => 'Salary Currency',
            'pay_frequency'        => 'Pay Frequency',
            // Company
            'company_name'         => 'Company Name',
            'company_address'      => 'Company Address',
            'branch'               => 'Branch',
            'report_to'            => 'Reports To (Manager)',
            // Dates
            'today_date'           => "Today's Date",
            'today_year'           => "Current Year",
            // Letter
            'subject'              => 'Letter Subject',
            'reference_number'     => 'Reference Number',
            'effective_date'       => 'Effective Date',
            // Sender
            'sender_name'          => 'Sender Name',
            'sender_title'         => 'Sender Title',
            'sender_email'         => 'Sender Email',
            'sender_company'       => 'Sender Company',
            // Signature
            'signature_block'      => 'Signature Block (auto-placed)',
        ];
    }

    /**
     * Replace {{token}} placeholders in HTML content with actual values.
     */
    public function resolvePlaceholders(string $html, array $values): string
    {
        foreach ($values as $key => $value) {
            $html = str_replace('{{' . $key . '}}', $value, $html);
        }
        // Leave unresolved placeholders visible for debugging
        return $html;
    }

    /**
     * Extract all {{placeholder}} tokens found in an HTML string.
     */
    public function extractTokens(string $html): array
    {
        preg_match_all('/\{\{(\w+)\}\}/', $html, $matches);
        return array_unique($matches[1] ?? []);
    }

    /**
     * Build default confirmation letter HTML template.
     */
    public function buildDefaultConfirmationTemplate(): string
    {
        return <<<'HTML'
<div class="letter-wrapper" style="font-family: inherit; max-width: 700px; margin: 0 auto; padding: 20px;">

    <!-- Company Header -->
    <div class="letter-header" style="text-align:center; margin-bottom: 30px; border-bottom: 2px solid #1a1a2e; padding-bottom: 16px;">
        <h1 style="margin:0; color:#1a1a2e; font-size:1.6em;">{{company_name}}</h1>
        <p style="margin:4px 0; color:#555; font-size:0.9em;">{{company_address}}</p>
    </div>

    <!-- Date & Reference -->
    <div style="margin-bottom: 20px;">
        <p style="margin:0; text-align:right;"><strong>Date:</strong> {{today_date}}</p>
        <p style="margin:4px 0; text-align:right;"><strong>Ref:</strong> {{reference_number}}</p>
    </div>

    <!-- Addressee -->
    <div class="addressee-block" style="margin-bottom: 24px;">
        <p style="margin:0;"><strong>{{receiver_name}}</strong></p>
        <p style="margin:2px 0; color:#555;">{{position}}</p>
        <p style="margin:2px 0; color:#555;">{{department}}</p>
        <p style="margin:2px 0; color:#555;">{{receiver_address}}</p>
    </div>

    <!-- Subject -->
    <div style="margin-bottom: 24px;">
        <p style="margin:0;"><strong>Dear {{employee_first_name}},</strong></p>
    </div>

    <div style="margin-bottom: 20px;">
        <p style="margin:0; font-weight:bold; text-decoration:underline; text-align:center; font-size:1.1em;">
            RE: CONFIRMATION OF EMPLOYMENT
        </p>
    </div>

    <!-- Body -->
    <div class="letter-body" style="line-height: 1.8;">
        <p>We are pleased to inform you that following the successful completion of your probationary period, your employment with <strong>{{company_name}}</strong> has been confirmed with effect from <strong>{{confirmation_date}}</strong>.</p>

        <p>Your terms of employment are summarised below:</p>

        <table style="width:100%; border-collapse:collapse; margin: 16px 0;">
            <tbody>
                <tr style="background:#f0f4ff;">
                    <td style="padding:8px 12px; border:1px solid #ddd; width:40%;"><strong>Position</strong></td>
                    <td style="padding:8px 12px; border:1px solid #ddd;">{{position}}</td>
                </tr>
                <tr>
                    <td style="padding:8px 12px; border:1px solid #ddd;"><strong>Department</strong></td>
                    <td style="padding:8px 12px; border:1px solid #ddd;">{{department}}</td>
                </tr>
                <tr style="background:#f0f4ff;">
                    <td style="padding:8px 12px; border:1px solid #ddd;"><strong>Date of Engagement</strong></td>
                    <td style="padding:8px 12px; border:1px solid #ddd;">{{hire_date}}</td>
                </tr>
                <tr>
                    <td style="padding:8px 12px; border:1px solid #ddd;"><strong>Basic Salary</strong></td>
                    <td style="padding:8px 12px; border:1px solid #ddd;">{{basic_salary}} per {{pay_frequency}}</td>
                </tr>
                <tr style="background:#f0f4ff;">
                    <td style="padding:8px 12px; border:1px solid #ddd;"><strong>Employment Type</strong></td>
                    <td style="padding:8px 12px; border:1px solid #ddd;">{{employment_type}}</td>
                </tr>
                <tr>
                    <td style="padding:8px 12px; border:1px solid #ddd;"><strong>Reports To</strong></td>
                    <td style="padding:8px 12px; border:1px solid #ddd;">{{report_to}}</td>
                </tr>
            </tbody>
        </table>

        <p>We are confident that you will continue to grow and contribute positively to the organisation. Please do not hesitate to reach out to the HR department if you have any questions regarding your employment terms.</p>

        <p>Congratulations on your confirmation!</p>

        <p>Yours sincerely,</p>
    </div>

    <!-- Signature Block -->
    <div class="letter-footer" style="margin-top: 32px;">
        {{signature_block}}
    </div>

</div>
HTML;
    }
}