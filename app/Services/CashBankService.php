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

            // If transaction has details (breakdown to child accounts), use them
            if ($trx->transactionDetails->isNotEmpty()) {
                $totalAmount = $trx->transactionDetails->sum('amount');

                // Validate total matches transaction amount
                if (abs($totalAmount - $trx->amount) > 0.01) {
                    throw new \Exception('Total rincian pembayaran (' . number_format($totalAmount) . ') tidak sama dengan jumlah transaksi (' . number_format($trx->amount) . ')');
                }

                foreach ($trx->transactionDetails as $detail) {
                    // Journal: Penerimaan -> Dr Child Account, Cr Lawan; Pengeluaran -> Dr Lawan, Cr Child Account
                    if ($isIn) {
                        $this->createEntry($detail->chart_of_account_id, $trx, debit: $detail->amount, credit: 0, type: 'cashbank', description: $detail->description);
                        $this->createEntry($trx->offset_coa_id, $trx, debit: 0, credit: $detail->amount, type: 'cashbank', description: $detail->description);
                    } else {
                        $this->createEntry($trx->offset_coa_id, $trx, debit: $detail->amount, credit: 0, type: 'cashbank', description: $detail->description);
                        $this->createEntry($detail->chart_of_account_id, $trx, debit: 0, credit: $detail->amount, type: 'cashbank', description: $detail->description);
                    }
                }
            } else {
                // Original logic for transactions without breakdown
                // Journal: Penerimaan -> Dr Kas/Bank, Cr Lawan; Pengeluaran -> Dr Lawan, Cr Kas/Bank
                if ($isIn) {
                    $this->createEntry($trx->account_coa_id, $trx, debit: $trx->amount, credit: 0, type: 'cashbank');
                    $this->createEntry($trx->offset_coa_id, $trx, debit: 0, credit: $trx->amount, type: 'cashbank');
                } else {
                    $this->createEntry($trx->offset_coa_id, $trx, debit: $trx->amount, credit: 0, type: 'cashbank');
                    $this->createEntry($trx->account_coa_id, $trx, debit: 0, credit: $trx->amount, type: 'cashbank');
                }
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
            
            $amount = (float) ($trf->amount ?? 0);
            $otherCosts = (float) ($trf->other_costs ?? 0);
            $total = $amount + $otherCosts;
            
            // Direct transfer: Cr From (total), Dr To (amount)
            $this->createEntry($trf->from_coa_id, $trf, debit: 0, credit: $total, type: 'transfer');
            $this->createEntry($trf->to_coa_id, $trf, debit: $amount, credit: 0, type: 'transfer');
            
            // Jika ada biaya lain-lain, posting otomatis ke COA Biaya Admin Bank (8000.01) sebagai credit
            if ($otherCosts > 0) {
                $biayaAdminCoaId = \App\Models\ChartOfAccount::where('code', '8000.01')->first()->id ?? null;
                if ($biayaAdminCoaId) {
                    $this->createEntry(
                        $biayaAdminCoaId, 
                        $trf, 
                        debit: 0, 
                        credit: $otherCosts, 
                        type: 'transfer'
                    );
                }
            }
            
            $trf->status = 'posted';
            $trf->save();
        });

        // Dispatch event for auto reconciliation
        TransferPosted::dispatch($trf);
    }

    private function createEntry(int $coaId, object $source, float $debit, float $credit, string $type, string $description = null): JournalEntry
    {
        return JournalEntry::create([
            'coa_id' => $coaId,
            'date' => ($source->date ?? now())->toDateString(),
            'reference' => $source->number ?? $source->reference ?? null,
            'description' => $description ?? $source->description ?? null,
            'debit' => $debit,
            'credit' => $credit,
            'journal_type' => $type,
            'source_type' => get_class($source),
            'source_id' => $source->id,
        ]);
    }
}
