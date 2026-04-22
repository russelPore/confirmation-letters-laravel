{{-- FILE: resources/views/layouts/app.blade.php --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-gray-50">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ConfirmHR') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body class="h-full font-sans antialiased" x-data="{ sidebarOpen: false }">

    <div class="min-h-full flex">

        {{-- ==================== SIDEBAR ==================== --}}
        {{-- Mobile overlay --}}
        <div x-show="sidebarOpen"
            x-transition:enter="transition-opacity ease-linear duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="sidebarOpen = false"
            class="fixed inset-0 bg-gray-900/80 z-40 lg:hidden"></div>

        {{-- Sidebar panel --}}
        <aside class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 shadow-2xl flex flex-col
                  transform transition-transform duration-300 ease-in-out
                  lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">

            {{-- Logo --}}
            <div class="flex items-center gap-3 h-16 px-6 bg-slate-800 border-b border-slate-700 shrink-0">
                <div class="w-8 h-8 rounded-lg bg-blue-500 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <span class="text-white font-bold text-sm tracking-wide">ConfirmHR</span>
                    <p class="text-slate-400 text-xs">Letter Management</p>
                </div>
            </div>

            {{-- FILE: resources/views/layouts/app.blade.php --}}
            {{-- Find the <nav> section inside the sidebar and replace with: --}}

            <nav class="flex-1 px-3 py-4 overflow-y-auto space-y-1">
                @php
                $currentUser = auth()->user();

                // Main menu items
                $mainNav = [
                ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'permission' => null],
                ['route' => 'employees.index', 'label' => 'Employees', 'icon' => 'users', 'permission' => 'view employees'],
                ['route' => 'letters.index', 'label' => 'Letters', 'icon' => 'document', 'permission' => 'view letters'],
                ['route' => 'templates.index', 'label' => 'Templates', 'icon' => 'template', 'permission' => 'view templates'],
                ['route' => 'batches.index', 'label' => 'Batch Jobs', 'icon' => 'batch', 'permission' => 'generate letters'],
                ];

                // Settings items
                $settingsNav = [];
                if ($currentUser->can('manage users')) {
                $settingsNav[] = ['route' => 'users.index', 'label' => 'Users & Roles', 'icon' => 'users'];
                $settingsNav[] = ['route' => 'settings.company', 'label' => 'Company Settings', 'icon' => 'building'];
                }
                $settingsNav[] = ['route' => 'signatures.index', 'label' => 'My Signatures', 'icon' => 'signature'];

                // Check for pending reviews (HR Managers only)
                $pendingReviews = 0;
                if ($currentUser->hasRole('hr_manager')) {
                $pendingReviews = \App\Models\ConfirmationLetter::where('workflow_status', 'pending_review')->count();
                }
                @endphp

                {{-- Main Navigation --}}
                @foreach($mainNav as $item)
                @if(!isset($item['permission']) || $currentUser->can($item['permission']))
                @php
                $active = request()->routeIs($item['route'] . '*');
                // Add badge for letters if there are pending reviews
                $badge = ($item['route'] === 'letters.index' && $pendingReviews > 0) ? $pendingReviews : null;
                @endphp
                <a href="{{ route($item['route']) }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                      {{ $active ? 'bg-blue-600 text-white shadow' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    @include('partials.icon', ['name' => $item['icon'], 'class' => 'w-5 h-5 shrink-0'])
                    <span class="flex-1">{{ $item['label'] }}</span>
                    @if($badge)
                    <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 text-xs font-bold text-white bg-red-500 rounded-full">
                        {{ $badge }}
                    </span>
                    @endif
                </a>
                @endif
                @endforeach

                {{-- Settings Section --}}
                @if(count($settingsNav) > 0)
                <div class="mt-4 pt-4 border-t border-slate-700">
                    <p class="px-3 text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Settings</p>

                    @foreach($settingsNav as $item)
                    @php $active = request()->routeIs($item['route'] . '*'); @endphp
                    <a href="{{ route($item['route']) }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                      {{ $active ? 'bg-blue-600 text-white shadow' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        @include('partials.icon', ['name' => $item['icon'], 'class' => 'w-5 h-5 shrink-0'])
                        {{ $item['label'] }}
                    </a>
                    @endforeach
                </div>
                @endif
            </nav>



            {{-- User footer --}}
            <div class="border-t border-slate-700 p-4 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-blue-500 flex items-center justify-center text-white font-semibold text-sm shrink-0">
                        {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-white text-sm font-medium truncate">{{ auth()->user()->name }}</p>
                        <p class="text-slate-400 text-xs truncate">{{ auth()->user()->getRoleNames()->first() }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-slate-400 hover:text-white transition-colors" title="Sign out">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- ==================== MAIN CONTENT ==================== --}}
        <div class="flex-1 flex flex-col lg:pl-64 min-w-0">

            {{-- Top bar --}}
            <header class="sticky top-0 z-30 bg-white border-b border-gray-200 h-16 flex items-center px-4 lg:px-8 gap-4 shadow-sm">
                {{-- Mobile menu toggle --}}
                <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden text-gray-500 hover:text-gray-700">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                {{-- Page title --}}
                <h1 class="text-lg font-semibold text-gray-800 truncate">@yield('page-title', 'Dashboard')</h1>

                {{-- Right side: Notifications + Actions --}}
                <div class="ml-auto flex items-center gap-3">
                    {{-- Notifications Bell --}}
                    @include('partials.notifications')

                    {{-- Page-specific actions --}}
                    @yield('header-actions')
                </div>
            </header>

            {{-- Flash messages --}}
            @if(session('success'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
                class="mx-6 mt-4 bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 flex items-center gap-2 text-sm">
                <svg class="w-5 h-5 text-green-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                {{ session('success') }}
            </div>
            @endif

            @if(session('error'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
                class="mx-6 mt-4 bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 flex items-center gap-2 text-sm">
                <svg class="w-5 h-5 text-red-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                </svg>
                {{ session('error') }}
            </div>
            @endif

            {{-- Page content --}}
            <main class="flex-1 px-4 lg:px-8 py-6">
                @yield('content')
            </main>

            {{-- Footer --}}
            <footer class="border-t border-gray-200 px-8 py-4 text-center text-xs text-gray-400">
                ConfirmHR &copy; {{ date('Y') }} — Employee Confirmation Letter Management System
            </footer>
        </div>

    </div>

    @stack('scripts')
</body>

</html>