{{-- File: resources/views/settings/company.blade.php --}}
@extends('layouts.app')
@section('title', 'Company Settings')
@section('page-title', 'Company Settings')

@section('content')
<form method="POST" action="{{ route('settings.company.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Left: Preview --}}
        <div class="space-y-5">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <h3 class="font-semibold text-gray-700 text-sm mb-4 uppercase tracking-wide">Branding Preview</h3>

                @if($settings->logo_url)
                <div class="mb-4">
                    <p class="text-xs text-gray-400 mb-2">Company Logo</p>
                    <img src="{{ asset('storage/' .$settings->logo_path) }}" alt="Logo" class="max-h-20 border border-gray-200 rounded p-2">
                </div>
                @endif

                @if($settings->header_image_url)
                <div class="mb-4">
                    <p class="text-xs text-gray-400 mb-2">Header Image</p>
                    <img src="{{ asset('storage/'.$settings->header_image_url) }}" alt="Header" class="w-full border border-gray-200 rounded">
                </div>
                @endif

                <div class="mb-4">
                    <p class="text-xs text-gray-400 mb-2">Color Scheme</p>
                    <div class="flex gap-3">
                        <div class="text-center">
                            <div class="w-16 h-16 rounded-lg border border-gray-200 mb-1"
                                style="background-color: {{ $settings->primary_color }}"></div>
                            <span class="text-xs text-gray-500">Primary</span>
                        </div>
                        <div class="text-center">
                            <div class="w-16 h-16 rounded-lg border border-gray-200 mb-1"
                                style="background-color: {{ $settings->secondary_color }}"></div>
                            <span class="text-xs text-gray-500">Secondary</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: Form --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Company Information --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h3 class="font-semibold text-gray-800 mb-4">Company Information</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-gray-600 mb-1">Company Name *</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $settings->company_name) }}" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-gray-600 mb-1">Legal Name</label>
                        <input type="text" name="company_legal_name" value="{{ old('company_legal_name', $settings->company_legal_name) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Registration Number</label>
                        <input type="text" name="registration_number" value="{{ old('registration_number', $settings->registration_number) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Tax Number</label>
                        <input type="text" name="tax_number" value="{{ old('tax_number', $settings->tax_number) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-gray-600 mb-1">Address *</label>
                        <textarea name="address" rows="2" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none resize-none">{{ old('address', $settings->address) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">City</label>
                        <input type="text" name="city" value="{{ old('city', $settings->city) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">State/Province</label>
                        <input type="text" name="state" value="{{ old('state', $settings->state) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Postal Code</label>
                        <input type="text" name="postal_code" value="{{ old('postal_code', $settings->postal_code) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Country</label>
                        <input type="text" name="country" value="{{ old('country', $settings->country) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $settings->phone) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Email</label>
                        <input type="email" name="email" value="{{ old('email', $settings->email) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Website</label>
                        <input type="url" name="website" value="{{ old('website', $settings->website) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                </div>
            </div>

            {{-- Branding --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h3 class="font-semibold text-gray-800 mb-4">Branding</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Company Logo</label>
                        <input type="file" name="logo" accept="image/*"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <p class="text-xs text-gray-400 mt-1">PNG or JPG, max 2MB. Recommended: 200x80px</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Header Image</label>
                        <input type="file" name="header_image" accept="image/*"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <p class="text-xs text-gray-400 mt-1">Optional letterhead background. Recommended: 800x200px</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Primary Color</label>
                        <input type="color" name="primary_color" value="{{ old('primary_color', $settings->primary_color) }}"
                            class="w-full h-10 border border-gray-300 rounded-lg cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Secondary Color</label>
                        <input type="color" name="secondary_color" value="{{ old('secondary_color', $settings->secondary_color) }}"
                            class="w-full h-10 border border-gray-300 rounded-lg cursor-pointer">
                    </div>
                </div>
            </div>

            {{-- Default Signature --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h3 class="font-semibold text-gray-800 mb-4">Default Letter Signatory</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Signatory Name</label>
                        <input type="text" name="default_signatory_name" value="{{ old('default_signatory_name', $settings->default_signatory_name) }}"
                            placeholder="e.g. Jane Smith"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Signatory Title</label>
                        <input type="text" name="default_signatory_title" value="{{ old('default_signatory_title', $settings->default_signatory_title) }}"
                            placeholder="e.g. HR Manager"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-gray-600 mb-1">Default Signature Image</label>
                        <input type="file" name="default_signature" accept="image/*"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        <p class="text-xs text-gray-400 mt-1">PNG with transparent background recommended. Max 1MB.</p>
                        @if($settings->default_signature_url)
                        <div class="mt-2 inline-block">
                            <img src="{{ $settings->default_signature_url }}" alt="Current signature" class="max-h-16 border border-gray-200 rounded p-2">
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Custom Header/Footer HTML --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h3 class="font-semibold text-gray-800 mb-4">Custom Letter Header/Footer</h3>
                <p class="text-sm text-gray-500 mb-4">Advanced: Override default letter header/footer with custom HTML.</p>

                <div class="mb-4">
                    <label class="block text-xs font-medium text-gray-600 mb-1">Custom Header HTML</label>
                    <textarea name="letter_header_html" rows="4"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono focus:ring-2 focus:ring-blue-500 outline-none resize-none">{{ old('letter_header_html', $settings->letter_header_html) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Custom Footer HTML</label>
                    <textarea name="letter_footer_html" rows="4"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono focus:ring-2 focus:ring-blue-500 outline-none resize-none">{{ old('letter_footer_html', $settings->letter_footer_html) }}</textarea>
                </div>
            </div>

            {{-- Submit --}}
            <div class="flex gap-3">
                <button type="submit"
                    class="flex-1 bg-blue-600 text-white font-semibold py-3 rounded-lg hover:bg-blue-700 transition">
                    💾 Save Settings
                </button>
            </div>
        </div>
    </div>
</form>
@endsection