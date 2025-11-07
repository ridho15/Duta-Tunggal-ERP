<?php

namespace App\Filament\Resources\Reports\BalanceSheetResource\Pages;

use App\Filament\Resources\Reports\BalanceSheetResource;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use Filament\Resources\Pages\Page;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;
use Illuminate\Support\Carbon;
use App\Models\Cabang;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewBalanceSheet extends Page
{
    protected static string $resource = BalanceSheetResource::class;
    protected static string $view = 'filament.pages.reports.balance-sheet';

    public ?string $asOfDate = null; // position date
    public ?array $branches = [];
    // Department & Project filters disabled for now
    // public ?array $departments = [];
    // public ?array $projects = [];
    public ?bool $compare = false;
    public ?string $compareAsOfDate = null;

    protected function getFormSchema(): array
    {
        return [
            Forms\Components\Section::make('Filter')
                ->columns(4)
                ->schema([
                    DatePicker::make('asOfDate')->label('Per Tanggal')->default(now())->reactive(),
                    Select::make('branches')->label('Cabang')
                        ->options(fn() => Cabang::query()->pluck('nama','id'))
                        ->multiple()->searchable(),
                    // Department & Project filters removed until master data is ready
                    Toggle::make('compare')->label('Bandingkan Periode')->reactive(),
                    DatePicker::make('compareAsOfDate')->label('Per Tanggal (Banding)')->visible(fn(Get $get) => $get('compare') === true),
                ]),
        ];
    }

    public function getReportData(): array
    {
        $asOf = $this->asOfDate ? Carbon::parse($this->asOfDate)->endOfDay() : now()->endOfDay();

        // Check for unbalanced journal entries
        $unbalancedEntries = $this->getUnbalancedJournalEntries($asOf);

        // Group COA types for Balance Sheet
        $assets = ChartOfAccount::whereIn('type', ['Asset', 'Contra Asset'])->get();
        $liabilities = ChartOfAccount::where('type', 'Liability')->get();
        $equities = ChartOfAccount::where('type', 'Equity')->get();

        // Sum per account to respect each account's type and opening balance
        $assetTotal = $assets->sum(fn ($coa) => $this->calculateBalanceForCoa($coa, $asOf));
        $liabTotal = $liabilities->sum(fn ($coa) => $this->calculateBalanceForCoa($coa, $asOf));
        $equityAccountsTotal = $equities->sum(fn ($coa) => $this->calculateBalanceForCoa($coa, $asOf));
        $retained = $this->getRetainedEarnings($asOf);
        $current = $this->getCurrentEarnings($asOf);
        $equityTotal = $equityAccountsTotal + $retained + $current;

        return [
            'assets' => $this->detailByParent($assets, $asOf, positiveFor: 'Asset'),
            'liabilities' => $this->detailByParent($liabilities, $asOf, positiveFor: 'Liability'),
            'equity' => $this->detailByParentWithRetainedEarnings($equities, $asOf, $retained),
            'retained_earnings' => $retained,
            'current_earnings' => $current,
            'asset_total' => $assetTotal,
            'liab_total' => $liabTotal,
            'equity_total' => $equityTotal,
            'balanced' => abs(($assetTotal) - ($liabTotal + $equityTotal)) < 0.01,
            'unbalanced_entries' => $unbalancedEntries,
            'has_unbalanced_entries' => !empty($unbalancedEntries),
        ];
    }

    protected function sumBalance($accounts, Carbon $asOf): float
    {
        // Sum per account with its own opening balance & normal balance
        return $accounts->sum(fn ($coa) => $this->calculateBalanceForCoa($coa, $asOf));
    }

    protected function calculateBalanceForCoa(ChartOfAccount $coa, Carbon $asOf): float
    {
        $query = JournalEntry::where('coa_id', $coa->id)->where('date', '<=', $asOf);
        if (!empty($this->branches)) {
            $query->whereIn('cabang_id', $this->branches);
        }
        $debit = (float) (clone $query)->sum('debit');
        $credit = (float) (clone $query)->sum('credit');

        // Calculate period activity
        $netActivity = $debit - $credit;

        // Apply normal balance sign to period activity
        $sign = match ($coa->type) {
            'Asset', 'Expense' => 1,  // Debit normal: + (debits - credits)
            'Contra Asset', 'Liability', 'Equity', 'Revenue' => -1, // Credit normal: - (debits - credits)
            default => 1,
        };

        // Balance = Opening Balance + (Period Activity * Sign)
        return $coa->opening_balance + ($netActivity * $sign);
    }

    protected function detailByParent($accounts, Carbon $asOf, string $positiveFor): array
    {
        $grouped = $accounts->groupBy('parent_id');
        $details = [];
        foreach ($grouped as $parentId => $list) {
            // Parent name
            $parentName = $parentId ? optional(ChartOfAccount::find($parentId))->name : 'Tanpa Induk';
            $items = [];
            $subtotal = 0;
            foreach ($list as $coa) {
                $balance = $this->sumBalance(collect([$coa]), $asOf);
                $sign = ($positiveFor === 'Asset' || $positiveFor === 'Expense') ? 1 : 1; // keep positive presentation
                $items[] = [
                    'coa' => $coa,
                    'balance' => $balance * $sign,
                ];
                $subtotal += $balance * $sign;
            }
            $details[] = [
                'parent' => $parentName,
                'items' => $items,
                'subtotal' => $subtotal,
            ];
        }
        return $details;
    }

    protected function detailByParentWithRetainedEarnings($accounts, Carbon $asOf, float $retainedEarnings): array
    {
        $grouped = $accounts->groupBy('parent_id');
        $details = [];
        foreach ($grouped as $parentId => $list) {
            // Parent name
            $parentName = $parentId ? optional(ChartOfAccount::find($parentId))->name : 'Tanpa Induk';
            $items = [];
            $subtotal = 0;
            foreach ($list as $coa) {
                $balance = $this->sumBalance(collect([$coa]), $asOf);
                
                // Note: Retained earnings is calculated separately and added to equity total,
                // so don't add it here to avoid double-counting
                // if (str_contains(strtolower($coa->name), 'ditahan') || str_contains(strtolower($coa->name), 'retained')) {
                //     $balance += $retainedEarnings;
                // }
                
                $sign = 1; // keep positive presentation for equity
                $items[] = [
                    'coa' => $coa,
                    'balance' => $balance * $sign,
                ];
                $subtotal += $balance * $sign;
            }
            $details[] = [
                'parent' => $parentName,
                'items' => $items,
                'subtotal' => $subtotal,
            ];
        }
        return $details;
    }

    protected function getRetainedEarnings(Carbon $asOf): float
    {
        // Sum of past net profits up to previous period; simplified: sum Revenue - Expense before current fiscal year end
        $revenue = ChartOfAccount::where('type', 'Revenue')->pluck('id');
        $expense = ChartOfAccount::where('type', 'Expense')->pluck('id');
        $revQ = JournalEntry::whereIn('coa_id', $revenue)->where('date', '<=', $asOf);
        $expQ = JournalEntry::whereIn('coa_id', $expense)->where('date', '<=', $asOf);
        if (!empty($this->branches)) {
            $revQ->whereIn('cabang_id', $this->branches);
            $expQ->whereIn('cabang_id', $this->branches);
        }
        $rev = (float) (clone $revQ)->sum('credit') - (float) (clone $revQ)->sum('debit');
        $exp = (float) (clone $expQ)->sum('debit') - (float) (clone $expQ)->sum('credit');
        $retainedEarnings = $rev - $exp;
        
        // Only adjust for opening balance imbalance if there are transactions
        // If no transactions exist, retained earnings should be 0
        $hasTransactions = JournalEntry::count() > 0;
        if ($hasTransactions) {
            // Adjust for opening balance imbalance
            // If opening assets > opening liabilities + equity, reduce retained earnings
            $openingAssets = ChartOfAccount::whereIn('type', ['Asset', 'Contra Asset'])->sum('opening_balance');
            $openingLiabilities = ChartOfAccount::where('type', 'Liability')->sum('opening_balance');
            $openingEquity = ChartOfAccount::where('type', 'Equity')->sum('opening_balance');
            $openingImbalance = $openingAssets - $openingLiabilities - $openingEquity;
            
            return $retainedEarnings - $openingImbalance;
        }
        
        return $retainedEarnings;
    }

    protected function getCurrentEarnings(Carbon $asOf): float
    {
        // If we separate retained vs current year, we'd filter by year. For now, treat all-to-date as retained earnings, current earnings = 0
        // Placeholder for future enhancement: filter from fiscal year start to $asOf
        return 0.0;
    }

    protected function getClosingAdjustment(Carbon $asOf): float
    {
        // Calculate the net effect of closing revenue and expense accounts
        // Revenue accounts (normally credit balances) get closed by debiting them and crediting retained earnings
        // Expense accounts (normally debit balances) get closed by crediting them and debiting retained earnings
        // Net effect: (Revenue balances) - (Expense balances) gets added to retained earnings
        
        $revenueAccounts = ChartOfAccount::where('type', 'Revenue')->get();
        $expenseAccounts = ChartOfAccount::where('type', 'Expense')->get();
        
        $revenueBalances = $revenueAccounts->sum(fn ($coa) => $this->calculateBalanceForCoa($coa, $asOf));
        $expenseBalances = $expenseAccounts->sum(fn ($coa) => $this->calculateBalanceForCoa($coa, $asOf));
        
        // Revenue balances are normally positive (credits), expense balances are normally positive (debits)
        // Closing adjustment = Revenue balances - Expense balances
        return $revenueBalances - $expenseBalances;
    }

    public function exportCsv()
    {
        $asOf = $this->asOfDate ? Carbon::parse($this->asOfDate)->endOfDay() : now()->endOfDay();
        $data = $this->getReportData();
        return Excel::download(new \App\Exports\BalanceSheetExport($data, $asOf), 'balance-sheet-'.now()->format('Ymd').'.csv', \Maatwebsite\Excel\Excel::CSV);
    }

    public function exportXlsx()
    {
        $asOf = $this->asOfDate ? Carbon::parse($this->asOfDate)->endOfDay() : now()->endOfDay();
        $data = $this->getReportData();
        return Excel::download(new \App\Exports\BalanceSheetExport($data, $asOf), 'balance-sheet-'.now()->format('Ymd').'.xlsx', \Maatwebsite\Excel\Excel::XLSX);
    }

    public function printPdf()
    {
        $asOf = $this->asOfDate ? Carbon::parse($this->asOfDate)->endOfDay() : now()->endOfDay();
        $data = $this->getReportData();
        $html = view('export.balance-sheet', [
            'data' => $data,
            'asOf' => $asOf,
        ])->render();
        // If barryvdh/laravel-dompdf is installed in the project
        if (class_exists('Barryvdh\\DomPDF\\Facade\\Pdf')) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html);
            return response()->streamDownload(function () use ($pdf) {
                echo $pdf->stream();
            }, 'balance-sheet-'.now()->format('Ymd').'.pdf');
        }
        // Fallback: open printable HTML in new tab
        return redirect()->away('data:text/html,'.rawurlencode($html));
    }

    public function getCompareData(): ?array
    {
        if (!$this->compare || !$this->compareAsOfDate) {
            return null;
        }
        $asOf = Carbon::parse($this->compareAsOfDate)->endOfDay();
        // reuse same logic
        $assets = ChartOfAccount::whereIn('type', ['Asset', 'Contra Asset'])->get();
        $liabilities = ChartOfAccount::where('type', 'Liability')->get();
        $equities = ChartOfAccount::where('type', 'Equity')->get();

        $assetTotal = $assets->sum(fn($coa) => $this->calculateBalanceForCoa($coa, $asOf));
        $liabTotal = $liabilities->sum(fn($coa) => $this->calculateBalanceForCoa($coa, $asOf));
        $equityTotal = $equities->sum(fn($coa) => $this->calculateBalanceForCoa($coa, $asOf))
            + $this->getRetainedEarnings($asOf) + $this->getCurrentEarnings($asOf);

        return [
            'asset_total' => $assetTotal,
            'liab_total' => $liabTotal,
            'equity_total' => $equityTotal,
            'balanced' => abs(($assetTotal) - ($liabTotal + $equityTotal)) < 0.01,
        ];
    }

    protected function getUnbalancedJournalEntries(Carbon $asOf): array
    {
        // Get all unique transaction_ids that have journal entries up to the asOf date
        $transactionIds = JournalEntry::where('date', '<=', $asOf)
            ->whereNotNull('transaction_id')
            ->distinct()
            ->pluck('transaction_id')
            ->toArray();

        $unbalancedEntries = [];

        foreach ($transactionIds as $transactionId) {
            $entries = JournalEntry::where('transaction_id', $transactionId)
                ->where('date', '<=', $asOf)
                ->get();

            $totalDebit = $entries->sum('debit');
            $totalCredit = $entries->sum('credit');

            // Check if transaction is not balanced (debit != credit)
            if (abs($totalDebit - $totalCredit) > 0.01) {
                $unbalancedEntries[] = [
                    'transaction_id' => $transactionId,
                    'entries' => $entries,
                    'total_debit' => $totalDebit,
                    'total_credit' => $totalCredit,
                    'difference' => $totalDebit - $totalCredit,
                ];
            }
        }

        return $unbalancedEntries;
    }

    public function fixUnbalancedEntry($transactionId, $action = 'delete')
    {
        $entries = JournalEntry::where('transaction_id', $transactionId)->get();

        if ($entries->isEmpty()) {
            $this->notify('error', 'Transaction not found');
            return;
        }

        $totalDebit = $entries->sum('debit');
        $totalCredit = $entries->sum('credit');
        $difference = $totalDebit - $totalCredit;

        if (abs($difference) < 0.01) {
            $this->notify('info', 'Transaction is already balanced');
            return;
        }

        if ($action === 'delete') {
            // Delete all entries in the unbalanced transaction
            JournalEntry::where('transaction_id', $transactionId)->delete();
            $this->notify('success', 'Unbalanced transaction deleted successfully');
        } elseif ($action === 'correct') {
            // Create a correcting entry
            $correctingCoa = ChartOfAccount::where('code', '3100')->first(); // Retained Earnings as default

            if ($difference > 0) {
                // Debit > Credit, need credit entry
                JournalEntry::create([
                    'coa_id' => $correctingCoa->id,
                    'date' => now(),
                    'reference' => 'CORRECTION-' . $transactionId,
                    'description' => 'Correcting entry for unbalanced transaction ' . $transactionId,
                    'debit' => 0,
                    'credit' => abs($difference),
                    'journal_type' => 'correction',
                    'transaction_id' => $transactionId,
                ]);
            } else {
                // Credit > Debit, need debit entry
                JournalEntry::create([
                    'coa_id' => $correctingCoa->id,
                    'date' => now(),
                    'reference' => 'CORRECTION-' . $transactionId,
                    'description' => 'Correcting entry for unbalanced transaction ' . $transactionId,
                    'debit' => abs($difference),
                    'credit' => 0,
                    'journal_type' => 'correction',
                    'transaction_id' => $transactionId,
                ]);
            }

            $this->notify('success', 'Correcting entry created successfully');
        }

        // Refresh the page data
        $this->reset();
    }
}
