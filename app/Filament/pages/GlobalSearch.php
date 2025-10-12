<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Section;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\SaleOrder;
use App\Models\ChartOfAccount;
use Illuminate\Database\Eloquent\Collection;

class GlobalSearch extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static string $view = 'filament.pages.global-search';

    protected static ?string $navigationLabel = 'Global Search';

    protected static ?string $title = 'Pencarian Global';

    protected static ?int $navigationSort = 1;

    public ?string $searchQuery = '';
    public ?string $searchCategory = 'all';
    public Collection $results;

    public function mount(): void
    {
        $this->results = collect();
    }

    protected function getFormSchema(): array
    {
        return [
            Section::make('Pencarian')
                ->schema([
                    TextInput::make('searchQuery')
                        ->label('Kata Kunci')
                        ->placeholder('Masukkan kata kunci pencarian...')
                        ->reactive()
                        ->debounce(500)
                        ->afterStateUpdated(function ($state) {
                            $this->search();
                        }),

                    Select::make('searchCategory')
                        ->label('Kategori')
                        ->options([
                            'all' => 'Semua',
                            'products' => 'Produk',
                            'customers' => 'Pelanggan',
                            'suppliers' => 'Supplier',
                            'invoices' => 'Invoice',
                            'purchase_orders' => 'Purchase Order',
                            'sale_orders' => 'Sale Order',
                            'chart_of_accounts' => 'Chart of Account',
                        ])
                        ->default('all')
                        ->reactive()
                        ->afterStateUpdated(function () {
                            $this->search();
                        }),
                ])
                ->columns(2),
        ];
    }

    public function search(): void
    {
        if (empty($this->searchQuery) || strlen($this->searchQuery) < 2) {
            $this->results = collect();
            return;
        }

        $query = $this->searchQuery;
        $category = $this->searchCategory;
        $results = [];

        // Search Products
        if ($category === 'all' || $category === 'products') {
            $products = Product::where('name', 'like', "%{$query}%")
                ->orWhere('sku', 'like', "%{$query}%")
                ->limit(10)
                ->get()
                ->map(function ($product) {
                    return [
                        'type' => 'product',
                        'title' => "Produk: {$product->name}",
                        'subtitle' => "SKU: {$product->sku}",
                        'url' => route('filament.admin.resources.products.view', $product),
                        'details' => [
                            'Harga Jual' => 'Rp ' . number_format($product->sell_price ?? 0),
                            'Stok' => $product->inventoryStocks->sum('quantity') ?? 0,
                        ],
                    ];
                });
            $results = array_merge($results, $products->toArray());
        }

        // Search Customers
        if ($category === 'all' || $category === 'customers') {
            $customers = Customer::where('name', 'like', "%{$query}%")
                ->orWhere('code', 'like', "%{$query}%")
                ->limit(10)
                ->get()
                ->map(function ($customer) {
                    return [
                        'type' => 'customer',
                        'title' => "Pelanggan: {$customer->name}",
                        'subtitle' => "Kode: {$customer->code}",
                        'url' => route('filament.admin.resources.customers.view', $customer),
                        'details' => [
                            'Email' => $customer->email ?? '-',
                            'Telepon' => $customer->phone ?? '-',
                        ],
                    ];
                });
            $results = array_merge($results, $customers->toArray());
        }

        // Search Suppliers
        if ($category === 'all' || $category === 'suppliers') {
            $suppliers = Supplier::where('name', 'like', "%{$query}%")
                ->orWhere('code', 'like', "%{$query}%")
                ->limit(10)
                ->get()
                ->map(function ($supplier) {
                    return [
                        'type' => 'supplier',
                        'title' => "Supplier: {$supplier->name}",
                        'subtitle' => "Kode: {$supplier->code}",
                        'url' => route('filament.admin.resources.suppliers.view', $supplier),
                        'details' => [
                            'Email' => $supplier->email ?? '-',
                            'Telepon' => $supplier->phone ?? '-',
                        ],
                    ];
                });
            $results = array_merge($results, $suppliers->toArray());
        }

        // Search Invoices
        if ($category === 'all' || $category === 'invoices') {
            $invoices = Invoice::where('invoice_number', 'like', "%{$query}%")
                ->limit(10)
                ->get()
                ->map(function ($invoice) {
                    return [
                        'type' => 'invoice',
                        'title' => "Invoice: {$invoice->invoice_number}",
                        'subtitle' => "Customer: " . ($invoice->customer->name ?? '-'),
                        'url' => route('filament.admin.resources.invoices.view', $invoice),
                        'details' => [
                            'Total' => 'Rp ' . number_format($invoice->total_amount ?? 0),
                            'Status' => $invoice->status ?? '-',
                        ],
                    ];
                });
            $results = array_merge($results, $invoices->toArray());
        }

        // Search Purchase Orders
        if ($category === 'all' || $category === 'purchase_orders') {
            $purchaseOrders = PurchaseOrder::where('po_number', 'like', "%{$query}%")
                ->limit(10)
                ->get()
                ->map(function ($po) {
                    return [
                        'type' => 'purchase_order',
                        'title' => "PO: {$po->po_number}",
                        'subtitle' => "Supplier: " . ($po->supplier->name ?? '-'),
                        'url' => route('filament.admin.resources.purchase-orders.view', $po),
                        'details' => [
                            'Total' => 'Rp ' . number_format($po->total_amount ?? 0),
                            'Status' => $po->status ?? '-',
                        ],
                    ];
                });
            $results = array_merge($results, $purchaseOrders->toArray());
        }

        // Search Sale Orders
        if ($category === 'all' || $category === 'sale_orders') {
            $saleOrders = SaleOrder::where('so_number', 'like', "%{$query}%")
                ->limit(10)
                ->get()
                ->map(function ($so) {
                    return [
                        'type' => 'sale_order',
                        'title' => "SO: {$so->so_number}",
                        'subtitle' => "Customer: " . ($so->customer->name ?? '-'),
                        'url' => route('filament.admin.resources.sale-orders.view', $so),
                        'details' => [
                            'Total' => 'Rp ' . number_format($so->total_amount ?? 0),
                            'Status' => $so->status ?? '-',
                        ],
                    ];
                });
            $results = array_merge($results, $saleOrders->toArray());
        }

        // Search Chart of Accounts
        if ($category === 'all' || $category === 'chart_of_accounts') {
            $coas = ChartOfAccount::where('name', 'like', "%{$query}%")
                ->orWhere('code', 'like', "%{$query}%")
                ->limit(10)
                ->get()
                ->map(function ($coa) {
                    return [
                        'type' => 'chart_of_account',
                        'title' => "COA: {$coa->code} - {$coa->name}",
                        'subtitle' => "Type: {$coa->type}",
                        'url' => route('filament.admin.resources.chart-of-accounts.view', $coa),
                        'details' => [
                            'Level' => $coa->level ?? '-',
                        ],
                    ];
                });
            $results = array_merge($results, $coas->toArray());
        }

        $this->results = collect($results);
    }
}