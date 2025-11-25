<?php

namespace App\Filament\Resources\PurchaseReceiptResource\Pages;

use App\Filament\Resources\PurchaseReceiptResource;
use App\Services\PurchaseReceiptService;
use Filament\Actions;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchaseReceipt extends CreateRecord
{
    protected static string $resource = PurchaseReceiptResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Validate that all PO items have QC before allowing receipt creation
        if (isset($data['purchase_order_id'])) {
            $poItems = \App\Models\PurchaseOrderItem::where('purchase_order_id', $data['purchase_order_id'])->get();
            $itemsWithoutQC = $poItems->filter(function ($item) {
                return $item->qualityControl === null;
            });

            if ($itemsWithoutQC->count() > 0) {
                \Filament\Notifications\Notification::make()
                    ->title('QC Belum Lengkap')
                    ->body($itemsWithoutQC->count() . ' item belum memiliki Quality Control. Silakan buat QC terlebih dahulu.')
                    ->warning()
                    ->send();
            }
        }

        return $data;
    }

    protected function afterCreate()
    {
        $purchaseReceipt = $this->getRecord();

        // Post to finance
        $purchaseReceiptService = app(PurchaseReceiptService::class);
        $result = $purchaseReceiptService->postPurchaseReceipt($purchaseReceipt);
        if ($result['status'] === 'error') {
            // Handle error - maybe show notification
            \Filament\Notifications\Notification::make()
                ->title('Finance Posting Error')
                ->body($result['message'])
                ->danger()
                ->send();
        }
    }
}
