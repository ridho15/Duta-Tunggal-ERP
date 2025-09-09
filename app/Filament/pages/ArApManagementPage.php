<?php

namespace App\Filament\pages;

use App\Models\AccountPayable;
use App\Models\AccountReceivable;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Facades\Artisan;

class ArApManagementPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-scale';

    protected static string $view = 'filament.pages.ar-ap-management-page';

    protected static ?string $navigationGroup = 'Finance';

    protected static ?string $navigationLabel = 'AR & AP Management';

    protected static ?int $navigationSort = 20;

    // Add this to make sure it's accessible
    protected static ?string $slug = 'ar-ap-management';
    
    // Make sure the page is always visible (remove any permission restrictions)
    public static function canAccess(): bool
    {
        return true;
    }
    
    // Add this to help with debugging
    public static function shouldRegisterNavigation(): bool
    {
        return true;
    }

    public string $activeTab = 'ar';

    public function mount(): void
    {
        $this->activeTab = request()->get('tab', 'ar');
    }

    public function table(Table $table): Table
    {
        $baseQuery = $this->activeTab === 'ar' 
            ? AccountReceivable::query() 
            : AccountPayable::query();

        return $table
            ->query($baseQuery->with([
                'invoice',
                $this->activeTab === 'ar' ? 'customer' : 'supplier'
            ]))
            ->columns($this->getTableColumns())
            ->defaultSort('created_at', 'desc')
            ->filters($this->getTableFilters())
            ->actions([
                Action::make('view_details')
                    ->label('View Payment')
                    ->icon('heroicon-m-eye')
                    ->color('primary')
                    ->size('sm')
                    ->button()
                    ->visible(function ($record) {
                        try {
                            if ($this->activeTab === 'ar') {
                                return \App\Models\CustomerReceipt::where('invoice_id', $record->invoice_id)->exists();
                            } else {
                                return \App\Models\VendorPayment::where('invoice_id', $record->invoice_id)->exists();
                            }
                        } catch (\Exception $e) {
                            return false;
                        }
                    })
                    ->url(function ($record) {
                        try {
                            if ($this->activeTab === 'ar') {
                                $customerReceipt = \App\Models\CustomerReceipt::where('invoice_id', $record->invoice_id)->first();
                                if ($customerReceipt) {
                                    return route("filament.admin.resources.customer-receipts.view", ['record' => $customerReceipt->id]);
                                }
                            } else {
                                $vendorPayment = \App\Models\VendorPayment::where('invoice_id', $record->invoice_id)->first();
                                if ($vendorPayment) {
                                    return route("filament.admin.resources.vendor-payments.view", ['record' => $vendorPayment->id]);
                                }
                            }
                            return '#';
                        } catch (\Exception $e) {
                            return '#';
                        }
                    })
                    ->openUrlInNewTab(),
                Action::make('edit_payment')
                    ->label('Edit Payment')
                    ->icon('heroicon-m-pencil-square')
                    ->color('warning')
                    ->size('sm')
                    ->button()
                    ->visible(function ($record) {
                        try {
                            if ($this->activeTab === 'ar') {
                                return \App\Models\CustomerReceipt::where('invoice_id', $record->invoice_id)->exists();
                            } else {
                                return \App\Models\VendorPayment::where('invoice_id', $record->invoice_id)->exists();
                            }
                        } catch (\Exception $e) {
                            return false;
                        }
                    })
                    ->url(function ($record) {
                        try {
                            if ($this->activeTab === 'ar') {
                                $customerReceipt = \App\Models\CustomerReceipt::where('invoice_id', $record->invoice_id)->first();
                                if ($customerReceipt) {
                                    return route("filament.admin.resources.customer-receipts.edit", ['record' => $customerReceipt->id]);
                                }
                            } else {
                                $vendorPayment = \App\Models\VendorPayment::where('invoice_id', $record->invoice_id)->first();
                                if ($vendorPayment) {
                                    return route("filament.admin.resources.vendor-payments.edit", ['record' => $vendorPayment->id]);
                                }
                            }
                            return '#';
                        } catch (\Exception $e) {
                            return '#';
                        }
                    }),
                Action::make('create_payment')
                    ->label('Create Payment')
                    ->icon('heroicon-m-plus')
                    ->color('success')
                    ->size('sm')
                    ->button()
                    ->visible(function ($record) {
                        try {
                            // Only show for unpaid invoices that don't have payment records yet
                            if ($record->status !== 'Belum Lunas') {
                                return false;
                            }
                            
                            if ($this->activeTab === 'ar') {
                                return !\App\Models\CustomerReceipt::where('invoice_id', $record->invoice_id)->exists();
                            } else {
                                return !\App\Models\VendorPayment::where('invoice_id', $record->invoice_id)->exists();
                            }
                        } catch (\Exception $e) {
                            return false;
                        }
                    })
                    ->url(function ($record) {
                        try {
                            if ($this->activeTab === 'ar') {
                                return route("filament.admin.resources.customer-receipts.create", [
                                    'invoice_id' => $record->invoice_id ?? null
                                ]);
                            } else {
                                return route("filament.admin.resources.vendor-payments.create", [
                                    'invoice_id' => $record->invoice_id ?? null
                                ]);
                            }
                        } catch (\Exception $e) {
                            return '#';
                        }
                    }),
                Action::make('add_payment')
                    ->label('Add Payment')
                    ->icon('heroicon-m-banknotes')
                    ->color('info')
                    ->size('sm')
                    ->button()
                    ->visible(function ($record) {
                        try {
                            // Show for unpaid invoices that already have payment records (for additional payments)
                            if ($record->status !== 'Belum Lunas') {
                                return false;
                            }
                            
                            if ($this->activeTab === 'ar') {
                                return \App\Models\CustomerReceipt::where('invoice_id', $record->invoice_id)->exists();
                            } else {
                                return \App\Models\VendorPayment::where('invoice_id', $record->invoice_id)->exists();
                            }
                        } catch (\Exception $e) {
                            return false;
                        }
                    })
                    ->url(function ($record) {
                        try {
                            if ($this->activeTab === 'ar') {
                                return route("filament.admin.resources.customer-receipts.create", [
                                    'invoice_id' => $record->invoice_id ?? null
                                ]);
                            } else {
                                return route("filament.admin.resources.vendor-payments.create", [
                                    'invoice_id' => $record->invoice_id ?? null
                                ]);
                            }
                        } catch (\Exception $e) {
                            return '#';
                        }
                    }),
            ])
            ->striped()
            ->paginated([25, 50, 100]);
    }

    protected function getTableColumns(): array
    {
        $entityColumn = $this->activeTab === 'ar' ? 'customer' : 'supplier';
        $entityLabel = $this->activeTab === 'ar' ? 'Customer' : 'Supplier';

        return [
            
                
            TextColumn::make('id')
                ->label('ID')
                ->searchable()
                ->sortable(),
                
            TextColumn::make('invoice.invoice_number')
                ->label('Invoice Number')
                ->searchable()
                ->sortable()
                ->copyable()
                ->icon('heroicon-m-document-text')
                ->color('primary'),
                
            TextColumn::make($entityColumn)
                ->label($entityLabel)
                ->formatStateUsing(function ($state) {
                    if ($state) {
                        return "({$state->code}) {$state->name}";
                    }
                    return '-';
                })
                ->searchable(['code', 'name'])
                ->sortable(),
            
            TextColumn::make('invoice.due_date')
                ->label('Due Date')
                ->date('d/m/Y')
                ->sortable()
                ->color(function ($state) {
                    if (!$state) return 'gray';
                    $dueDate = \Carbon\Carbon::parse($state);
                    $now = \Carbon\Carbon::now();
                    
                    if ($dueDate->isPast()) {
                        return 'danger'; // Red for overdue
                    } elseif ($dueDate->diffInDays($now) <= 7) {
                        return 'warning'; // Yellow for due soon
                    }
                    return 'success'; // Green for normal
                })
                ->icon(function ($state) {
                    if (!$state) return null;
                    $dueDate = \Carbon\Carbon::parse($state);
                    $now = \Carbon\Carbon::now();
                    
                    if ($dueDate->isPast()) {
                        return 'heroicon-m-exclamation-triangle';
                    } elseif ($dueDate->diffInDays($now) <= 7) {
                        return 'heroicon-m-clock';
                    }
                    return 'heroicon-m-calendar-days';
                }),
                
            TextColumn::make('total')
                ->label('Total')
                ->money('idr')
                ->sortable(),
                
            TextColumn::make('paid')
                ->label('Paid')
                ->money('idr')
                ->sortable()
                ->color('success'),
                
            TextColumn::make('remaining')
                ->label('Outstanding')
                ->money('idr')
                ->sortable()
                ->color(fn ($state) => $state > 0 ? 'warning' : 'success')
                ->weight('bold'),
                
            TextColumn::make('status')
                ->badge()
                ->color(function ($state) {
                    return match ($state) {
                        'Belum Lunas' => 'warning',
                        'Lunas' => 'success',
                        default => 'gray'
                    };
                }),
        ];
    }

    protected function getTableFilters(): array
    {
        return [
            Tables\Filters\SelectFilter::make('status')
                ->options([
                    'Belum Lunas' => 'Outstanding',
                    'Lunas' => 'Paid',
                ])
                ->multiple(),
        ];
    }

    public function getTitle(): string
    {
        $type = $this->activeTab === 'ar' ? 'Account Receivable' : 'Account Payable';
        return "{$type} Management";
    }
}
