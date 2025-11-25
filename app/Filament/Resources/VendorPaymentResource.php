<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VendorPaymentResource\Pages;
use App\Http\Controllers\HelperController;
use App\Models\AccountPayable;
use App\Models\ChartOfAccount;
use App\Models\Deposit;
use App\Models\Invoice;
use App\Models\Supplier;
use App\Models\VendorPayment;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Components\View;
use Filament\Forms\Form;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\Section as InfoSection;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Resources\Resource;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Enums\ActionsPosition;
use Illuminate\Database\Eloquent\Builder;

class VendorPaymentResource extends Resource
{
    protected static ?string $model = VendorPayment::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Finance';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Vendor Payment')
                    ->schema([
                        // Header Section - Vendor and Payment Date
                        Section::make()
                            ->columns(2)
                            ->schema([
                                Select::make('supplier_id')
                                    ->label('Vendor')
                                    ->preload()
                                    ->searchable()
                                    ->reactive()
                                    ->validationMessages([
                                        'required' => 'Supplier belum dipilih'
                                    ])
                                    ->getOptionLabelFromRecordUsing(function (Supplier $supplier) {
                                        return "({$supplier->code}) {$supplier->name}";
                                    })
                                    ->relationship('supplier', 'name')
                                    ->afterStateUpdated(function ($set, $get, $state) {
                                        $set('selected_invoices', []);
                                        $set('total_payment', 0);
                                        $set('payment_adjustment', 0);
                                    })
                                    ->required(),

                                DatePicker::make('payment_date')
                                    ->label('Payment Date')
                                    ->required()
                                    ->default(now()),
                            ]),

                        // Invoice Selection Section
                        Section::make('Silahkan Pilih Invoice')
                            ->schema([
                                ViewField::make('vendor_invoice_selection_table')
                                    ->label('')
                                    ->view('components.vendor-payment-invoice-table-clean')
                                    ->viewData(function ($get) {
                                        $supplierId = $get('supplier_id');
                                        if (!$supplierId) {
                                            return [
                                                'invoices' => [], 
                                                'selectedInvoices' => [],
                                                'message' => 'Silahkan pilih supplier terlebih dahulu'
                                            ];
                                        }

                                        // Get unpaid/partial invoices for selected supplier
                                        $invoices = Invoice::join('purchase_orders', function($join) {
                                                $join->on('invoices.from_model_id', '=', 'purchase_orders.id')
                                                     ->where('invoices.from_model_type', '=', 'App\Models\PurchaseOrder');
                                            })
                                            ->where('purchase_orders.supplier_id', $supplierId)
                                            ->whereHas('accountPayable', function ($query) {
                                                $query->where('remaining', '>', 0);
                                            })
                                            ->with(['accountPayable'])
                                            ->select('invoices.*')
                                            ->get()
                                            ->map(function ($invoice) {
                                                return [
                                                    'id' => $invoice->id,
                                                    'invoice_number' => $invoice->invoice_number,
                                                    'total' => $invoice->total,
                                                    'remaining' => $invoice->accountPayable->remaining ?? $invoice->total,
                                                    'receipt' => '',
                                                    'balance' => '',
                                                    'payment_balance' => '',
                                                    'adjustment_description' => '',
                                                ];
                                            });

                                        $message = $invoices->isEmpty() 
                                            ? 'Invoice supplier belum ada' 
                                            : '';

                                        return [
                                            'invoices' => $invoices,
                                            'selectedInvoices' => $get('selected_invoices') ?? [],
                                            'message' => $message
                                        ];
                                    })
                                    ->visible(fn ($get) => !empty($get('supplier_id'))),
                            ]),

                        // Payment Details Section
                        Section::make()
                            ->columns(3)
                            ->schema([
                                TextInput::make('ntpn')
                                    ->label('NTPN')
                                    ->suffixAction(
                                        Action::make('generateNTPN')
                                            ->icon('heroicon-m-arrow-path')
                                            ->tooltip('Generate NTPN')
                                            ->action(function ($set, $get) {
                                                // Generate NTPN format: NTPN + YYYYMMDD + random 6 digits
                                                $date = now()->format('Ymd');
                                                $random = str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
                                                $ntpn = 'NTPN' . $date . $random;
                                                $set('ntpn', $ntpn);
                                            })
                                    )
                                    ->maxLength(255)
                                    ->required(),

                                TextInput::make('total_payment')
                                    ->label('Total Pembayaran')
                                    ->required()
                                    ->indonesianMoney()
                                    ->numeric()
                                    ->reactive()
                                    ->readOnly() // Make it read-only since it's calculated automatically
                                    ->extraAttributes([
                                        'class' => 'auto-calculated-field',
                                        'data-field' => 'total_payment'
                                    ])
                                    ->helperText('Total ini dihitung otomatis berdasarkan invoice yang dipilih'),

                                Select::make('coa_id')
                                    ->label('COA')
                                    ->preload()
                                    ->searchable(['code', 'name'])
                                    ->reactive()
                                    ->options(function () {
                                        return ChartOfAccount::all()->mapWithKeys(function ($coa) {
                                            return [$coa->id => "({$coa->code}) {$coa->name}"];
                                        });
                                    })
                                    ->extraAttributes([
                                        'id' => 'main-coa-field'
                                    ])
                                    ->validationMessages([
                                        'required' => 'COA belum dipilih'
                                    ])
                                    ->required(),
                            ]),

                        // Notes and Payment Method Section
                        Section::make()
                            ->columns(2)
                            ->schema([
                                Textarea::make('notes')
                                    ->label('Catatan')
                                    ->rows(3)
                                    ->columnSpan(1),

                                Radio::make('payment_method')
                                    ->label('Payment Method')
                                    ->inline()
                                    ->required()
                                    ->options([
                                        'Cash' => 'Cash',
                                        'Bank Transfer' => 'Bank Transfer',
                                        'Credit' => 'Credit',
                                        'Deposit' => 'Deposit'
                                    ])
                                    ->columnSpan(1),
                            ]),

                        Section::make('Pajak Impor (Opsional)')
                            ->description('Isi nilai pajak impor ketika pembayaran ini mencakup PPN Impor, PPh 22, atau Bea Masuk. Nilai akan dijurnal saat pembayaran Kas/Bank.')
                            ->columns(2)
                            ->schema([
                                Toggle::make('is_import_payment')
                                    ->label('Pembayaran mencakup pajak impor?')
                                    ->helperText('Aktifkan bila pembayaran impor melibatkan PPN/PPh/Bea. Biarkan mati jika bukan transaksi impor.')
                                    ->reactive()
                                    ->default(false),
                                TextInput::make('ppn_import_amount')
                                    ->label('PPN Impor')
                                    ->indonesianMoney()
                                    ->numeric()
                                    ->default(0)
                                    ->disabled(fn ($get) => !$get('is_import_payment'))
                                    ->dehydrated()
                                    ->helperText('Masukkan nilai PPN Masukan impor yang akan diakui saat pembayaran'),
                                TextInput::make('pph22_amount')
                                    ->label('PPh 22 Impor')
                                    ->indonesianMoney()
                                    ->numeric()
                                    ->default(0)
                                    ->disabled(fn ($get) => !$get('is_import_payment'))
                                    ->dehydrated()
                                    ->helperText('Opsional: Pajak PPh 22 yang dibayarkan saat impor'),
                                TextInput::make('bea_masuk_amount')
                                    ->label('Bea Masuk')
                                    ->indonesianMoney()
                                    ->numeric()
                                    ->default(0)
                                    ->disabled(fn ($get) => !$get('is_import_payment'))
                                    ->dehydrated()
                                    ->helperText('Opsional: biaya Bea Masuk yang dibayarkan di bea cukai'),
                            ]),

                        // Hidden fields for backward compatibility
                        Hidden::make('invoice_id'),
                        Hidden::make('status')->default('Draft'),
                        Hidden::make('payment_adjustment')->default(0),
                        Hidden::make('diskon')->default(0),
                        
                        // Wire model fields for JavaScript communication (dehydrated for saving)
                        Hidden::make('selected_invoices')
                            ->reactive()
                            ->dehydrated(true),
                        Hidden::make('invoice_receipts')
                            ->reactive()
                            ->dehydrated(true),

                        // Keep repeater for compatibility but make it hidden since we use table selection
                        Section::make('Detail Payment Items (Legacy)')
                            ->collapsed()
                            ->visible(false) // Hide this section as we use the table selection instead
                            ->schema([
                                Repeater::make('vendorPaymentDetail')
                                    ->label('Payment Detail')
                                    ->relationship()
                                    ->addAction(function (Action $action) {
                                        return $action->color('primary')
                                            ->icon('heroicon-o-plus-circle');
                                    })
                                    ->columnSpanFull()
                                    ->mutateRelationshipDataBeforeCreateUsing(function (array $data) {
                                        return $data;
                                    })
                                    ->addActionLabel('Tambah Pembayaran')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('amount')
                                            ->label('Pembayaran')
                                            ->indonesianMoney()
                                            ->reactive()
                                            ->validationMessages([
                                                'numeric' => 'Pembayaran tidak valid !'
                                            ])
                                            ->afterStateUpdated(function ($get, $set, $state) {
                                                if ($get('method') == 'Deposit') {
                                                    $deposit = Deposit::where('from_model_type', 'App\Models\Supplier')
                                                        ->where('from_model_id', $get('../../supplier_id'))->where('status', 'active')->first();
                                                    if (!$deposit) {
                                                        HelperController::sendNotification(isSuccess: false, title: 'Information', message: "Deposit tidak tersedia pada supplier ini");
                                                        $set('method', null);
                                                    } else {
                                                        if ($get('amount') > $deposit->remaining_amount) {
                                                            HelperController::sendNotification(isSuccess: false, title: 'Information', message: "Saldo deposit tidak cukup");
                                                            $set('amount', 0);
                                                        }
                                                    }
                                                }

                                                // Validate against total payment
                                                $totalPayment = $get('../../total_payment') ?? 0;
                                                if ($state > $totalPayment) {
                                                    HelperController::sendNotification(isSuccess: false, title: 'Information', message: "Pembayaran melebihi total pembayaran");
                                                    $set('amount', 0);
                                                }
                                            })
                                            ->indonesianMoney()
                                            ->default(0),

                                        Select::make('coa_id')
                                            ->label('COA')
                                            ->preload()
                                            ->searchable(['code', 'name'])
                                            ->options(function () {
                                                return ChartOfAccount::all()->mapWithKeys(function ($coa) {
                                                    return [$coa->id => "({$coa->code}) {$coa->name}"];
                                                });
                                            })
                                            ->validationMessages([
                                                'required' => 'COA belum dipilih'
                                            ])
                                            ->required(),

                                        DatePicker::make('payment_date')
                                            ->label('Tanggal Pembayaran')
                                            ->required()
                                            ->validationMessages([
                                                'required' => 'Tanggal pembayaran tidak boleh kosong'
                                            ]),

                                        Radio::make('method')
                                            ->inline()
                                            ->label("Payment Method")
                                            ->required()
                                            ->reactive()
                                            ->validationMessages([
                                                'required' => 'Payment method belum dipilih'
                                            ])
                                            ->afterStateUpdated(function ($set, $get, $state) {
                                                if ($state == 'Deposit') {
                                                    $deposit = Deposit::where('from_model_type', 'App\Models\Supplier')
                                                        ->where('from_model_id', $get('../../supplier_id'))->where('status', 'active')->first();
                                                    if (!$deposit) {
                                                        HelperController::sendNotification(isSuccess: false, title: 'Information', message: "Deposit tidak tersedia pada supplier ini");
                                                        $set('method', null);
                                                    } else {
                                                        if ($get('amount') > $deposit->remaining_amount) {
                                                            HelperController::sendNotification(isSuccess: false, title: 'Information', message: "Saldo deposit tidak cukup");
                                                            $set('amount', 0);
                                                        }
                                                    }
                                                }
                                            })
                                            ->helperText(function ($get) {
                                                if ($get('method') == 'Deposit') {
                                                    $deposit = Deposit::where('from_model_type', 'App\Models\Supplier')
                                                        ->where('from_model_id', $get('../../supplier_id'))->where('status', 'active')->first();
                                                    if ($deposit) {
                                                        return "Saldo : Rp." . number_format($deposit->remaining_amount, 0, ',', '.');
                                                    }
                                                }
                                            })
                                            ->options([
                                                'Cash' => 'Cash',
                                                'Bank Transfer' => 'Bank Transfer',
                                                'Credit' => 'Credit',
                                                'Deposit' => 'Deposit'
                                            ]),
                                    ])
                            ]),
                            
                        // JavaScript Component for vendor payment calculation
                        View::make('components.vendor-payment-javascript-init'),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('supplier')
                    ->label('Supplier')
                    ->formatStateUsing(function ($state) {
                        return "({$state->code}) {$state->name}";
                    })
                    ->searchable(query: function (Builder $query, $search) {
                        $query->whereHas('supplier', function ($query) use ($search) {
                            $query->where('code', 'LIKE', '%' . $search . '%')
                                ->orWhere('name', 'LIKE', '%' . $search . '%');
                        });
                    }),

                TextColumn::make('selected_invoices')
                    ->label('Invoices')
                    ->formatStateUsing(function ($state, $record) {
                        if (!$state || empty($state)) {
                            // Fallback to single invoice for backward compatibility
                            return $record->invoice ? $record->invoice->invoice_number : '-';
                        }
                        
                        // Handle both JSON string and array formats
                        $invoiceIds = is_array($state) ? $state : json_decode($state, true);
                        
                        if (!is_array($invoiceIds) || empty($invoiceIds)) {
                            return $record->invoice ? $record->invoice->invoice_number : '-';
                        }
                        
                        $invoices = Invoice::whereIn('id', $invoiceIds)->pluck('invoice_number')->toArray();
                        return count($invoices) > 0 ? implode(', ', $invoices) : '-';
                    })
                    ->searchable(query: function (Builder $query, $search) {
                        $query->where(function ($query) use ($search) {
                            // Search in invoice_id for backward compatibility
                            $query->whereHas('invoice', function ($q) use ($search) {
                                $q->where('invoice_number', 'LIKE', '%' . $search . '%');
                            })
                            // Search in selected_invoices JSON
                            ->orWhereHas('invoice', function ($q) use ($search) {
                                $invoiceIds = Invoice::where('invoice_number', 'LIKE', '%' . $search . '%')->pluck('id');
                                foreach ($invoiceIds as $id) {
                                    $q->orWhereJsonContains('selected_invoices', $id);
                                }
                            });
                        });
                    }),

                TextColumn::make('payment_date')
                    ->label('Tanggal Bayar')
                    ->date()
                    ->sortable(),

                IconColumn::make('is_import_payment')
                    ->label('Impor?')
                    ->boolean()
                    ->tooltip('Menandakan pembayaran ini mencakup pajak impor')
                    ->toggleable(),

                TextColumn::make('ppn_import_amount')
                    ->label('PPN Impor')
                    ->money('IDR')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visible(fn ($record) => $record && (float) $record->ppn_import_amount > 0),

                TextColumn::make('pph22_amount')
                    ->label('PPh 22 Impor')
                    ->money('IDR')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visible(fn ($record) => $record && (float) $record->pph22_amount > 0),

                TextColumn::make('bea_masuk_amount')
                    ->label('Bea Masuk')
                    ->money('IDR')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->visible(fn ($record) => $record && (float) $record->bea_masuk_amount > 0),

                TextColumn::make('total_payment')
                    ->label('Total Payment')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('payment_count')
                    ->label('Invoice Count')
                    ->getStateUsing(function ($record) {
                        return $record->vendorPaymentDetail()->count() . ' invoice';
                    })
                    ->badge()
                    ->color('info'),

                TextColumn::make('payment_method')
                    ->label('Method')
                    ->formatStateUsing(function ($state) {
                        return $state ?? 'Cash';
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Cash' => 'success',
                        'Bank Transfer' => 'info',
                        'Credit' => 'warning',
                        'Deposit' => 'primary',
                        default => 'gray',
                    }),

                TextColumn::make('ap_status')
                    ->label('AP Status')
                    ->getStateUsing(function ($record) {
                        $invoiceIds = $record->selected_invoices ?? [$record->invoice_id];

                        // Normalize selected_invoices which may be stored as JSON string, CSV string, single id, or array
                        if (is_string($invoiceIds)) {
                            $decoded = json_decode($invoiceIds, true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                $invoiceIds = $decoded;
                            } else {
                                $trim = trim($invoiceIds);
                                if ($trim === '') {
                                    $invoiceIds = [];
                                } elseif (str_contains($trim, ',')) {
                                    $invoiceIds = array_filter(array_map('trim', explode(',', $trim)));
                                } elseif (is_numeric($trim)) {
                                    $invoiceIds = [(int) $trim];
                                } else {
                                    $invoiceIds = [];
                                }
                            }
                        }

                        if (!is_array($invoiceIds)) {
                            $invoiceIds = $invoiceIds ? [$invoiceIds] : [];
                        }

                        if (empty($invoiceIds)) return 'No Invoices';

                        $totalRemaining = 0;
                        $allPaid = true;
                        $hasData = false;

                        foreach ($invoiceIds as $invoiceId) {
                            if ($invoiceId) {
                                $ap = \App\Models\AccountPayable::where('invoice_id', $invoiceId)->first();
                                if ($ap) {
                                    $hasData = true;
                                    $totalRemaining += $ap->remaining;
                                    if ($ap->remaining > 0) {
                                        $allPaid = false;
                                    }
                                }
                            }
                        }
                        
                        if (!$hasData) {
                            return 'No AP Data';
                        }
                        
                        if ($allPaid) {
                            return 'Fully Paid';
                        } else {
                            return 'Rp ' . number_format($totalRemaining, 0, ',', '.') . ' remaining';
                        }
                    })
                    ->badge()
                    ->color(function ($state) {
                        if (str_contains($state, 'Fully Paid')) {
                            return 'success';
                        } elseif (str_contains($state, 'remaining')) {
                            return 'warning';
                        }
                        return 'gray';
                    }),

                TextColumn::make('ntpn')
                    ->label('NTPN')
                    ->searchable()
                    ->toggleable()
                    ->copyable()
                    ->placeholder('Not set'),

                TextColumn::make('coa.name')
                    ->label('COA')
                    ->formatStateUsing(function ($state, $record) {
                        $coa = $record->coa;
                        return $coa ? "({$coa->code}) {$coa->name}" : '-';
                    })
                    ->toggleable()
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'secondary' => 'Draft',
                        'warning' => 'Partial', 
                        'success' => 'Paid',
                    ]),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                ActionGroup::make([
                    ViewAction::make()
                        ->color('primary'),
                    EditAction::make()
                        ->color('success'),
                    DeleteAction::make(),
                ])
            ], position: ActionsPosition::BeforeColumns)
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                InfoSection::make('Informasi Vendor Payment')
                    ->schema([
                        TextEntry::make('supplier.name')
                            ->label('Supplier')
                            ->formatStateUsing(function ($state, $record) {
                                $supplier = $record->supplier;
                                return $supplier ? "({$supplier->code}) {$supplier->name}" : '-';
                            })
                            ->weight('bold')
                            ->icon('heroicon-o-building-office'),
                        TextEntry::make('payment_date')
                            ->label('Tanggal Pembayaran')
                            ->date()
                            ->icon('heroicon-o-calendar'),
                        TextEntry::make('total_payment')
                            ->label('Total Pembayaran')
                            ->money('IDR')
                            ->weight('bold')
                            ->color('success')
                            ->icon('heroicon-o-banknotes'),
                        TextEntry::make('is_import_payment')
                            ->label('Termasuk Pajak Impor?')
                            ->formatStateUsing(fn ($state) => $state ? 'Ya' : 'Tidak')
                            ->badge()
                            ->color(fn ($state) => $state ? 'info' : 'gray')
                            ->icon('heroicon-o-globe-alt'),
                        TextEntry::make('ppn_import_amount')
                            ->label('PPN Impor Dibayar')
                            ->money('IDR')
                            ->visible(fn ($record) => (float) $record->ppn_import_amount > 0)
                            ->icon('heroicon-o-receipt-refund'),
                        TextEntry::make('pph22_amount')
                            ->label('PPh 22 Impor')
                            ->money('IDR')
                            ->visible(fn ($record) => (float) $record->pph22_amount > 0)
                            ->icon('heroicon-o-scale'),
                        TextEntry::make('bea_masuk_amount')
                            ->label('Bea Masuk')
                            ->money('IDR')
                            ->visible(fn ($record) => (float) $record->bea_masuk_amount > 0)
                            ->icon('heroicon-o-truck'),
                        TextEntry::make('payment_adjustment')
                            ->label('Penyesuaian')
                            ->money('IDR')
                            ->placeholder('Tidak ada penyesuaian')
                            ->visible(fn ($record) => $record->payment_adjustment != 0),
                        TextEntry::make('diskon')
                            ->label('Diskon')
                            ->money('IDR')
                            ->placeholder('Tidak ada diskon')
                            ->visible(fn ($record) => $record->diskon != 0),
                        TextEntry::make('net_payment')
                            ->label('Pembayaran Bersih')
                            ->formatStateUsing(function ($state, $record) {
                                $net = $record->total_payment - ($record->payment_adjustment ?? 0) - ($record->diskon ?? 0);
                                return 'Rp ' . number_format($net, 0, ',', '.');
                            })
                            ->weight('bold')
                            ->color('primary'),
                        TextEntry::make('payment_method')
                            ->label('Metode Pembayaran')
                            ->formatStateUsing(function ($state) {
                                return $state ?? 'Cash';
                            })
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'Cash' => 'success',
                                'Bank Transfer' => 'info',
                                'Credit' => 'warning', 
                                'Deposit' => 'primary',
                                default => 'gray',
                            }),
                        TextEntry::make('ntpn')
                            ->label('NTPN')
                            ->placeholder('Tidak diisi')
                            ->copyable()
                            ->icon('heroicon-o-document-text'),
                        TextEntry::make('coa.name')
                            ->label('Chart of Account')
                            ->formatStateUsing(function ($state, $record) {
                                $coa = $record->coa;
                                return $coa ? "({$coa->code}) {$coa->name}" : 'Tidak diset';
                            })
                            ->icon('heroicon-o-chart-bar'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'Draft' => 'gray',
                                'Partial' => 'warning', 
                                'Paid' => 'success',
                                default => 'gray',
                            }),
                        TextEntry::make('invoice_count')
                            ->label('Jumlah Invoice')
                            ->formatStateUsing(function ($state, $record) {
                                $count = $record->vendorPaymentDetail->count();
                                return $count . ' invoice';
                            })
                            ->badge()
                            ->color('info'),
                        TextEntry::make('created_at')
                            ->label('Dibuat Pada')
                            ->dateTime()
                            ->since()
                            ->icon('heroicon-o-clock'),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->columnSpanFull()
                            ->placeholder('Tidak ada catatan')
                            ->markdown(),
                    ])
                    ->columns(3),

                InfoSection::make('Invoice yang Dibayar')
                    ->schema([
                        TextEntry::make('selected_invoices_detail')
                            ->label('')
                            ->formatStateUsing(function ($state, $record) {
                                // Handle both JSON string and array formats for selected_invoices
                                $selectedInvoices = $record->selected_invoices;
                                if (is_string($selectedInvoices)) {
                                    $selectedInvoices = json_decode($selectedInvoices, true);
                                }
                                
                                $invoiceIds = $selectedInvoices ?? [$record->invoice_id];
                                if (empty($invoiceIds) || !is_array($invoiceIds)) {
                                    return 'Tidak ada invoice tercatat';
                                }
                                
                                $html = '<div class="space-y-4">';
                                
                                foreach ($invoiceIds as $invoiceId) {
                                    $invoice = \App\Models\Invoice::find($invoiceId);
                                    if ($invoice) {
                                        $ap = \App\Models\AccountPayable::where('invoice_id', $invoiceId)->first();
                                        $paymentDetail = $record->vendorPaymentDetail->where('invoice_id', $invoiceId)->first();
                                        
                                        if ($ap) {
                                            $percentage = $ap->total > 0 ? ($ap->paid / $ap->total) * 100 : 0;
                                            $statusColor = $ap->status === 'Lunas' ? 'bg-green-100 text-green-800 border-green-200' : 'bg-yellow-100 text-yellow-800 border-yellow-200';
                                            $progressWidth = min(100, $percentage);
                                            $progressColor = $percentage >= 100 ? 'bg-green-500' : ($percentage >= 50 ? 'bg-yellow-500' : 'bg-red-500');
                                            
                                            $html .= '<div class="border rounded-lg p-4 ' . $statusColor . '">';
                                            $html .= '<div class="flex justify-between items-center mb-3">';
                                            $html .= '<h4 class="font-bold text-lg">' . $invoice->invoice_number . '</h4>';
                                            $html .= '<span class="px-3 py-1 text-sm font-semibold rounded-full">' . $ap->status . '</span>';
                                            $html .= '</div>';
                                            
                                            $html .= '<div class="grid grid-cols-2 gap-4 text-sm mb-4">';
                                            $html .= '<div>';
                                            $html .= '<span class="text-gray-600 block">Total Invoice:</span>';
                                            $html .= '<span class="font-bold text-lg">Rp ' . number_format($ap->total, 0, ',', '.') . '</span>';
                                            $html .= '</div>';
                                            $html .= '<div>';
                                            $html .= '<span class="text-gray-600 block">Dibayar di Payment Ini:</span>';
                                            $html .= '<span class="font-bold text-lg text-blue-600">Rp ' . number_format($paymentDetail ? $paymentDetail->amount : 0, 0, ',', '.') . '</span>';
                                            $html .= '</div>';
                                            $html .= '<div>';
                                            $html .= '<span class="text-gray-600 block">Total Sudah Dibayar:</span>';
                                            $html .= '<span class="font-bold text-lg text-green-600">Rp ' . number_format($ap->paid, 0, ',', '.') . '</span>';
                                            $html .= '</div>';
                                            $html .= '<div>';
                                            $html .= '<span class="text-gray-600 block">Sisa Pembayaran:</span>';
                                            $html .= '<span class="font-bold text-lg text-red-600">Rp ' . number_format($ap->remaining, 0, ',', '.') . '</span>';
                                            $html .= '</div>';
                                            $html .= '</div>';
                                            
                                            $html .= '<div class="mb-2">';
                                            $html .= '<div class="flex justify-between text-sm mb-1">';
                                            $html .= '<span>Progress Pembayaran</span>';
                                            $html .= '<span class="font-semibold">' . number_format($percentage, 1) . '%</span>';
                                            $html .= '</div>';
                                            $html .= '<div class="w-full bg-gray-200 rounded-full h-3">';
                                            $html .= '<div class="' . $progressColor . ' h-3 rounded-full transition-all duration-300" style="width: ' . $progressWidth . '%"></div>';
                                            $html .= '</div>';
                                            $html .= '</div>';
                                            $html .= '</div>';
                                        }
                                    }
                                }
                                
                                $html .= '</div>';
                                return new \Illuminate\Support\HtmlString($html);
                            })
                            ->columnSpanFull()
                            ->html(),
                    ])
                    ->visible(fn ($record) => !empty($record->selected_invoices) || $record->invoice_id),

                InfoSection::make('Detail Pembayaran per Invoice')
                    ->schema([
                        RepeatableEntry::make('vendorPaymentDetail')
                            ->label('')
                            ->schema([
                                TextEntry::make('invoice.invoice_number')
                                    ->label('No. Invoice')
                                    ->weight('bold')
                                    ->color('primary'),
                                TextEntry::make('amount')
                                    ->label('Jumlah Pembayaran')
                                    ->money('IDR')
                                    ->weight('bold')
                                    ->color('success'),
                                TextEntry::make('invoice_remaining')
                                    ->label('Sisa Setelah Bayar')
                                    ->formatStateUsing(function ($state, $record) {
                                        $ap = \App\Models\AccountPayable::where('invoice_id', $record->invoice_id)->first();
                                        return $ap ? 'Rp ' . number_format($ap->remaining, 0, ',', '.') : '-';
                                    })
                                    ->badge()
                                    ->color(function ($state, $record) {
                                        $ap = \App\Models\AccountPayable::where('invoice_id', $record->invoice_id)->first();
                                        return $ap && $ap->remaining <= 0 ? 'success' : 'warning';
                                    }),
                                TextEntry::make('payment_percentage')
                                    ->label('Progress Pembayaran')
                                    ->formatStateUsing(function ($state, $record) {
                                        $ap = \App\Models\AccountPayable::where('invoice_id', $record->invoice_id)->first();
                                        if ($ap && $ap->total > 0) {
                                            $percentage = ($ap->paid / $ap->total) * 100;
                                            return number_format($percentage, 1) . '%';
                                        }
                                        return '0%';
                                    })
                                    ->badge()
                                    ->color(function ($state, $record) {
                                        $ap = \App\Models\AccountPayable::where('invoice_id', $record->invoice_id)->first();
                                        if ($ap && $ap->total > 0) {
                                            $percentage = ($ap->paid / $ap->total) * 100;
                                            if ($percentage >= 100) return 'success';
                                            if ($percentage >= 50) return 'warning';
                                            return 'danger';
                                        }
                                        return 'gray';
                                    }),
                                TextEntry::make('notes')
                                    ->label('Catatan')
                                    ->placeholder('Tidak ada catatan')
                                    ->limit(50),
                                TextEntry::make('method')
                                    ->label('Metode')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'Cash' => 'success',
                                        'Bank Transfer' => 'info', 
                                        'Credit' => 'warning',
                                        'Deposit' => 'primary',
                                        default => 'gray',
                                    }),
                                TextEntry::make('payment_date')
                                    ->label('Tanggal')
                                    ->date(),
                                TextEntry::make('coa.name')
                                    ->label('COA')
                                    ->formatStateUsing(function ($state, $record) {
                                        $coa = $record->coa;
                                        return $coa ? "({$coa->code}) {$coa->name}" : '-';
                                    })
                                    ->limit(30),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record) => $record->vendorPaymentDetail->count() > 0),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVendorPayments::route('/'),
            'create' => Pages\CreateVendorPayment::route('/create'),
            'view' => Pages\ViewVendorPayment::route('/{record}'),
            'edit' => Pages\EditVendorPayment::route('/{record}/edit'),
        ];
    }
}
