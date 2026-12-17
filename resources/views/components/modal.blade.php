@props([
    'title' => '',
    'closeUrl' => '/',
    'open' => false,
])

@php
    $isOpen = filter_var($open, FILTER_VALIDATE_BOOLEAN);
@endphp

<div x-data="{ open: {{ $isOpen ? 'true' : 'false' }} }" x-show="open" @click="open = false; window.location='{{ $closeUrl }}'" class="fixed inset-0 z-50 flex items-center justify-center overflow-auto" style="background-color: rgba(0, 0, 0, 0.5); {{ $isOpen ? '' : 'display:none;' }}">>
    <div class="bg-white rounded-lg shadow-lg max-w-lg w-full mx-4" @click.stop>
        <div class="flex justify-between items-center border-b px-4 py-2">
            <h2 class="text-lg font-semibold text-center w-full">{{ $title }}</h2>
            <a href="{{ $closeUrl }}" @click="open = false" class="text-gray-500 hover:text-gray-700">&times;</a>
        </div>
        <div class="p-4">
            {{ $slot }}
        </div>
    </div>
</div>
