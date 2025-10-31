<?php

namespace App\Filament\pages;

use Filament\Pages\Page;
use Illuminate\Http\Request;
use App\Models\ChartOfAccount;
use Illuminate\Support\Facades\Log;

class BukuBesarPage extends Page
{
    protected static string $view = 'filament.pages.buku-besar-page';

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Finance';

    protected static ?string $navigationLabel = 'Buku Besar';

    protected static ?int $navigationSort = 22;

    public ?int $coa_id = null;
    public ?string $start_date = null;
    public ?string $end_date = null;

    public function mount(Request $request): void
    {
        // default dates to current month
        $this->start_date = $request->query('start', now()->startOfMonth()->format('Y-m-d'));
        $this->end_date = $request->query('end', now()->endOfMonth()->format('Y-m-d'));

        // optional preselected coa
        $this->coa_id = $request->query('coa_id');
    }

    public function getCoaOptionsProperty(): array
    {
        return ChartOfAccount::query()
            ->whereNull('deleted_at')
            ->orderBy('code')
            ->get()
            ->mapWithKeys(function ($account) {
                $label = sprintf('%s - %s', $account->code, $account->name);

                return [$account->id => $this->safeText($label, 'coa_options')];
            })
            ->toArray();
    }

    public function getSelectedCoaProperty(): ?ChartOfAccount
    {
        return $this->coa_id ? ChartOfAccount::find($this->coa_id) : null;
    }

    /**
     * Helper to quickly select a COA that has journal entries so users can
     * preview the Buku Besar when no account is chosen yet.
     */
    public function showSample(): void
    {
        Log::info('[BukuBesarPage] showSample() called');
        
        $sample = ChartOfAccount::whereHas('journalEntry')->first();
        if ($sample) {
            Log::info('[BukuBesarPage] Sample found: ' . $sample->code . ' - ' . $sample->name);
            $this->coa_id = $sample->id;
        } else {
            Log::warning('[BukuBesarPage] No sample COA with transactions found');
        }
    }

    /**
     * Livewire hook when coa_id is updated from the frontend.
     * We log it to help debugging whether Livewire receives the change.
     */
    public function updatedCoaId($value): void
    {
        Log::info('[BukuBesarPage] updatedCoaId called with value: ' . var_export($value, true));
    }

    public function safeText(?string $value, ?string $context = null): string
    {
        if ($value === null) {
            return '';
        }

        $normalized = $this->normalizeUtf8($value);

        if ($normalized !== $value) {
            Log::warning('[BukuBesarPage] Normalized text due to invalid UTF-8 characters', [
                'context' => $context,
                'sample_base64' => base64_encode($value),
            ]);
        }

        return $normalized;
    }

    protected function normalizeUtf8(string $value): string
    {
        $normalized = mb_convert_encoding($value, 'UTF-8', 'UTF-8');

        if (! mb_detect_encoding($normalized, 'UTF-8', true)) {
            $fallback = @iconv('UTF-8', 'UTF-8//IGNORE', $value);

            if ($fallback !== false && $fallback !== '') {
                $normalized = $fallback;
            }
        }

        if (! mb_detect_encoding($normalized, 'UTF-8', true)) {
            $stripped = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
            if (is_string($stripped) && $stripped !== '') {
                $normalized = $stripped;
            }
        }

        return $normalized;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return true;
    }
}
