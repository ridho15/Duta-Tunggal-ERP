<?php

namespace App\Filament\Resources\VendorPaymentResource\Pages;

use App\Filament\Resources\VendorPaymentResource;
use App\Http\Controllers\HelperController;
use App\Models\Invoice;
use App\Models\AccountPayable;
use App\Models\PurchaseOrder;
use App\Models\VendorPaymentDetail;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Log;

class CreateVendorPayment extends CreateRecord
{
    protected static string $resource = VendorPaymentResource::class;

    public $selected_invoices = [];
    public $invoice_receipts = [];

    protected $listeners = [
        'updateVendorInvoiceData' => 'handleInvoiceDataUpdate'
    ];

    public function handleInvoiceDataUpdate($selectedInvoices, $invoiceReceipts)
    {
        $this->data['selected_invoices'] = $selectedInvoices;
        $this->data['invoice_receipts'] = $invoiceReceipts;
        
        // DON'T override total_payment here - let user input control the total
        // $totalPayment = collect($invoiceReceipts)->sum('payment_amount');
        // $this->data['total_payment'] = $totalPayment;
        
        // Dispatch event for any listeners
        $this->dispatch('invoiceDataUpdated');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status'] = 'Draft';
        
        // Handle data from JavaScript via hidden fields
        if (!empty($data['selected_invoices']) && is_string($data['selected_invoices'])) {
            $data['selected_invoices'] = json_decode($data['selected_invoices'], true) ?? [];
        }
        
        if (!empty($data['invoice_receipts']) && is_string($data['invoice_receipts'])) {
            $data['invoice_receipts'] = json_decode($data['invoice_receipts'], true) ?? [];
        }
        
        // Handle backward compatibility for single invoice
        if (!empty($data['selected_invoices']) && empty($data['invoice_id'])) {
            // If multiple invoices selected, set invoice_id to first one for compatibility
            $data['invoice_id'] = is_array($data['selected_invoices']) ? $data['selected_invoices'][0] : null;
        }
        
        // Ensure proper data types for storage
        if (!empty($data['selected_invoices']) && is_array($data['selected_invoices'])) {
            // Convert string IDs to integers for consistency
            $data['selected_invoices'] = array_map('intval', $data['selected_invoices']);
        }
        
        if (!empty($data['invoice_receipts']) && is_array($data['invoice_receipts'])) {
            // Ensure numeric fields are properly typed
            foreach ($data['invoice_receipts'] as &$receipt) {
                if (isset($receipt['invoice_id'])) {
                    $receipt['invoice_id'] = (int) $receipt['invoice_id'];
                }
                if (isset($receipt['payment_amount'])) {
                    $receipt['payment_amount'] = (float) $receipt['payment_amount'];
                }
                if (isset($receipt['adjustment_amount'])) {
                    $receipt['adjustment_amount'] = (float) $receipt['adjustment_amount'];
                }
                if (isset($receipt['balance_amount'])) {
                    $receipt['balance_amount'] = (float) $receipt['balance_amount'];
                }
            }
        }
        
        // DON'T override total_payment - keep user input value
        // Total payment should be what user entered in the form, not sum of invoice payments
        // This allows partial payments and user control over total amount
        
        // Validate: Ensure total_payment is properly typed
        if (isset($data['total_payment'])) {
            $data['total_payment'] = (float) $data['total_payment'];
        }

        // Normalize import tax amounts
        foreach (['ppn_import_amount', 'pph22_amount', 'bea_masuk_amount'] as $field) {
            $rawValue = $data[$field] ?? 0;
            if (is_string($rawValue)) {
                $rawValue = HelperController::parseIndonesianMoney($rawValue);
            }
            $data[$field] = (float) ($rawValue ?? 0);
        }

        // Determine if selected invoices reference import purchase orders
        $hasImportInvoice = false;
        $invoiceCollection = collect();

        if (!empty($data['selected_invoices']) && is_array($data['selected_invoices'])) {
            $invoiceCollection = Invoice::whereIn('id', $data['selected_invoices'])->get();
        } elseif (!empty($data['invoice_id'])) {
            $invoiceCollection = Invoice::where('id', $data['invoice_id'])->get();
        }

        foreach ($invoiceCollection as $invoice) {
            if ($invoice->from_model_type === PurchaseOrder::class) {
                $purchaseOrder = $invoice->fromModel;
                if ($purchaseOrder && $purchaseOrder->is_import) {
                    $hasImportInvoice = true;
                    break;
                }
            }
        }

        $hasImportAmounts = ($data['ppn_import_amount'] ?? 0) > 0
            || ($data['pph22_amount'] ?? 0) > 0
            || ($data['bea_masuk_amount'] ?? 0) > 0;

        $data['is_import_payment'] = $hasImportInvoice || $hasImportAmounts || !empty($data['is_import_payment']);

        if (!$data['is_import_payment']) {
            $data['ppn_import_amount'] = 0;
            $data['pph22_amount'] = 0;
            $data['bea_masuk_amount'] = 0;
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->record;
        
        // Use the total_payment from user input, not sum of individual invoices
        $totalPaymentFromUser = $record->total_payment - ($record->payment_adjustment ?? 0);
        
        // Process invoice receipts data if available
        $invoiceReceipts = $record->invoice_receipts ?? [];
        if (!empty($invoiceReceipts) && is_array($invoiceReceipts)) {
            
            // Calculate proportional payment distribution based on user's total_payment input
            $totalInvoiceRemaining = 0;
            $invoiceData = [];
            
            // First pass: collect invoice data and calculate total remaining
            foreach ($invoiceReceipts as $receipt) {
                if (isset($receipt['invoice_id'])) {
                    $accountPayable = AccountPayable::where('invoice_id', $receipt['invoice_id'])->first();
                    if ($accountPayable && $accountPayable->remaining > 0) {
                        $invoiceData[] = [
                            'invoice_id' => $receipt['invoice_id'],
                            'remaining' => $accountPayable->remaining,
                            'account_payable' => $accountPayable
                        ];
                        $totalInvoiceRemaining += $accountPayable->remaining;
                    }
                }
            }
            
            // Second pass: distribute payment proportionally based on user input total_payment
            foreach ($invoiceData as $invoice) {
                if ($totalInvoiceRemaining > 0) {
                    // Calculate proportional payment based on remaining amount
                    $proportion = $invoice['remaining'] / $totalInvoiceRemaining;
                    $paymentForThisInvoice = $totalPaymentFromUser * $proportion;
                    
                    // Ensure payment doesn't exceed remaining amount
                    $actualPayment = min($paymentForThisInvoice, $invoice['remaining']);
                    
                    if ($actualPayment > 0) {
                        // Create vendor payment detail record
                        $record->vendorPaymentDetail()->create([
                            'invoice_id' => $invoice['invoice_id'],
                            'amount' => $actualPayment,
                            'notes' => 'Proportional payment from total: ' . number_format($record->total_payment),
                            'method' => $record->payment_method ?? 'Cash',
                            'coa_id' => $record->coa_id,
                            'payment_date' => $record->payment_date,
                        ]);
                        
                        // Update account payable
                        $accountPayable = $invoice['account_payable'];
                        $newPaid = $accountPayable->paid + $actualPayment;
                        $newRemaining = $accountPayable->total - $newPaid;
                        $newRemaining = max(0, $newRemaining);
                        $newStatus = $newRemaining <= 0.01 ? 'Lunas' : 'Belum Lunas';
                        
                        Log::info('Vendor Payment Proportional Distribution', [
                            'invoice_id' => $invoice['invoice_id'],
                            'user_total_payment' => $record->total_payment,
                            'total_invoice_remaining' => $totalInvoiceRemaining,
                            'invoice_remaining' => $invoice['remaining'],
                            'proportion' => $proportion,
                            'calculated_payment' => $paymentForThisInvoice,
                            'actual_payment' => $actualPayment,
                            'new_paid' => $newPaid,
                            'new_remaining' => $newRemaining,
                            'status' => $newStatus
                        ]);
                        
                        $accountPayable->update([
                            'paid' => $newPaid,
                            'remaining' => $newRemaining,
                            'status' => $newStatus
                        ]);
                    }
                }
            }
        } else if (!empty($record->selected_invoices)) {
            // Fallback: Update account payables for selected invoices using proportion
            $selectedInvoiceIds = is_array($record->selected_invoices) 
                ? $record->selected_invoices 
                : json_decode($record->selected_invoices, true) ?? [];
                
            if (!empty($selectedInvoiceIds)) {
                $invoices = Invoice::whereIn('id', $selectedInvoiceIds)->get();
                
                foreach ($invoices as $invoice) {
                    $accountPayable = AccountPayable::where('invoice_id', $invoice->id)->first();
                    
                    if ($accountPayable) {
                        // Calculate payment amount per invoice based on proportion
                        $totalInvoiceAmount = $invoices->sum(function ($inv) {
                            $ap = AccountPayable::where('invoice_id', $inv->id)->first();
                            return $ap ? $ap->remaining : $inv->total;
                        });
                        
                        $invoiceRemaining = $accountPayable->remaining ?? $invoice->total;
                        $proportion = $totalInvoiceAmount > 0 ? ($invoiceRemaining / $totalInvoiceAmount) : 0;
                        $paymentForThisInvoice = ($record->total_payment - ($record->payment_adjustment ?? 0)) * $proportion;
                        
                        if ($paymentForThisInvoice > 0) {
                            // Create vendor payment detail record
                            $record->vendorPaymentDetail()->create([
                                'invoice_id' => $invoice->id,
                                'amount' => $paymentForThisInvoice,
                                'method' => $record->payment_method ?? 'Cash',
                                'coa_id' => $record->coa_id,
                                'payment_date' => $record->payment_date,
                            ]);
                            
                            // Update account payable
                            $newPaid = $accountPayable->paid + $paymentForThisInvoice;
                            $newRemaining = max(0, $accountPayable->total - $newPaid);
                            
                            $accountPayable->update([
                                'paid' => $newPaid,
                                'remaining' => $newRemaining,
                                'status' => $newRemaining <= 0 ? 'Lunas' : 'Belum Lunas'
                            ]);
                        }
                    }
                }
            }
        } else if ($record->invoice_id) {
            // Handle single invoice (backward compatibility)
            $accountPayable = AccountPayable::where('invoice_id', $record->invoice_id)->first();
            
            if ($accountPayable) {
                $paymentAmount = $record->total_payment - ($record->payment_adjustment ?? 0);
                
                if ($paymentAmount > 0) {
                    // Create vendor payment detail record
                    $record->vendorPaymentDetail()->create([
                        'invoice_id' => $record->invoice_id,
                        'amount' => $paymentAmount,
                        'method' => $record->payment_method ?? 'Cash',
                        'coa_id' => $record->coa_id,
                        'payment_date' => $record->payment_date,
                    ]);
                    
                    $newPaid = $accountPayable->paid + $paymentAmount;
                    $newRemaining = max(0, $accountPayable->total - $newPaid);
                    
                    $accountPayable->update([
                        'paid' => $newPaid,
                        'remaining' => $newRemaining,
                        'status' => $newRemaining <= 0 ? 'Lunas' : 'Belum Lunas'
                    ]);
                }
            }
        }
        
        // Recalculate total payment from details if the method exists
        if (method_exists($record, 'recalculateTotalPayment')) {
            $record->recalculateTotalPayment();
        }
    }
}
