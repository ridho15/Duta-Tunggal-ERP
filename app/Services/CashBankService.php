<?php

namespace App\Services;

use App\Events\TransferPosted;
use App\Models\CashBankTransaction;
use App\Models\CashBankTransfer;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;

class CashBankService
{
    public function generateNumber(string $prefix = 'CB'): string
    {
        $date = now()->format('Ymd');
        $last = CashBankTransaction::whereDate('created_at', now()->toDateString())
            ->orderByDesc('id')->first();
        $seq = $last ? ((int) substr($last->number, -4)) + 1 : 1;
        return sprintf('%s-%s-%04d', $prefix, $date, $seq);
    }

    public function generateTransferNumber(): string
    {
        $date = now()->format('Ymd');
        $last = CashBankTransfer::whereDate('created_at', now()->toDateString())
            ->orderByDesc('id')->first();
        $seq = $last ? ((int) substr($last->number, -4)) + 1 : 1;
        return sprintf('TRF-%s-%04d', $date, $seq);
    }

    public function postTransaction(CashBankTransaction $trx): void
    {
        DB::transaction(function () use ($trx) {
            $isIn = in_array($trx->type, ['cash_in', 'bank_in']);

            // Clear previous entries for idempotent posting
            JournalEntry::where('source_type', CashBankTransaction::class)
                ->where('source_id', $trx->id)
                ->where('journal_type', 'cashbank')
                ->delete();

            // Journal: Penerimaan -> Dr Kas/Bank, Cr Lawan; Pengeluaran -> Dr Lawan, Cr Kas/Bank
            if ($isIn) {
                $this->createEntry($trx->account_coa_id, $trx, debit: $trx->amount, credit: 0, type: 'cashbank');
                $this->createEntry($trx->offset_coa_id, $trx, debit: 0, credit: $trx->amount, type: 'cashbank');
            } else {
                $this->createEntry($trx->offset_coa_id, $trx, debit: $trx->amount, credit: 0, type: 'cashbank');
                $this->createEntry($trx->account_coa_id, $trx, debit: 0, credit: $trx->amount, type: 'cashbank');
            }
        });
    }

    public function postTransfer(CashBankTransfer $trf): void
    {
        DB::transaction(function () use ($trf) {
            // Clear previous entries for idempotent posting
            JournalEntry::where('source_type', CashBankTransfer::class)
                ->where('source_id', $trf->id)
                ->where('journal_type', 'transfer')
                ->delete();
            $total = (float) ($trf->amount ?? 0) + (float) ($trf->other_costs ?? 0);
            // Direct transfer: Cr From, Dr To
            $this->createEntry($trf->from_coa_id, $trf, debit: 0, credit: $total, type: 'transfer');
            $this->createEntry($trf->to_coa_id, $trf, debit: $total, credit: 0, type: 'transfer');
            $trf->status = 'posted';
            $trf->save();
        });

        // Dispatch event for auto reconciliation
        TransferPosted::dispatch($trf);
    }

    private function createEntry(int $coaId, object $source, float $debit, float $credit, string $type): JournalEntry
    {
        return JournalEntry::create([
            'coa_id' => $coaId,
            'date' => $source->date ?? now()->toDateString(),
            'reference' => $source->number ?? $source->reference ?? null,
            'description' => $source->description ?? null,
            'debit' => $debit,
            'credit' => $credit,
            'journal_type' => $type,
            'source_type' => get_class($source),
            'source_id' => $source->id,
        ]);
    }
}
