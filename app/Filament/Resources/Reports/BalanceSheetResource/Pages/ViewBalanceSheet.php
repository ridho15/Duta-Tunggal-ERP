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
    public ?array $departments = [];
    public ?array $projects = [];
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
                    Select::make('departments')->label('Departemen')
                        ->options([]) // TODO: Add department options when model exists
                        ->multiple()->searchable(),
                    Select::make('projects')->label('Proyek')
                        ->options([]) // TODO: Add project options when model exists
                        ->multiple()->searchable(),
                    Toggle::make('compare')->label('Bandingkan Periode')->reactive(),
                    DatePicker::make('compareAsOfDate')->label('Per Tanggal (Banding)')->visible(fn(Get $get) => $get('compare') === true),
                ]),
        ];
    }

    public function getReportData(): array
    {
        $asOf = $this->asOfDate ? Carbon::parse($this->asOfDate)->endOfDay() : now()->endOfDay();

    // Group COA types for Balance Sheet
    $assets = ChartOfAccount::whereIn('type', ['Asset', 'Contra Asset'])->get();
        $liabilities = ChartOfAccount::where('type', 'Liability')->get();
        $equity = ChartOfAccount::where('type', 'Equity')->get();

    $assetTotal = $this->sumBalance($assets, $asOf);
        $liabTotal = $this->sumBalance($liabilities, $asOf);
    $equityTotal = $this->sumBalance($equity, $asOf) + $this->getRetainedEarnings($asOf) + $this->getCurrentEarnings($asOf);

        return [
            'assets' => $this->detailByParent($assets, $asOf, positiveFor: 'Asset'),
            'liabilities' => $this->detailByParent($liabilities, $asOf, positiveFor: 'Liability'),
            'equity' => $this->detailByParent($equity, $asOf, positiveFor: 'Equity'),
            'retained_earnings' => $this->getRetainedEarnings($asOf),
            'current_earnings' => $this->getCurrentEarnings($asOf),
            'asset_total' => $assetTotal,
            'liab_total' => $liabTotal,
            'equity_total' => $equityTotal,
            'balanced' => abs(($assetTotal) - ($liabTotal + $equityTotal)) < 0.01,
        ];
    }

    protected function sumBalance($accounts, Carbon $asOf): float
    {
        $ids = $accounts->pluck('id');
        $query = JournalEntry::whereIn('coa_id', $ids)->where('date', '<=', $asOf);
        if (!empty($this->branches)) {
            $query->whereIn('cabang_id', $this->branches);
        }
        if (!empty($this->departments)) {
            $query->whereIn('department_id', $this->departments);
        }
        if (!empty($this->projects)) {
            $query->whereIn('project_id', $this->projects);
        }
        $debit = (float) (clone $query)->sum('debit');
        $credit = (float) (clone $query)->sum('credit');

        // Assets & Expenses increase with debit; Liability/Equity/Revenue increase with credit
        $type = optional($accounts->first())->type;
        if (in_array($type, ['Asset'])) {
            return $debit - $credit; // normal debit
        }
        if ($type === 'Contra Asset') {
            return $credit - $debit; // normal credit
        }
        // Liability, Equity
        return $credit - $debit; // normal credit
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
        if (!empty($this->departments)) {
            $revQ->whereIn('department_id', $this->departments);
            $expQ->whereIn('department_id', $this->departments);
        }
        if (!empty($this->projects)) {
            $revQ->whereIn('project_id', $this->projects);
            $expQ->whereIn('project_id', $this->projects);
        }
        $rev = (float) (clone $revQ)->sum('credit') - (float) (clone $revQ)->sum('debit');
        $exp = (float) (clone $expQ)->sum('debit') - (float) (clone $expQ)->sum('credit');
        return $rev - $exp;
    }

    protected function getCurrentEarnings(Carbon $asOf): float
    {
        // If we separate retained vs current year, we'd filter by year. For now, treat all-to-date as retained earnings, current earnings = 0
        // Placeholder for future enhancement: filter from fiscal year start to $asOf
        return 0.0;
    }

    public function exportCsv()
    {
        $asOf = $this->asOfDate ? Carbon::parse($this->asOfDate)->endOfDay() : now()->endOfDay();
        $data = $this->getReportData();
        $view = view('export.balance-sheet', [
            'data' => $data,
            'asOf' => $asOf,
        ]);
        return Excel::download(new \App\Exports\GenericViewExport($view), 'balance-sheet-'.now()->format('Ymd').'.csv', \Maatwebsite\Excel\Excel::CSV);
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
        $equity = ChartOfAccount::where('type', 'Equity')->get();

        $assetTotal = $assets->sum(fn($coa) => $this->sumBalance(collect([$coa]), $asOf));
        $liabTotal = $liabilities->sum(fn($coa) => $this->sumBalance(collect([$coa]), $asOf));
        $equityTotal = $equity->sum(fn($coa) => $this->sumBalance(collect([$coa]), $asOf))
            + $this->getRetainedEarnings($asOf) + $this->getCurrentEarnings($asOf);

        return [
            'asset_total' => $assetTotal,
            'liab_total' => $liabTotal,
            'equity_total' => $equityTotal,
            'balanced' => abs(($assetTotal) - ($liabTotal + $equityTotal)) < 0.01,
        ];
    }
}
