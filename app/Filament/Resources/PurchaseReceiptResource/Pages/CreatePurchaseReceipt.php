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
