<div x-data="{ open: false }" class="relative" @click.away="open = false">
    {{-- Bell button --}}
    <button @click="open = !open"
        type="button"
        class="relative p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        @php
        $unreadCount = auth()->user()->unreadNotifications->count();
        @endphp
        @if($unreadCount > 0)
        <span class="absolute top-1 right-1 flex h-5 w-5">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
            <span class="relative inline-flex items-center justify-center rounded-full h-5 w-5 bg-red-500 text-white text-xs font-bold">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        </span>
        @endif
    </button>

    {{-- Dropdown panel --}}
    <div x-show="open"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        style="display: none;"
        class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-lg shadow-xl border border-gray-200 z-50">

        <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800 text-sm">Notifications</h3>
            @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.mark-all-read') }}" class="inline">
                @csrf
                <button type="submit" class="text-xs text-blue-600 hover:text-blue-800 font-medium">
                    Mark all read
                </button>
            </form>
            @endif
        </div>

        <div class="overflow-y-auto max-h-96">
            @forelse(auth()->user()->notifications->take(10) as $notification)
            <a href="{{ $notification->data['action_url'] ?? '#' }}"
                @click="open = false"
                class="block px-4 py-3 hover:bg-gray-50 transition border-b border-gray-50
                      {{ is_null($notification->read_at) ? 'bg-blue-50' : '' }}">
                <div class="flex gap-3">
                    <div class="shrink-0">
                        <div class="w-10 h-10 rounded-full {{ is_null($notification->read_at) ? 'bg-blue-100' : 'bg-gray-100' }} flex items-center justify-center">
                            <svg class="w-5 h-5 {{ is_null($notification->read_at) ? 'text-blue-600' : 'text-gray-400' }}"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-gray-900 {{ is_null($notification->read_at) ? 'font-semibold' : 'font-medium' }}">
                            {{ $notification->data['message'] ?? 'Notification' }}
                        </p>
                        @if(isset($notification->data['employee_name']))
                        <p class="text-xs text-gray-600 mt-0.5">
                            {{ $notification->data['employee_name'] }}
                        </p>
                        @endif
                        <p class="text-xs text-gray-400 mt-1">
                            @if(isset($notification->data['reference_number']))
                            {{ $notification->data['reference_number'] }} ·
                            @endif
                            {{ $notification->created_at->diffForHumans() }}
                        </p>
                    </div>
                    @if(is_null($notification->read_at))
                    <div class="shrink-0 flex items-center">
                        <div class="w-2 h-2 rounded-full bg-blue-500"></div>
                    </div>
                    @endif
                </div>
            </a>
            @empty
            <div class="px-4 py-12 text-center text-gray-400">
                <svg class="w-12 h-12 mx-auto mb-2 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                <p class="text-sm">No notifications</p>
            </div>
            @endforelse
        </div>

        @if(auth()->user()->notifications->count() > 10)
        <div class="px-4 py-3 border-t border-gray-100 text-center bg-gray-50">
            <a href="{{ route('notifications.index') }}"
                @click="open = false"
                class="text-xs text-blue-600 hover:text-blue-800 font-medium">
                View all notifications →
            </a>
        </div>
        @endif
    </div>
</div>