<?php

namespace App\Providers;

use App\Models\CustomerReceiptItem;
use App\Models\Deposit;
use App\Models\DepositLog;
use App\Models\FinishedGoodsCompletion;
use App\Models\Invoice;
use App\Models\ManufacturingOrder;
use App\Models\MaterialIssue;
use App\Models\Product;
use App\Models\Production;
use App\Models\StockMovement;
use App\Models\VendorPaymentDetail;
use App\Models\VendorPayment;
use App\Models\VoucherRequest;
use App\Models\Asset;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReceipt;
use App\Models\JournalEntry;
use App\Observers\CustomerReceiptItemObserver;
use App\Observers\DepositLogObserser;
use App\Observers\DepositObserver;
use App\Observers\FinishedGoodsCompletionObserver;
use App\Observers\GlobalActivityObserver;
use App\Observers\InvoiceObserver;
use App\Observers\JournalEntryObserver;
use App\Observers\ManufacturingOrder as ObserversManufacturingOrder;
use App\Observers\MaterialIssueObserver;
use App\Observers\ProductObserver;
use App\Observers\ProductionObserver;
use App\Observers\StockMovementObserver;
use App\Observers\VendorPaymentDetailObserver;
use App\Observers\VoucherRequestObserver;
use App\Observers\AssetObserver;
use App\Observers\VendorPaymentObserver;
use App\Observers\PurchaseOrderObserver;
use App\Observers\PurchaseReceiptObserver;
use App\Services\CabangService;
use App\Services\ChartOfAccountService;
use App\Services\CustomerService;
use App\Services\DeliveryOrderItemService;
use App\Services\DeliveryOrderService;
use App\Services\InvoiceService;
use App\Services\ManufacturingService;
use App\Services\OrderRequestService;
use App\Services\ProductionService;
use App\Services\ProductService;
use App\Services\PurchaseOrderService;
use App\Services\PurchaseReceiptService;
use App\Services\PurchaseReturnService;
use App\Services\QualityControlService;
use App\Services\QuotationService;
use App\Services\ReturnProductService;
use App\Services\SalesOrderService;
use App\Services\SupplierService;
use App\Services\SuratJalanService;
use App\Services\WarehouseService;
use Barryvdh\Debugbar\Facades\Debugbar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\ServiceProvider;
use Filament\Tables\Table;
use Filament\Forms\Components\TextInput;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $loader = AliasLoader::getInstance();
        $loader->alias('Debugbar', Debugbar::class);

        // Ensure Filament classes are loaded before registering macros
        class_exists(\Filament\Forms\Components\TextInput::class);
        class_exists(\Filament\Tables\Table::class);

        // Register Filament macros
        $this->registerFilamentMacros();
    }

    protected function registerFilamentMacros(): void
    {
        // Log that we're registering macros
        \Illuminate\Support\Facades\Log::info('Registering Filament macros in AppServiceProvider');

        // Pastikan tampilan angka uang di Table menggunakan format Indonesia
        Table::$defaultCurrency = 'IDR';
        Table::$defaultNumberLocale = 'id';

        // Deklarasi mask global untuk input uang menggunakan format Indonesia
        TextInput::macro('indonesianMoney', function (): TextInput {
            /** @var TextInput $this */
            return $this
                ->prefix('Rp')
                ->placeholder('500.000')
                ->formatStateUsing(function ($state) {
                    if ($state === null || $state === '') {
                        return '0';
                    }
                    // Sanitize any trailing non-digit characters first
                    if (is_string($state)) {
                        $digits = preg_replace('/[^\d]/', '', $state);
                        if ($digits === '') {
                            return '0';
                        }
                        return number_format((int)$digits, 0, ',', '.');
                    }
                    if (is_numeric($state)) {
                        return number_format((int)$state, 0, ',', '.');
                    }
                    return '0';
                })
                ->dehydrateStateUsing(function ($state) {
                    if ($state === null || $state === '') {
                        return 0;
                    }
                    $digits = preg_replace('/[^\d]/', '', (string)$state);
                    return $digits === '' ? 0 : (int)$digits;
                })
                ->helperText('Format: 500.000 (gunakan titik sebagai pemisah ribuan)');
        });

        \Illuminate\Support\Facades\Log::info('indonesianMoney macro registered in AppServiceProvider');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        StockMovement::observe(StockMovementObserver::class);
        ManufacturingOrder::observe(ObserversManufacturingOrder::class);
        MaterialIssue::observe(MaterialIssueObserver::class);
        Production::observe(ProductionObserver::class);
        FinishedGoodsCompletion::observe(FinishedGoodsCompletionObserver::class);
        Invoice::observe(InvoiceObserver::class);
        VendorPayment::observe(VendorPaymentObserver::class);
        VendorPaymentDetail::observe(VendorPaymentDetailObserver::class);
        CustomerReceiptItem::observe(CustomerReceiptItemObserver::class);
        Deposit::observe(DepositObserver::class);
        DepositLog::observe(DepositLogObserser::class);
        VoucherRequest::observe(VoucherRequestObserver::class);
        Asset::observe(AssetObserver::class);
        PurchaseReceipt::observe(PurchaseReceiptObserver::class);
        PurchaseOrder::observe(PurchaseOrderObserver::class);
        Product::observe(ProductObserver::class);
        JournalEntry::observe(JournalEntryObserver::class);
    }
}
