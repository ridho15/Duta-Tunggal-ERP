<x-filament-panels::page>
    @php
        $data = $this->getBalanceSheetData();
        $comparison = $this->getComparisonData();
        $drillDownData = $this->getDrillDownData();
    @endphp

    <style>
        @media print {
            .no-print {
                display: none !important;
            }

            .fi-topbar,
            .fi-sidebar,
            .fi-page-header,
            .filter-section,
            button {
                display: none !important;
            }

            .balance-sheet-table {
                page-break-inside: avoid;
            }

            body {
                margin: 0;
                padding: 20px;
            }

            .print-header {
                display: block !important;
                text-align: center;
                margin-bottom: 20px;
            }
        }

        .print-header {
            display: none;
        }

        /* Modern Card Design */
        .modern-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
        }

        .modern-card:hover {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            transform: translateY(-2px);
        }

        /* Summary Cards with Icons */
        .summary-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            transition: all 0.2s ease;
        }

        .summary-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .summary-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 1rem;
        }

        .summary-label {
            color: #64748b;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.5rem;
        }

        .summary-value {
            font-size: 1.75rem;
            font-weight: 800;
            line-height: 1.2;
        }

        .assets-icon { background: linear-gradient(135deg, #10b981, #059669); color: white; }
        .liabilities-icon { background: linear-gradient(135deg, #f59e0b, #d97706); color: white; }
        .equity-icon { background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; }
        .ratio-icon { background: linear-gradient(135deg, #8b5cf6, #7c3aed); color: white; }

        /* Section Headers */
        .section-header {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: white;
            padding: 1.25rem 2rem;
            font-weight: 700;
            font-size: 1.125rem;
            border-radius: 12px;
            margin: 2rem 0 1.5rem 0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }

        .section-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, transparent 30%, rgba(255,255,255,0.1) 50%, transparent 70%);
            transform: translateX(-100%);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .section-header.assets {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .section-header.liabilities {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }

        .section-header.equity {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }

        /* Subsection Headers */
        .subsection-header {
            font-weight: 700;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin: 1.5rem 0 1rem 0;
            background: #f8fafc;
            border-left: 4px solid #3b82f6;
            color: #1e293b;
            font-size: 1rem;
        }

        /* Account Rows */
        .account-row {
            padding: 0.875rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #f1f5f9;
            transition: all 0.2s ease;
            border-radius: 6px;
            margin: 0.25rem 0;
        }

        .account-row:hover {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            transform: translateX(4px);
            box-shadow: 0 2px 4px -1px rgba(0, 0, 0, 0.1);
        }

        .account-name {
            flex: 1;
            font-weight: 500;
            color: #374151;
            font-size: 0.95rem;
        }

        .account-code {
            color: #6b7280;
            font-weight: 600;
            margin-right: 0.75rem;
            font-family: 'Monaco', 'Menlo', monospace;
        }

        .account-balance {
            font-family: 'SF Mono', 'Monaco', 'Inconsolata', 'Roboto Mono', monospace;
            font-weight: 600;
            font-size: 0.95rem;
            color: #1f2937;
            cursor: pointer;
            transition: all 0.2s ease;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
        }

        .account-balance:hover {
            background: #dbeafe;
            color: #1d4ed8;
            transform: scale(1.02);
        }

        .account-balance.negative {
            color: #dc2626;
        }

        /* Total Rows */
        .total-row {
            padding: 1.25rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 800;
            font-size: 1.1rem;
            border-top: 3px solid #374151;
            border-bottom: 3px solid #374151;
            margin: 1rem 0;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-radius: 8px;
            box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .subtotal-row {
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 700;
            font-size: 1rem;
            border-top: 2px solid #6b7280;
            margin: 1rem 0;
            background: #f8fafc;
            border-radius: 6px;
        }

        /* Balance Check */
        .balance-check {
            padding: 1.5rem;
            margin: 2rem 0;
            border-radius: 12px;
            font-weight: 600;
            text-align: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .balance-check.balanced {
            background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
            color: #166534;
            border: 2px solid #16a34a;
        }

        .balance-check.unbalanced {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            border: 2px solid #dc2626;
        }

        /* Filter Section */
        .filter-section {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-label {
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }

        .filter-input {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.75rem;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .filter-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            outline: none;
        }

        .filter-select {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.75rem center;
            background-repeat: no-repeat;
            background-size: 1rem;
            padding-right: 2.5rem;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            color: #475569;
            border: 1px solid #cbd5e1;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%);
        }

        .btn-export {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .filter-grid {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                flex-direction: column;
                align-items: stretch;
            }

            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .account-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }

            .account-balance {
                align-self: flex-end;
            }
        }

        /* Loading States */
        .loading-shimmer {
            background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
    </style>

    <div class="print-header">
        <h1 style="margin: 0; font-size: 1.5rem;">NERACA (BALANCE SHEET)</h1>
        <p style="margin: 0.5rem 0;">Per Tanggal: {{ \Carbon\Carbon::parse($this->as_of_date)->format('d F Y') }}</p>
        @if($this->cabang_id)
            <p style="margin: 0;">Cabang: {{ $this->getCabangOptions()[$this->cabang_id] ?? 'N/A' }}</p>
        @else
            <p style="margin: 0;">Semua Cabang</p>
        @endif
    </div>

    <!-- Filter Section -->
    <div class="filter-section no-print">
        <div class="filter-grid">
            <div class="filter-group">
                <label class="filter-label">📅 Tanggal Neraca</label>
                <input type="date"
                       wire:model="as_of_date"
                       class="filter-input">
            </div>

            <div class="filter-group">
                <label class="filter-label">🏢 Cabang</label>
                <select wire:model="cabang_id"
                        class="filter-input filter-select">
                    <option value="">🌐 Semua Cabang</option>
                    @foreach($this->getCabangOptions() as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label">⚙️ Opsi</label>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <input type="checkbox"
                           wire:model.live="show_comparison"
                           class="filter-input"
                           style="width: auto; margin: 0;">
                    <span style="font-size: 0.875rem; color: #374151;">Bandingkan periode</span>
                </div>

                @if($show_comparison)
                    <input type="date"
                           wire:model="comparison_date"
                           class="filter-input"
                           style="margin-top: 0.5rem;">
                @endif
            </div>
        </div>

        <div class="action-buttons">
            <button type="button"
                    wire:click="generateReport"
                    class="btn-primary">
                🔄 Perbarui Laporan
            </button>

            <button type="button"
                    wire:click="exportPdf"
                    class="btn-secondary btn-export">
                📄 Export PDF
            </button>

            <button type="button"
                    wire:click="exportExcel"
                    class="btn-secondary btn-export">
                📊 Export Excel
            </button>

            <button type="button"
                    onclick="window.print()"
                    class="btn-secondary btn-export">
                🖨️ Print
            </button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="summary-grid no-print" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="summary-card">
            <div class="summary-icon assets-icon">
                💰
            </div>
            <div class="summary-label">Total Aset</div>
            <div class="summary-value text-green-600">
                Rp {{ number_format($data['total_assets'], 0, ',', '.') }}
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon liabilities-icon">
                📊
            </div>
            <div class="summary-label">Total Kewajiban</div>
            <div class="summary-value text-yellow-600">
                Rp {{ number_format($data['total_liabilities'], 0, ',', '.') }}
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon equity-icon">
                🏛️
            </div>
            <div class="summary-label">Total Ekuitas</div>
            <div class="summary-value text-blue-600">
                Rp {{ number_format($data['total_equity'], 0, ',', '.') }}
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon ratio-icon">
                📈
            </div>
            <div class="summary-label">Rasio Lancar</div>
            <div class="summary-value text-purple-600">
                {{ number_format($data['current_assets']['total'] / max($data['current_liabilities']['total'], 1), 2) }}
            </div>
        </div>
    </div>

    <!-- Balance Sheet Table -->
    <div class="modern-card balance-sheet-table" style="padding: 2rem;">
        
        <!-- ASSETS Section -->
        <div class="section-header assets">
            🏦 ASET (ASSETS)
        </div>
        
        <!-- Current Assets -->
        <div class="subsection-header">
            💵 Aset Lancar (Current Assets)
        </div>
        @foreach($data['current_assets']['accounts'] as $account)
            <div class="account-row">
                <div class="account-name">
                    <span class="account-code">{{ $account->kode }}</span>
                    {{ $account->nama }}
                </div>
                <div class="account-balance"
                     wire:click="showAccountDetails({{ $account->id }})"
                     title="Klik untuk detail transaksi">
                    Rp {{ number_format($account->balance, 0, ',', '.') }}
                </div>
            </div>
        @endforeach
        <div class="subtotal-row">
            <div>💰 Total Aset Lancar</div>
            <div>Rp {{ number_format($data['current_assets']['total'], 0, ',', '.') }}</div>
        </div>
        
        <!-- Fixed Assets -->
        <div class="subsection-header">
            🏢 Aset Tetap (Fixed Assets)
        </div>
        @foreach($data['fixed_assets']['accounts'] as $account)
            <div class="account-row">
                <div class="account-name">
                    <span class="account-code">{{ $account->kode }}</span>
                    {{ $account->nama }}
                </div>
                <div class="account-balance"
                     wire:click="showAccountDetails({{ $account->id }})"
                     title="Klik untuk detail transaksi">
                    Rp {{ number_format($account->balance, 0, ',', '.') }}
                </div>
            </div>
        @endforeach
        <div class="subtotal-row">
            <div>🏗️ Total Aset Tetap</div>
            <div>Rp {{ number_format($data['fixed_assets']['total'], 0, ',', '.') }}</div>
        </div>
        
        <!-- Contra Assets (Accumulated Depreciation) -->
        @if($data['contra_assets']['accounts']->count() > 0)
            <div class="subsection-header">
                📉 Akumulasi Penyusutan (Accumulated Depreciation)
            </div>
            @foreach($data['contra_assets']['accounts'] as $account)
                <div class="account-row">
                    <div class="account-name">
                        <span class="account-code">{{ $account->kode }}</span>
                        {{ $account->nama }}
                    </div>
                    <div class="account-balance negative"
                         wire:click="showAccountDetails({{ $account->id }})"
                         title="Klik untuk detail transaksi">
                        (Rp {{ number_format($account->balance, 0, ',', '.') }})
                    </div>
                </div>
            @endforeach
            <div class="subtotal-row">
                <div>📊 Total Akumulasi Penyusutan</div>
                <div class="negative">(Rp {{ number_format($data['contra_assets']['total'], 0, ',', '.') }})</div>
            </div>
        @endif
        
        <!-- Total Assets -->
        <div class="total-row">
            <div>🏦 TOTAL ASET</div>
            <div>Rp {{ number_format($data['total_assets'], 0, ',', '.') }}</div>
        </div>
        
        <!-- LIABILITIES Section -->
        <div class="section-header liabilities">
            📋 KEWAJIBAN (LIABILITIES)
        </div>
        
        <!-- Current Liabilities -->
        <div class="subsection-header">
            💳 Kewajiban Lancar (Current Liabilities)
        </div>
        @foreach($data['current_liabilities']['accounts'] as $account)
            <div class="account-row">
                <div class="account-name">
                    <span class="account-code">{{ $account->kode }}</span>
                    {{ $account->nama }}
                </div>
                <div class="account-balance"
                     wire:click="showAccountDetails({{ $account->id }})"
                     title="Klik untuk detail transaksi">
                    Rp {{ number_format($account->balance, 0, ',', '.') }}
                </div>
            </div>
        @endforeach
        <div class="subtotal-row">
            <div>💰 Total Kewajiban Lancar</div>
            <div>Rp {{ number_format($data['current_liabilities']['total'], 0, ',', '.') }}</div>
        </div>
        
        <!-- Long-term Liabilities -->
        <div class="subsection-header">
            📈 Kewajiban Jangka Panjang (Long-term Liabilities)
        </div>
        @foreach($data['long_term_liabilities']['accounts'] as $account)
            <div class="account-row">
                <div class="account-name">
                    <span class="account-code">{{ $account->kode }}</span>
                    {{ $account->nama }}
                </div>
                <div class="account-balance"
                     wire:click="showAccountDetails({{ $account->id }})"
                     title="Klik untuk detail transaksi">
                    Rp {{ number_format($account->balance, 0, ',', '.') }}
                </div>
            </div>
        @endforeach
        <div class="subtotal-row">
            <div>🏦 Total Kewajiban Jangka Panjang</div>
            <div>Rp {{ number_format($data['long_term_liabilities']['total'], 0, ',', '.') }}</div>
        </div>
        
        <!-- Total Liabilities -->
        <div class="total-row">
            <div>📊 TOTAL KEWAJIBAN</div>
            <div>Rp {{ number_format($data['total_liabilities'], 0, ',', '.') }}</div>
        </div>
        
        <!-- EQUITY Section -->
        <div class="section-header equity">
            🏛️ EKUITAS (EQUITY)
        </div>
        
        @foreach($data['equity']['accounts'] as $account)
            <div class="account-row">
                <div class="account-name">
                    <span class="account-code">{{ $account->kode }}</span>
                    {{ $account->nama }}
                </div>
                <div class="account-balance"
                     wire:click="showAccountDetails({{ $account->id }})"
                     title="Klik untuk detail transaksi">
                    Rp {{ number_format($account->balance, 0, ',', '.') }}
                </div>
            </div>
        @endforeach
        
        <!-- Retained Earnings -->
        <div class="account-row">
            <div class="account-name">
                <span class="account-code">RE</span>
                Laba Ditahan (Retained Earnings)
            </div>
            <div class="account-balance">
                Rp {{ number_format($data['retained_earnings'], 0, ',', '.') }}
            </div>
        </div>
        
        <!-- Total Equity -->
        <div class="total-row">
            <div>🏛️ TOTAL EKUITAS</div>
            <div>Rp {{ number_format($data['total_equity'], 0, ',', '.') }}</div>
        </div>
        
        <!-- Total Liabilities + Equity -->
        <div class="total-row" style="margin-top: 2rem; border-top: 4px double #374151; background: linear-gradient(135deg, #1e293b 0%, #334155 100%); color: white;">
            <div>⚖️ TOTAL KEWAJIBAN & EKUITAS</div>
            <div>Rp {{ number_format($data['total_liabilities_and_equity'], 0, ',', '.') }}</div>
        </div>
        
        <!-- Balance Check -->
        <div class="balance-check {{ $data['is_balanced'] ? 'balanced' : 'unbalanced' }}">
            @if($data['is_balanced'])
                ✅ <strong>Neraca Seimbang</strong> - Aset = Kewajiban + Ekuitas
            @else
                ⚠️ <strong>Neraca Tidak Seimbang!</strong> Selisih: Rp {{ number_format(abs($data['difference']), 0, ',', '.') }}
            @endif
        </div>
    </div>

    <!-- Comparison Section -->
    @if($show_comparison && $comparison)
        <div class="mt-8 bg-white p-6 rounded-lg shadow no-print">
            <h3 class="text-lg font-bold mb-4">Perbandingan Tanggal</h3>
            <p class="text-sm text-gray-600 mb-4">
                {{ \Carbon\Carbon::parse($this->as_of_date)->format('d M Y') }} vs 
                {{ \Carbon\Carbon::parse($this->comparison_date)->format('d M Y') }}
            </p>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="px-4 py-2 text-left">Keterangan</th>
                            <th class="px-4 py-2 text-right">{{ \Carbon\Carbon::parse($this->as_of_date)->format('d M Y') }}</th>
                            <th class="px-4 py-2 text-right">{{ \Carbon\Carbon::parse($this->comparison_date)->format('d M Y') }}</th>
                            <th class="px-4 py-2 text-right">Perubahan</th>
                            <th class="px-4 py-2 text-right">%</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b bg-blue-50">
                            <td class="px-4 py-2 font-semibold">Aset Lancar</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['current_assets']['current'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['current_assets']['previous'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right {{ $comparison['current_assets']['change'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                Rp {{ number_format($comparison['current_assets']['change'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-2 text-right {{ $comparison['current_assets']['percentage'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($comparison['current_assets']['percentage'], 2) }}%
                            </td>
                        </tr>
                        <tr class="border-b bg-blue-50">
                            <td class="px-4 py-2 font-semibold">Aset Tetap</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['fixed_assets']['current'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['fixed_assets']['previous'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right {{ $comparison['fixed_assets']['change'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                Rp {{ number_format($comparison['fixed_assets']['change'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-2 text-right {{ $comparison['fixed_assets']['percentage'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($comparison['fixed_assets']['percentage'], 2) }}%
                            </td>
                        </tr>
                        <tr class="border-b font-bold bg-blue-100">
                            <td class="px-4 py-2">Total Aset</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['total_assets']['current'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['total_assets']['previous'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right {{ $comparison['total_assets']['change'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                Rp {{ number_format($comparison['total_assets']['change'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-2 text-right {{ $comparison['total_assets']['percentage'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($comparison['total_assets']['percentage'], 2) }}%
                            </td>
                        </tr>
                        
                        <tr class="border-b bg-yellow-50">
                            <td class="px-4 py-2 font-semibold">Kewajiban Lancar</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['current_liabilities']['current'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['current_liabilities']['previous'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right {{ $comparison['current_liabilities']['change'] >= 0 ? 'text-red-600' : 'text-green-600' }}">
                                Rp {{ number_format($comparison['current_liabilities']['change'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-2 text-right {{ $comparison['current_liabilities']['percentage'] >= 0 ? 'text-red-600' : 'text-green-600' }}">
                                {{ number_format($comparison['current_liabilities']['percentage'], 2) }}%
                            </td>
                        </tr>
                        <tr class="border-b bg-yellow-50">
                            <td class="px-4 py-2 font-semibold">Kewajiban Jangka Panjang</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['long_term_liabilities']['current'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['long_term_liabilities']['previous'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right {{ $comparison['long_term_liabilities']['change'] >= 0 ? 'text-red-600' : 'text-green-600' }}">
                                Rp {{ number_format($comparison['long_term_liabilities']['change'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-2 text-right {{ $comparison['long_term_liabilities']['percentage'] >= 0 ? 'text-red-600' : 'text-green-600' }}">
                                {{ number_format($comparison['long_term_liabilities']['percentage'], 2) }}%
                            </td>
                        </tr>
                        <tr class="border-b font-bold bg-yellow-100">
                            <td class="px-4 py-2">Total Kewajiban</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['total_liabilities']['current'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['total_liabilities']['previous'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right {{ $comparison['total_liabilities']['change'] >= 0 ? 'text-red-600' : 'text-green-600' }}">
                                Rp {{ number_format($comparison['total_liabilities']['change'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-2 text-right {{ $comparison['total_liabilities']['percentage'] >= 0 ? 'text-red-600' : 'text-green-600' }}">
                                {{ number_format($comparison['total_liabilities']['percentage'], 2) }}%
                            </td>
                        </tr>
                        
                        <tr class="border-b font-bold bg-green-100">
                            <td class="px-4 py-2">Total Ekuitas</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['total_equity']['current'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($comparison['total_equity']['previous'], 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right {{ $comparison['total_equity']['change'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                Rp {{ number_format($comparison['total_equity']['change'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-2 text-right {{ $comparison['total_equity']['percentage'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($comparison['total_equity']['percentage'], 2) }}%
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Drill-down Modal -->
    @if($show_drill_down && $drillDownData)
        <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 no-print"
             wire:click="closeDrillDown">
            <div class="bg-white rounded-lg shadow-xl max-w-6xl w-full max-h-[90vh] overflow-y-auto m-4"
                 wire:click.stop>
                
                <div class="p-6 border-b border-gray-200 sticky top-0 bg-white">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-xl font-bold">{{ $drillDownData['account']->kode }} - {{ $drillDownData['account']->nama }}</h3>
                            <p class="text-sm text-gray-600 mt-1">
                                Per {{ \Carbon\Carbon::parse($this->as_of_date)->format('d F Y') }}
                            </p>
                        </div>
                        <button wire:click="closeDrillDown"
                                class="text-gray-400 hover:text-gray-600 text-2xl font-bold">
                            ×
                        </button>
                    </div>
                </div>
                
                <div class="p-6">
                    <!-- Summary -->
                    <div class="grid grid-cols-3 gap-4 mb-6">
                        <div class="bg-blue-50 p-4 rounded">
                            <div class="text-sm text-gray-600">Total Debit</div>
                            <div class="text-lg font-bold text-blue-600">
                                Rp {{ number_format($drillDownData['total_debit'], 0, ',', '.') }}
                            </div>
                        </div>
                        <div class="bg-red-50 p-4 rounded">
                            <div class="text-sm text-gray-600">Total Kredit</div>
                            <div class="text-lg font-bold text-red-600">
                                Rp {{ number_format($drillDownData['total_credit'], 0, ',', '.') }}
                            </div>
                        </div>
                        <div class="bg-green-50 p-4 rounded">
                            <div class="text-sm text-gray-600">Saldo</div>
                            <div class="text-lg font-bold text-green-600">
                                Rp {{ number_format($drillDownData['balance'], 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                    
                    <!-- Transaction Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-3 py-2 text-left">Tanggal</th>
                                    <th class="px-3 py-2 text-left">Referensi</th>
                                    <th class="px-3 py-2 text-left">Deskripsi</th>
                                    <th class="px-3 py-2 text-left">Cabang</th>
                                    <th class="px-3 py-2 text-right">Debit</th>
                                    <th class="px-3 py-2 text-right">Kredit</th>
                                    <th class="px-3 py-2 text-right">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $runningBalance = 0; @endphp
                                @foreach($drillDownData['entries'] as $entry)
                                    @php
                                        $runningBalance += ($entry->debit - $entry->credit);
                                    @endphp
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-3 py-2">{{ \Carbon\Carbon::parse($entry->transaction_date)->format('d/m/Y') }}</td>
                                        <td class="px-3 py-2">{{ $entry->reference }}</td>
                                        <td class="px-3 py-2">{{ $entry->description }}</td>
                                        <td class="px-3 py-2">{{ $entry->cabang->kode ?? 'N/A' }}</td>
                                        <td class="px-3 py-2 text-right">
                                            @if($entry->debit > 0)
                                                Rp {{ number_format($entry->debit, 0, ',', '.') }}
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            @if($entry->credit > 0)
                                                Rp {{ number_format($entry->credit, 0, ',', '.') }}
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-right font-medium">
                                            Rp {{ number_format($runningBalance, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-4 text-sm text-gray-600">
                        Total {{ $drillDownData['entries']->count() }} transaksi
                    </div>
                </div>
            </div>
        </div>
    @endif

    <script>
        window.addEventListener('print-report', () => {
            window.print();
        });
    </script>
</x-filament-panels::page>
