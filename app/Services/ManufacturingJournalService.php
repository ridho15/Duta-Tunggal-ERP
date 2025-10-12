<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\MaterialIssue;
use App\Models\Production;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ManufacturingJournalService
{
    /**
     * Generate journal entries for material issue (Pengambilan Bahan Baku)
     * Dr. 1140.02 Persediaan Barang dalam Proses
     *     Cr. 1140.01 Persediaan Bahan Baku
     */
    public function generateJournalForMaterialIssue(MaterialIssue $materialIssue): void
    {
        if ($materialIssue->type !== 'issue' || $materialIssue->status !== 'completed') {
            throw new \Exception('Material issue must be of type "issue" and status "completed"');
        }

        // Get COA
        $bdpCoa = ChartOfAccount::where('code', '1140.02')->firstOrFail();
        $bahanBakuCoa = ChartOfAccount::where('code', '1140.01')->firstOrFail();

        $totalCost = $materialIssue->total_cost;

        DB::transaction(function () use ($materialIssue, $bdpCoa, $bahanBakuCoa, $totalCost) {
            $branchId = app(\App\Services\JournalBranchResolver::class)->resolve($materialIssue);
            $departmentId = app(\App\Services\JournalBranchResolver::class)->resolveDepartment($materialIssue);
            $projectId = app(\App\Services\JournalBranchResolver::class)->resolveProject($materialIssue);
            // Delete existing journal entries for this material issue
            JournalEntry::where('source_type', MaterialIssue::class)
                ->where('source_id', $materialIssue->id)
                ->delete();

            // Debit: Barang Dalam Proses
            JournalEntry::create([
                'coa_id' => $bdpCoa->id,
                'date' => $materialIssue->issue_date,
                'reference' => $materialIssue->issue_number,
                'description' => 'Pengambilan bahan baku untuk produksi - ' . ($materialIssue->productionPlan->plan_number ?? $materialIssue->manufacturingOrder->mo_number ?? 'N/A'),
                'debit' => $totalCost,
                'credit' => 0,
                'journal_type' => 'manufacturing_issue',
                'cabang_id' => $branchId,
                'department_id' => $departmentId,
                'project_id' => $projectId,
                'source_type' => MaterialIssue::class,
                'source_id' => $materialIssue->id,
            ]);

            // Credit: Persediaan Bahan Baku
            JournalEntry::create([
                'coa_id' => $bahanBakuCoa->id,
                'date' => $materialIssue->issue_date,
                'reference' => $materialIssue->issue_number,
                'description' => 'Pengambilan bahan baku untuk produksi - ' . $materialIssue->manufacturingOrder->mo_number,
                'debit' => 0,
                'credit' => $totalCost,
                'journal_type' => 'manufacturing_issue',
                'cabang_id' => $branchId,
                'department_id' => $departmentId,
                'project_id' => $projectId,
                'source_type' => MaterialIssue::class,
                'source_id' => $materialIssue->id,
            ]);
        });
    }

    /**
     * Generate journal entries for material return (Retur Bahan Baku)
     * Dr. 1140.01 Persediaan Bahan Baku
     *     Cr. 1140.02 Persediaan Barang dalam Proses
     */
    public function generateJournalForMaterialReturn(MaterialIssue $materialIssue): void
    {
        if ($materialIssue->type !== 'return' || $materialIssue->status !== 'completed') {
            throw new \Exception('Material issue must be of type "return" and status "completed"');
        }

        // Get COA
        $bdpCoa = ChartOfAccount::where('code', '1140.02')->firstOrFail();
        $bahanBakuCoa = ChartOfAccount::where('code', '1140.01')->firstOrFail();

        $totalCost = $materialIssue->total_cost;

        DB::transaction(function () use ($materialIssue, $bdpCoa, $bahanBakuCoa, $totalCost) {
            $branchId = app(\App\Services\JournalBranchResolver::class)->resolve($materialIssue);
            $departmentId = app(\App\Services\JournalBranchResolver::class)->resolveDepartment($materialIssue);
            $projectId = app(\App\Services\JournalBranchResolver::class)->resolveProject($materialIssue);
            // Delete existing journal entries for this material issue
            JournalEntry::where('source_type', MaterialIssue::class)
                ->where('source_id', $materialIssue->id)
                ->delete();

            // Debit: Persediaan Bahan Baku
            JournalEntry::create([
                'coa_id' => $bahanBakuCoa->id,
                'date' => $materialIssue->issue_date,
                'reference' => $materialIssue->issue_number,
                'description' => 'Retur bahan baku dari produksi - ' . ($materialIssue->productionPlan->plan_number ?? $materialIssue->manufacturingOrder->mo_number ?? 'N/A'),
                'debit' => $totalCost,
                'credit' => 0,
                'journal_type' => 'manufacturing_return',
                'cabang_id' => $branchId,
                'department_id' => $departmentId,
                'project_id' => $projectId,
                'source_type' => MaterialIssue::class,
                'source_id' => $materialIssue->id,
            ]);

            // Credit: Barang Dalam Proses
            JournalEntry::create([
                'coa_id' => $bdpCoa->id,
                'date' => $materialIssue->issue_date,
                'reference' => $materialIssue->issue_number,
                'description' => 'Retur bahan baku dari produksi - ' . ($materialIssue->productionPlan->plan_number ?? $materialIssue->manufacturingOrder->mo_number ?? 'N/A'),
                'debit' => 0,
                'credit' => $totalCost,
                'journal_type' => 'manufacturing_return',
                'cabang_id' => $branchId,
                'department_id' => $departmentId,
                'project_id' => $projectId,
                'source_type' => MaterialIssue::class,
                'source_id' => $materialIssue->id,
            ]);
        });
    }

    /**
     * Generate journal entries for production completion (Penyelesaian Barang Jadi)
     * Dr. 1140.03 Persediaan Barang Jadi
     *     Cr. 1140.02 Persediaan Barang dalam Proses
     */
    public function generateJournalForProductionCompletion(Production $production): void
    {
        if ($production->status !== 'finished') {
            throw new \Exception('Production must be in "finished" status');
        }

        $manufacturingOrder = $production->manufacturingOrder;
        
        // Get BOM to calculate total cost
        $product = $manufacturingOrder->product;
        $bom = $product->billOfMaterial()->where('is_active', true)->first();
        
        if (!$bom) {
            throw new \Exception('No active BOM found for product: ' . $product->name);
        }

        // Calculate total production cost
        $totalCost = $bom->calculateTotalCost() * $manufacturingOrder->quantity;

        // Get COA
        $bdpCoa = ChartOfAccount::where('code', '1140.02')->firstOrFail();
        $barangJadiCoa = ChartOfAccount::where('code', '1140.03')->firstOrFail();

        DB::transaction(function () use ($production, $bdpCoa, $barangJadiCoa, $totalCost, $manufacturingOrder) {
            $branchId = app(\App\Services\JournalBranchResolver::class)->resolve($production);
            $departmentId = app(\App\Services\JournalBranchResolver::class)->resolveDepartment($production);
            $projectId = app(\App\Services\JournalBranchResolver::class)->resolveProject($production);
            // Delete existing journal entries for this production
            JournalEntry::where('source_type', Production::class)
                ->where('source_id', $production->id)
                ->delete();

            // Debit: Persediaan Barang Jadi
            JournalEntry::create([
                'coa_id' => $barangJadiCoa->id,
                'date' => $production->production_date,
                'reference' => $production->production_number,
                'description' => 'Penyelesaian produksi - ' . $manufacturingOrder->mo_number . ' (' . $manufacturingOrder->product->name . ')',
                'debit' => $totalCost,
                'credit' => 0,
                'journal_type' => 'manufacturing_completion',
                'cabang_id' => $branchId,
                'department_id' => $departmentId,
                'project_id' => $projectId,
                'source_type' => Production::class,
                'source_id' => $production->id,
            ]);

            // Credit: Barang Dalam Proses
            JournalEntry::create([
                'coa_id' => $bdpCoa->id,
                'date' => $production->production_date,
                'reference' => $production->production_number,
                'description' => 'Penyelesaian produksi - ' . $manufacturingOrder->mo_number . ' (' . $manufacturingOrder->product->name . ')',
                'debit' => 0,
                'credit' => $totalCost,
                'journal_type' => 'manufacturing_completion',
                'cabang_id' => $branchId,
                'department_id' => $departmentId,
                'project_id' => $projectId,
                'source_type' => Production::class,
                'source_id' => $production->id,
            ]);
        });
    }

    /**
     * Allocate labor and overhead costs to WIP (Alokasi TKL & BOP ke BDP)
     * Dr. 1140.02 BDP - Tenaga Kerja & Overhead
     *     Cr. Kas/Beban
     * 
     * This is typically done manually or periodically
     */
    public function allocateLaborAndOverhead(
        float $laborCost,
        float $overheadCost,
        string $reference,
        Carbon $date,
        ?int $expenseCoa = null,
        string $description = 'Alokasi biaya TKL & BOP ke produksi'
    ): void {
        $totalCost = $laborCost + $overheadCost;

        if ($totalCost <= 0) {
            throw new \Exception('Total labor and overhead cost must be greater than 0');
        }

        // Get COA
        $bdpCoa = ChartOfAccount::where('code', '1140.02')->firstOrFail();
        
        // Default expense COA if not provided (bisa pakai akun Kas atau Beban)
        $expenseCoa = $expenseCoa ?? ChartOfAccount::where('code', 'LIKE', '6%')->first()?->id;

        if (!$expenseCoa) {
            throw new \Exception('Expense COA not found. Please provide a valid expense COA ID.');
        }

        DB::transaction(function () use ($bdpCoa, $expenseCoa, $totalCost, $reference, $date, $description) {
            // Debit: Barang Dalam Proses
            JournalEntry::create([
                'coa_id' => $bdpCoa->id,
                'date' => $date,
                'reference' => $reference,
                'description' => $description,
                'debit' => $totalCost,
                'credit' => 0,
                'journal_type' => 'manufacturing_allocation',
                'cabang_id' => null,
                'source_type' => null,
                'source_id' => null,
            ]);

            // Credit: Beban/Kas
            JournalEntry::create([
                'coa_id' => $expenseCoa,
                'date' => $date,
                'reference' => $reference,
                'description' => $description,
                'debit' => 0,
                'credit' => $totalCost,
                'journal_type' => 'manufacturing_allocation',
                'cabang_id' => null,
                'source_type' => null,
                'source_id' => null,
            ]);
        });
    }

    /**
     * Get BDP (Barang Dalam Proses) balance
     */
    public function getBDPBalance(): float
    {
        $bdpCoa = ChartOfAccount::where('code', '1140.02')->first();
        
        if (!$bdpCoa) {
            return 0;
        }

        $totalDebit = JournalEntry::where('coa_id', $bdpCoa->id)->sum('debit');
        $totalCredit = JournalEntry::where('coa_id', $bdpCoa->id)->sum('credit');

        return $totalDebit - $totalCredit;
    }

    /**
     * Get detailed BDP transactions
     */
    public function getBDPTransactions()
    {
        $bdpCoa = ChartOfAccount::where('code', '1140.02')->first();
        
        if (!$bdpCoa) {
            return collect();
        }

        return JournalEntry::where('coa_id', $bdpCoa->id)
            ->with(['source', 'coa'])
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Generate journal entries for finished goods completion
     * Dr. 1140.03 Persediaan Barang Jadi
     *     Cr. 1140.02 Persediaan Barang dalam Proses
     */
    public function createFinishedGoodsCompletionJournal(\App\Models\FinishedGoodsCompletion $completion): void
    {
        if ($completion->status !== 'draft') {
            throw new \Exception('Completion must be in "draft" status');
        }

        // Get COA
        $bdpCoa = ChartOfAccount::where('code', '1140.02')->firstOrFail();
        $barangJadiCoa = ChartOfAccount::where('code', '1140.03')->firstOrFail();

        $totalCost = $completion->total_cost;

        if ($totalCost <= 0) {
            throw new \Exception('Total cost must be greater than 0');
        }

        DB::transaction(function () use ($completion, $bdpCoa, $barangJadiCoa, $totalCost) {
            $branchId = app(\App\Services\JournalBranchResolver::class)->resolve($completion);
            $departmentId = app(\App\Services\JournalBranchResolver::class)->resolveDepartment($completion);
            $projectId = app(\App\Services\JournalBranchResolver::class)->resolveProject($completion);
            // Delete existing journal entries for this completion
            JournalEntry::where('source_type', \App\Models\FinishedGoodsCompletion::class)
                ->where('source_id', $completion->id)
                ->delete();

            // Debit: Persediaan Barang Jadi
            JournalEntry::create([
                'coa_id' => $barangJadiCoa->id,
                'date' => $completion->completion_date,
                'reference' => $completion->completion_number,
                'description' => 'Penyelesaian barang jadi - ' . $completion->productionPlan->plan_number . ' (' . $completion->product->name . ')',
                'debit' => $totalCost,
                'credit' => 0,
                'journal_type' => 'finished_goods_completion',
                'cabang_id' => $branchId,
                'department_id' => $departmentId,
                'project_id' => $projectId,
                'source_type' => \App\Models\FinishedGoodsCompletion::class,
                'source_id' => $completion->id,
            ]);

            // Credit: Barang Dalam Proses
            JournalEntry::create([
                'coa_id' => $bdpCoa->id,
                'date' => $completion->completion_date,
                'reference' => $completion->completion_number,
                'description' => 'Penyelesaian barang jadi - ' . $completion->productionPlan->plan_number . ' (' . $completion->product->name . ')',
                'debit' => 0,
                'credit' => $totalCost,
                'journal_type' => 'finished_goods_completion',
                'cabang_id' => $branchId,
                'department_id' => $departmentId,
                'project_id' => $projectId,
                'source_type' => \App\Models\FinishedGoodsCompletion::class,
                'source_id' => $completion->id,
            ]);
        });
    }
}
