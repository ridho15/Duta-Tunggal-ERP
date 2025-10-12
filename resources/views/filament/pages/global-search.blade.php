@extends('filament-panels::page')

@section('content')
<div class="space-y-6">
    <!-- Search Form -->
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Pencarian Global</h2>

        <form wire:submit.prevent="search" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="searchQuery" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Kata Kunci
                    </label>
                    <input
                        type="text"
                        id="searchQuery"
                        wire:model.live.debounce.500ms="searchQuery"
                        placeholder="Masukkan kata kunci pencarian..."
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white"
                    >
                </div>

                <div>
                    <label for="searchCategory" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Kategori
                    </label>
                    <select
                        id="searchCategory"
                        wire:model.live="searchCategory"
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white"
                    >
                        <option value="all">Semua</option>
                        <option value="products">Produk</option>
                        <option value="customers">Pelanggan</option>
                        <option value="suppliers">Supplier</option>
                        <option value="invoices">Invoice</option>
                        <option value="purchase_orders">Purchase Order</option>
                        <option value="sale_orders">Sale Order</option>
                        <option value="chart_of_accounts">Chart of Account</option>
                    </select>
                </div>
            </div>
        </form>
    </div>

    <!-- Search Results -->
    @if($results->count() > 0)
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
            Hasil Pencarian ({{ $results->count() }})
        </h3>

        <div class="space-y-3">
            @foreach($results as $result)
            <div class="border border-gray-200 dark:border-gray-600 rounded-lg p-4 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <h4 class="text-sm font-medium text-gray-900 dark:text-white">
                            {{ $result['title'] }}
                        </h4>
                        <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                            {{ $result['subtitle'] }}
                        </p>

                        @if(isset($result['details']) && count($result['details']) > 0)
                        <div class="flex flex-wrap gap-4 mt-2">
                            @foreach($result['details'] as $key => $value)
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                <strong>{{ $key }}:</strong> {{ $value }}
                            </span>
                            @endforeach
                        </div>
                        @endif
                    </div>

                    <a
                        href="{{ $result['url'] }}"
                        class="ml-4 px-3 py-1 text-sm bg-primary-600 text-white rounded-md hover:bg-primary-700 transition-colors"
                        target="_blank"
                    >
                        Lihat
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @elseif($searchQuery && strlen($searchQuery) >= 2)
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
        <div class="text-center py-8">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Tidak ada hasil</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Tidak ditemukan hasil untuk "{{ $searchQuery }}"
            </p>
        </div>
    </div>
    @endif
</div>
@endsection