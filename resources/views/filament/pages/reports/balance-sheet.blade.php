<x-filament::page>
    <div>
        <form wire:submit.prevent>
            {{ $this->form }}
        </form>

        @php($data = $this->getReportData())

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
            <div class="p-4 border rounded">
                <h2 class="font-semibold mb-3">A. Aset</h2>
                @foreach ($data['assets'] as $group)
                    <div class="mb-2">
                        <div class="text-sm font-medium text-gray-600">{{ $group['parent'] }}</div>
                        <div class="mt-1 space-y-1">
                            @foreach ($group['items'] as $row)
                                <div class="flex justify-between">
                                    <a class="text-primary-600 hover:underline" href="{{ route('filament.admin.resources.chart-of-accounts.view', ['record' => $row['coa']->id]) }}?start={{ now()->startOfYear()->format('Y-m-d') }}&end={{ $asOfDate ?? now()->format('Y-m-d') }}" target="_blank">
                                        {{ $row['coa']->code }} - {{ $row['coa']->name }}
                                    </a>
                                    <span>Rp {{ number_format($row['balance']) }}</span>
                                </div>
                            @endforeach
                            <div class="flex justify-between font-medium">
                                <span>Subtotal</span>
                                <span>Rp {{ number_format($group['subtotal']) }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="flex justify-between font-bold border-t pt-2">
                    <span>Total Aset</span>
                    <span>Rp {{ number_format($data['asset_total']) }}</span>
                </div>
            </div>

            <div class="p-4 border rounded">
                <h2 class="font-semibold mb-3">B. Kewajiban</h2>
                @foreach ($data['liabilities'] as $group)
                    <div class="mb-2">
                        <div class="text-sm font-medium text-gray-600">{{ $group['parent'] }}</div>
                        <div class="mt-1 space-y-1">
                            @foreach ($group['items'] as $row)
                                <div class="flex justify-between">
                                    <a class="text-primary-600 hover:underline" href="{{ route('filament.admin.resources.chart-of-accounts.view', ['record' => $row['coa']->id]) }}?start={{ now()->startOfYear()->format('Y-m-d') }}&end={{ $asOfDate ?? now()->format('Y-m-d') }}" target="_blank">
                                        {{ $row['coa']->code }} - {{ $row['coa']->name }}
                                    </a>
                                    <span>Rp {{ number_format($row['balance']) }}</span>
                                </div>
                            @endforeach
                            <div class="flex justify-between font-medium">
                                <span>Subtotal</span>
                                <span>Rp {{ number_format($group['subtotal']) }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="flex justify-between font-bold border-t pt-2">
                    <span>Total Kewajiban</span>
                    <span>Rp {{ number_format($data['liab_total']) }}</span>
                </div>

                <h2 class="font-semibold mt-6 mb-3">C. Modal</h2>
                @foreach ($data['equity'] as $group)
                    <div class="mb-2">
                        <div class="text-sm font-medium text-gray-600">{{ $group['parent'] }}</div>
                        <div class="mt-1 space-y-1">
                            @foreach ($group['items'] as $row)
                                <div class="flex justify-between">
                                    <a class="text-primary-600 hover:underline" href="{{ route('filament.admin.resources.chart-of-accounts.view', ['record' => $row['coa']->id]) }}?start={{ now()->startOfYear()->format('Y-m-d') }}&end={{ $asOfDate ?? now()->format('Y-m-d') }}" target="_blank">
                                        {{ $row['coa']->code }} - {{ $row['coa']->name }}
                                    </a>
                                    <span>Rp {{ number_format($row['balance']) }}</span>
                                </div>
                            @endforeach
                            <div class="flex justify-between font-medium">
                                <span>Subtotal</span>
                                <span>Rp {{ number_format($group['subtotal']) }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="flex justify-between">
                    <span>Laba Ditahan (s/d periode)</span>
                    <span>Rp {{ number_format($data['retained_earnings']) }}</span>
                </div>
                @if(($data['current_earnings'] ?? 0) != 0)
                <div class="flex justify-between">
                    <span>Laba Tahun Berjalan</span>
                    <span>Rp {{ number_format($data['current_earnings']) }}</span>
                </div>
                @endif
                <div class="flex justify-between font-bold border-t pt-2">
                    <span>Total Modal</span>
                    <span>Rp {{ number_format($data['equity_total']) }}</span>
                </div>
            </div>
        </div>

        <div class="mt-6 p-4 border rounded flex items-center justify-between">
            <div>
                <div class="text-sm text-gray-600">Auto Balance</div>
                <div class="font-semibold {{ $data['balanced'] ? 'text-green-600' : 'text-red-600' }}">
                    {{ $data['balanced'] ? 'Balanced' : 'Tidak Seimbang' }}
                </div>
            </div>
            <div class="text-right">
                <div>Total Aset: <span class="font-semibold">Rp {{ number_format($data['asset_total']) }}</span></div>
                <div>Total Kewajiban + Modal: <span class="font-semibold">Rp {{ number_format($data['liab_total'] + $data['equity_total']) }}</span></div>
            </div>
        </div>

        @php($compareData = $this->getCompareData())
        @if($compareData)
        <div class="mt-4 p-4 border rounded bg-gray-50">
            <div class="font-semibold mb-2">Perbandingan Periode</div>
            <div class="flex items-center justify-between">
                <div>
                    <div>Total Aset (Banding)</div>
                    <div>Total Kewajiban + Modal (Banding)</div>
                    <div>Status</div>
                </div>
                <div class="text-right">
                    <div>Rp {{ number_format($compareData['asset_total']) }}</div>
                    <div>Rp {{ number_format($compareData['liab_total'] + $compareData['equity_total']) }}</div>
                    <div class="font-semibold {{ $compareData['balanced'] ? 'text-green-600' : 'text-red-600' }}">{{ $compareData['balanced'] ? 'Balanced' : 'Tidak Seimbang' }}</div>
                </div>
            </div>
        </div>
        @endif

        <div class="mt-6 flex gap-2">
            <x-filament::button wire:click="$refresh">Refresh</x-filament::button>
            <x-filament::button color="gray" wire:click="exportXlsx">Export Excel</x-filament::button>
            <x-filament::button color="gray" wire:click="exportCsv">Export CSV</x-filament::button>
            <x-filament::button color="gray" wire:click="printPdf">Print PDF</x-filament::button>
        </div>
    </div>
</x-filament::page>
