<?php
// File: app/Http/Controllers/CompanySettingsController.php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CompanySettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'permission:manage users']); // Only super admins
    }

    public function index()
    {
        $settings = CompanySetting::current();
        return view('settings.company', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'company_name'              => 'required|string|max:200',
            'company_legal_name'        => 'nullable|string|max:200',
            'registration_number'       => 'nullable|string|max:100',
            'tax_number'                => 'nullable|string|max:100',
            'address'                   => 'required|string',
            'city'                      => 'nullable|string|max:100',
            'state'                     => 'nullable|string|max:100',
            'postal_code'               => 'nullable|string|max:20',
            'country'                   => 'required|string|max:100',
            'phone'                     => 'nullable|string|max:50',
            'email'                     => 'nullable|email',
            'website'                   => 'nullable|url',
            'logo'                      => 'nullable|image|max:2048',
            'header_image'              => 'nullable|image|max:2048',
            'primary_color'             => 'required|string|size:7',
            'secondary_color'           => 'required|string|size:7',
            'letter_header_html'        => 'nullable|string',
            'letter_footer_html'        => 'nullable|string',
            'default_signatory_name'    => 'nullable|string|max:200',
            'default_signatory_title'   => 'nullable|string|max:200',
            'default_signature'         => 'nullable|image|max:1024',
            'use_existing_signature'    => 'nullable|exists:signatures,id', // NEW
        ]);

        $settings = CompanySetting::current();

        // Handle logo upload
        if ($request->hasFile('logo')) {
            if ($settings->logo_path) {
                Storage::disk('public')->delete($settings->logo_path);
            }
            $validated['logo_path'] = $request->file('logo')->store('company/logos', 'public');
        }

        // Handle header image upload
        if ($request->hasFile('header_image')) {
            if ($settings->header_image_path) {
                Storage::disk('public')->delete($settings->header_image_path);
            }
            $validated['header_image_path'] = $request->file('header_image')->store('company/headers', 'public');
        }

        // ✅ NEW: Handle default signature - either upload or use existing
        if ($request->hasFile('default_signature')) {
            // Upload new signature
            if ($settings->default_signature_path) {
                Storage::disk('public')->delete($settings->default_signature_path);
            }
            $validated['default_signature_path'] = $request->file('default_signature')
                ->store('company/signatures', 'public');
        } elseif ($request->filled('use_existing_signature')) {
            // Use existing signature from user's signature library
            $signature = \App\Models\Signature::findOrFail($request->use_existing_signature);

            // Verify user owns this signature
            if ($signature->user_id === auth()->id() || auth()->user()->can('manage users')) {
                $validated['default_signature_path'] = $signature->signature_path;

                // Optionally update signatory info from signature
                if (empty($request->default_signatory_name) && $signature->title) {
                    $validated['default_signatory_name'] = $signature->user->name;
                }
                if (empty($request->default_signatory_title) && $signature->title) {
                    $validated['default_signatory_title'] = $signature->title;
                }
            }
        }

        $settings->update($validated);

        return redirect()
            ->route('settings.company')
            ->with('success', 'Company settings updated successfully.');
    }
}
