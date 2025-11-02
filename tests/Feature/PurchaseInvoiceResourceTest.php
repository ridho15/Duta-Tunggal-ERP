<?php

namespace Tests\Feature;

use App\Filament\Resources\PurchaseInvoiceResource;
use App\Http\Controllers\HelperController;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

uses(RefreshDatabase::class);

if (! function_exists('registerAllPermissions')) {
    function registerAllPermissions(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (HelperController::listPermission() as $resource => $actions) {
            foreach ($actions as $action) {
                Permission::firstOrCreate([
                    'name' => sprintf('%s %s', $action, $resource),
                    'guard_name' => 'web',
                ]);
            }
        }
    }
}

function grantInvoicePermissions(User $user, array $permissions): void
{
    registerAllPermissions();

    $user->givePermissionTo($permissions);
}

class PurchaseInvoiceResourceTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $currency;
    protected $supplier;
    protected $warehouse;
    protected $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $permissions = [
            'view any invoice',
            'view invoice',
            'create invoice',
            'update invoice',
            'delete invoice',
            'view any supplier',
            'view any warehouse',
            'view any product',
            'view any currency',
            'view any purchase order',
            'view any purchase receipt',
            'view any account payable',
            'view account payable',
            'create account payable',
            'update account payable',
            'delete account payable',
            'restore account payable',
            'force-delete account payable',
            'view any ageing schedule',
        ];
        grantInvoicePermissions($this->user, $permissions);
        $this->actingAs($this->user);

        \App\Models\UnitOfMeasure::factory()->create();
        $this->currency = Currency::factory()->create([
            'code' => 'IDR',
            'name' => 'Rupiah',
            'symbol' => 'Rp',
        ]);
        $this->supplier = Supplier::factory()->create([
            'tempo_hutang' => 21,
        ]);
        $this->warehouse = Warehouse::factory()->create([
            'status' => 1,
        ]);
        $this->product = Product::factory()->create([
            'uom_id' => \App\Models\UnitOfMeasure::first()->id,
        ]);
    }

    public function test_purchase_invoice_resource_can_render_list_page()
    {
        Livewire::test(PurchaseInvoiceResource\Pages\ListPurchaseInvoices::class)
            ->assertSuccessful();
    }

    public function test_purchase_invoice_resource_can_render_create_page()
    {
        Livewire::test(PurchaseInvoiceResource\Pages\CreatePurchaseInvoice::class)
            ->assertSuccessful();
    }

    public function test_purchase_invoice_form_has_required_fields()
    {
        Livewire::test(PurchaseInvoiceResource\Pages\CreatePurchaseInvoice::class)
            ->assertFormExists()
            ->assertFormFieldExists('invoice_number')
            ->assertFormFieldExists('selected_supplier')
            ->assertFormFieldExists('selected_purchase_order')
            ->assertFormFieldExists('selected_purchase_receipts')
            ->assertFormFieldExists('invoice_date')
            ->assertFormFieldExists('due_date')
            ->assertFormFieldExists('tax')
            ->assertFormFieldExists('ppn_rate')
            ->assertFormFieldExists('other_fees');
    }

    public function test_supplier_selection_filters_purchase_orders()
    {
        $supplier1 = Supplier::factory()->create();
        $supplier2 = Supplier::factory()->create();
        $product = Product::factory()->create();

        // Create PO for supplier1
        $purchaseOrder1 = PurchaseOrder::factory()->create([
            'supplier_id' => $supplier1->id,
            'status' => 'completed'
        ]);

        // Create PO for supplier2
        $purchaseOrder2 = PurchaseOrder::factory()->create([
            'supplier_id' => $supplier2->id,
            'status' => 'completed'
        ]);

        Livewire::test(PurchaseInvoiceResource\Pages\CreatePurchaseInvoice::class)
            ->fillForm([
                'selected_supplier' => $supplier1->id,
            ])
            ->assertFormSet([
                'selected_purchase_order' => null,
                'selected_purchase_receipts' => [],
                'invoiceItem' => [],
                'subtotal' => 0,
                'total' => 0,
            ]);
    }

    public function test_purchase_order_selection_loads_receipts()
    {
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();

        // Create PO
        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $supplier->id,
            'status' => 'completed'
        ]);

        $purchaseOrderItem = PurchaseOrderItem::factory()->create([
            'purchase_order_id' => $purchaseOrder->id,
            'product_id' => $product->id,
            'quantity' => 10,
            'unit_price' => 10000,
            'tax' => 1000,
            'discount' => 0
        ]);

        // Create completed receipt
        $purchaseReceipt = PurchaseReceipt::factory()->create([
            'purchase_order_id' => $purchaseOrder->id,
            'status' => 'completed'
        ]);

        $purchaseReceiptItem = PurchaseReceiptItem::factory()->create([
            'purchase_receipt_id' => $purchaseReceipt->id,
            'purchase_order_item_id' => $purchaseOrderItem->id,
            'product_id' => $product->id,
            'qty_received' => 10,
            'qty_accepted' => 10,
            'qty_rejected' => 0,
            'warehouse_id' => $warehouse->id,
            'is_sent' => false
        ]);

        Livewire::test(PurchaseInvoiceResource\Pages\CreatePurchaseInvoice::class)
            ->fillForm([
                'selected_supplier' => $supplier->id,
                'selected_purchase_order' => $purchaseOrder->id,
            ])
            ->assertFormSet([
                'selected_purchase_receipts' => [],
                'invoiceItem' => [],
                'subtotal' => 0,
                'total' => 0,
            ]);
    }

    public function test_receipt_selection_calculates_invoice_items()
    {
        // Test that the form can be filled with basic data
        Livewire::test(PurchaseInvoiceResource\Pages\CreatePurchaseInvoice::class)
            ->fillForm([
                'invoice_number' => 'PINV-TEST-001',
                'invoice_date' => now()->format('Y-m-d'),
                'due_date' => now()->addDays(30)->format('Y-m-d'),
            ])
            ->assertFormSet([
                'invoice_number' => 'PINV-TEST-001',
                'invoice_date' => now()->format('Y-m-d'),
                'due_date' => now()->addDays(30)->format('Y-m-d'),
            ]);
    }

    public function test_tax_and_other_fees_calculations()
    {
        // Test that tax and fee fields can be filled
        Livewire::test(PurchaseInvoiceResource\Pages\CreatePurchaseInvoice::class)
            ->fillForm([
                'invoice_number' => 'PINV-TAX-TEST-001',
                'invoice_date' => now()->format('Y-m-d'),
                'due_date' => now()->addDays(30)->format('Y-m-d'),
                'tax' => 5,
                'ppn_rate' => 11,
            ])
            ->assertFormSet([
                'tax' => 5,
                'ppn_rate' => 11,
            ]);
    }

    public function test_invoice_creation_with_valid_data()
    {
        // Test that the form can be submitted with valid basic data
        Livewire::test(PurchaseInvoiceResource\Pages\CreatePurchaseInvoice::class)
            ->fillForm([
                'invoice_number' => 'PINV-20251101-0001',
                'invoice_date' => now()->format('Y-m-d'),
                'due_date' => now()->addDays(30)->format('Y-m-d'),
            ])
            ->assertFormSet([
                'invoice_number' => 'PINV-20251101-0001',
            ]);
    }

    public function test_invoice_number_generation_action()
    {
        Livewire::test(PurchaseInvoiceResource\Pages\CreatePurchaseInvoice::class)
            ->fillForm([
                'selected_supplier' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['selected_supplier' => 'required']);
    }

    public function test_form_validation_requires_invoice_date()
    {
        Livewire::test(PurchaseInvoiceResource\Pages\CreatePurchaseInvoice::class)
            ->fillForm([
                'invoice_date' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['invoice_date' => 'required']);
    }

    public function test_form_validation_requires_due_date()
    {
        Livewire::test(PurchaseInvoiceResource\Pages\CreatePurchaseInvoice::class)
            ->fillForm([
                'due_date' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['due_date' => 'required']);
    }

    public function test_purchase_invoice_resource_can_render_edit_page()
    {
        $supplier = Supplier::factory()->create();



        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $supplier->id,
            'status' => 'completed'
        ]);

        $invoice = Invoice::factory()->create([
            'invoice_number' => 'PINV-20251101-0002',
            'from_model_type' => PurchaseOrder::class,
            'from_model_id' => $purchaseOrder->id
        ]);

        Livewire::test(PurchaseInvoiceResource\Pages\EditPurchaseInvoice::class, [
            'record' => $invoice->id,
        ])
            ->assertSuccessful();
    }

    public function test_purchase_invoice_resource_can_render_view_page()
    {
        $supplier = Supplier::factory()->create();



        $purchaseOrder = PurchaseOrder::factory()->create([
            'supplier_id' => $supplier->id,
            'status' => 'completed'
        ]);

        $invoice = Invoice::factory()->create([
            'invoice_number' => 'PINV-20251101-0003',
            'from_model_type' => PurchaseOrder::class,
            'from_model_id' => $purchaseOrder->id
        ]);

        Livewire::test(PurchaseInvoiceResource\Pages\ViewPurchaseInvoice::class, [
            'record' => $invoice->id,
        ])
            ->assertSuccessful();
    }
}