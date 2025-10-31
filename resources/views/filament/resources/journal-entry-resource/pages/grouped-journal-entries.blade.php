<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filter Form --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
            <form wire:submit.prevent="applyFilters">
                {{ $this->form }}
                
                <div class="mt-4 flex justify-end">
                    <x-filament::button type="submit" color="primary">
                        Apply Filters
                    </x-filament::button>
                </div>
            </form>
        </div>

        {{-- Summary Statistics --}}
        @if (!empty($summary))
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Entries</div>
                <div class="text-2xl font-bold text-gray-900 dark:text-white mt-2">
                    {{ number_format($summary['total_entries']) }}
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Debit</div>
                <div class="text-2xl font-bold text-green-600 dark:text-green-400 mt-2">
                    Rp {{ number_format($summary['total_debit'], 2) }}
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Credit</div>
                <div class="text-2xl font-bold text-red-600 dark:text-red-400 mt-2">
                    Rp {{ number_format($summary['total_credit'], 2) }}
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6">
                <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Status</div>
                <div class="flex items-center mt-2">
                    @if ($summary['is_balanced'])
                        <x-filament::badge color="success">
                            Balanced
                        </x-filament::badge>
                    @else
                        <x-filament::badge color="danger">
                            Unbalanced
                        </x-filament::badge>
                    @endif
                </div>
            </div>
        </div>
        @endif

        {{-- Grouped Journal Entries with Alpine.js Dropdowns --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Journal Entries by Parent COA
                </h3>
            </div>

            <div class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($groupedData as $index => $parent)
                    <div x-data="{ open: false }" class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        {{-- Parent COA Row --}}
                        <div 
                            @click="open = !open" 
                            class="px-6 py-4 cursor-pointer flex items-center justify-between"
                        >
                            <div class="flex items-center space-x-4 flex-1">
                                {{-- Dropdown Icon --}}
                                <div class="flex-shrink-0">
                                    <svg 
                                        x-show="!open"
                                        class="w-5 h-5 text-gray-400" 
                                        fill="none" 
                                        stroke="currentColor" 
                                        viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                    <svg 
                                        x-show="open" 
                                        x-cloak
                                        class="w-5 h-5 text-gray-400" 
                                        fill="none" 
                                        stroke="currentColor" 
                                        viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>

                                {{-- COA Info --}}
                                <div class="flex-1 grid grid-cols-12 gap-4 items-center">
                                    <div class="col-span-1">
                                        <span class="text-sm font-mono text-gray-600 dark:text-gray-300">
                                            {{ $parent['code'] }}
                                        </span>
                                    </div>
                                    
                                    <div class="col-span-4">
                                        <div class="font-semibold text-gray-900 dark:text-white">
                                            {{ $parent['name'] }}
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $parent['type'] }}
                                        </div>
                                    </div>

                                    <div class="col-span-2 text-right">
                                        <div class="text-sm font-medium text-green-600 dark:text-green-400">
                                            Rp {{ number_format($parent['total_debit'], 2) }}
                                        </div>
                                    </div>

                                    <div class="col-span-2 text-right">
                                        <div class="text-sm font-medium text-red-600 dark:text-red-400">
                                            Rp {{ number_format($parent['total_credit'], 2) }}
                                        </div>
                                    </div>

                                    <div class="col-span-2 text-right">
                                        <div class="text-sm font-bold {{ $parent['balance'] >= 0 ? 'text-blue-600 dark:text-blue-400' : 'text-orange-600 dark:text-orange-400' }}">
                                            Rp {{ number_format($parent['balance'], 2) }}
                                        </div>
                                    </div>

                                    <div class="col-span-1 text-right">
                                        @if (!empty($parent['children']))
                                            <x-filament::badge color="info" size="sm">
                                                {{ count($parent['children']) }} child{{ count($parent['children']) > 1 ? 'ren' : '' }}
                                            </x-filament::badge>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Children COAs (Collapsed Content) --}}
                        <div 
                            x-show="open" 
                            x-collapse
                            class="bg-gray-50 dark:bg-gray-900/50"
                        >
                            @if (!empty($parent['children']))
                                <div class="px-6 py-2 space-y-2">
                                    @foreach ($parent['children'] as $childIndex => $child)
                                        <div x-data="{ childOpen: false }" class="border-l-4 border-primary-500 bg-white dark:bg-gray-800 rounded-r-lg overflow-hidden">
                                            {{-- Child COA Header --}}
                                            <div 
                                                @click="childOpen = !childOpen"
                                                class="px-4 py-3 cursor-pointer flex items-center justify-between hover:bg-gray-100 dark:hover:bg-gray-700"
                                            >
                                                <div class="flex items-center space-x-4 flex-1">
                                                    {{-- Dropdown Icon --}}
                                                    <div class="flex-shrink-0">
                                                        <svg 
                                                            x-show="!childOpen"
                                                            class="w-4 h-4 text-gray-400" 
                                                            fill="none" 
                                                            stroke="currentColor" 
                                                            viewBox="0 0 24 24"
                                                        >
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                                        </svg>
                                                        <svg 
                                                            x-show="childOpen" 
                                                            x-cloak
                                                            class="w-4 h-4 text-gray-400" 
                                                            fill="none" 
                                                            stroke="currentColor" 
                                                            viewBox="0 0 24 24"
                                                        >
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                        </svg>
                                                    </div>

                                                    {{-- Child COA Info --}}
                                                    <div class="flex-1 grid grid-cols-12 gap-4 items-center">
                                                        <div class="col-span-1">
                                                            <span class="text-xs font-mono text-gray-600 dark:text-gray-300">
                                                                {{ $child['code'] }}
                                                            </span>
                                                        </div>
                                                        
                                                        <div class="col-span-5">
                                                            <div class="text-sm font-medium text-gray-900 dark:text-white">
                                                                {{ $child['name'] }}
                                                            </div>
                                                        </div>

                                                        <div class="col-span-2 text-right">
                                                            <div class="text-xs text-green-600 dark:text-green-400">
                                                                Rp {{ number_format($child['total_debit'], 2) }}
                                                            </div>
                                                        </div>

                                                        <div class="col-span-2 text-right">
                                                            <div class="text-xs text-red-600 dark:text-red-400">
                                                                Rp {{ number_format($child['total_credit'], 2) }}
                                                            </div>
                                                        </div>

                                                        <div class="col-span-2 text-right">
                                                            <div class="text-xs font-semibold {{ $child['balance'] >= 0 ? 'text-blue-600' : 'text-orange-600' }}">
                                                                Rp {{ number_format($child['balance'], 2) }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Child Entries (Journal Entry Details) --}}
                                            <div 
                                                x-show="childOpen" 
                                                x-collapse
                                                class="bg-gray-100 dark:bg-gray-900"
                                            >
                                                @if (!empty($child['entries']))
                                                    <div class="px-4 py-2">
                                                        <table class="w-full text-xs">
                                                            <thead class="bg-gray-200 dark:bg-gray-800">
                                                                <tr>
                                                                    <th class="px-3 py-2 text-left">Date</th>
                                                                    <th class="px-3 py-2 text-left">Reference</th>
                                                                    <th class="px-3 py-2 text-left">Description</th>
                                                                    <th class="px-3 py-2 text-right">Debit</th>
                                                                    <th class="px-3 py-2 text-right">Credit</th>
                                                                    <th class="px-3 py-2 text-center">Type</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                                                @foreach ($child['entries'] as $entry)
                                                                    <tr class="hover:bg-gray-200 dark:hover:bg-gray-800">
                                                                        <td class="px-3 py-2 whitespace-nowrap">
                                                                            {{ \Carbon\Carbon::parse($entry['date'])->format('d M Y') }}
                                                                        </td>
                                                                        <td class="px-3 py-2">{{ $entry['reference'] ?? '-' }}</td>
                                                                        <td class="px-3 py-2">{{ $entry['description'] ?? '-' }}</td>
                                                                        <td class="px-3 py-2 text-right text-green-600 dark:text-green-400">
                                                                            {{ $entry['debit'] > 0 ? 'Rp ' . number_format($entry['debit'], 2) : '-' }}
                                                                        </td>
                                                                        <td class="px-3 py-2 text-right text-red-600 dark:text-red-400">
                                                                            {{ $entry['credit'] > 0 ? 'Rp ' . number_format($entry['credit'], 2) : '-' }}
                                                                        </td>
                                                                        <td class="px-3 py-2 text-center">
                                                                            <span class="px-2 py-1 rounded-full text-xs font-semibold
                                                                                {{ $entry['journal_type'] === 'sales' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300' : '' }}
                                                                                {{ $entry['journal_type'] === 'purchase' ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300' : '' }}
                                                                                {{ $entry['journal_type'] === 'depreciation' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300' : '' }}
                                                                                {{ !in_array($entry['journal_type'], ['sales', 'purchase', 'depreciation']) ? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' : '' }}
                                                                            ">
                                                                                {{ $entry['journal_type'] ?? 'N/A' }}
                                                                            </span>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Parent Direct Entries (if any) --}}
                            @if (!empty($parent['entries']))
                                <div class="px-6 py-4 bg-gray-100 dark:bg-gray-900">
                                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Direct Entries</h4>
                                    <table class="w-full text-xs">
                                        <thead class="bg-gray-200 dark:bg-gray-800">
                                            <tr>
                                                <th class="px-3 py-2 text-left">Date</th>
                                                <th class="px-3 py-2 text-left">Reference</th>
                                                <th class="px-3 py-2 text-left">Description</th>
                                                <th class="px-3 py-2 text-right">Debit</th>
                                                <th class="px-3 py-2 text-right">Credit</th>
                                                <th class="px-3 py-2 text-center">Type</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                                            @foreach ($parent['entries'] as $entry)
                                                <tr class="hover:bg-gray-100 dark:hover:bg-gray-700">
                                                    <td class="px-3 py-2 whitespace-nowrap">
                                                        {{ \Carbon\Carbon::parse($entry['date'])->format('d M Y') }}
                                                    </td>
                                                    <td class="px-3 py-2">{{ $entry['reference'] ?? '-' }}</td>
                                                    <td class="px-3 py-2">{{ $entry['description'] ?? '-' }}</td>
                                                    <td class="px-3 py-2 text-right text-green-600 dark:text-green-400">
                                                        {{ $entry['debit'] > 0 ? 'Rp ' . number_format($entry['debit'], 2) : '-' }}
                                                    </td>
                                                    <td class="px-3 py-2 text-right text-red-600 dark:text-red-400">
                                                        {{ $entry['credit'] > 0 ? 'Rp ' . number_format($entry['credit'], 2) : '-' }}
                                                    </td>
                                                    <td class="px-3 py-2 text-center">
                                                        <span class="px-2 py-1 rounded-full text-xs font-semibold
                                                            {{ $entry['journal_type'] === 'sales' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300' : '' }}
                                                            {{ $entry['journal_type'] === 'purchase' ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300' : '' }}
                                                            {{ $entry['journal_type'] === 'depreciation' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300' : '' }}
                                                            {{ !in_array($entry['journal_type'], ['sales', 'purchase', 'depreciation']) ? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' : '' }}
                                                        ">
                                                            {{ $entry['journal_type'] ?? 'N/A' }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-6 py-12 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">No journal entries found</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Try adjusting your filters or date range.
                        </p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <style>
        [x-cloak] { display: none !important; }
    </style>
</x-filament-panels::page>
