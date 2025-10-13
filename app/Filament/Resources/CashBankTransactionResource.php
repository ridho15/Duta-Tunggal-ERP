<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CashBankTransactionResource\Pages;
use App\Models\CashBankTransaction;
use App\Models\ChartOfAccount;
use App\Services\CashBankService;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CashBankTransactionResource extends Resource
{
    protected static ?string $model = CashBankTransaction::class;
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationGroup = 'Finance';
    protected static ?string $modelLabel = 'Kas & Bank';
    protected static ?int $navigationSort = 15;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Fieldset::make('Form')
                ->schema([
                    Grid::make(12)->schema([
                        TextInput::make('number')
                            ->label('No Bukti')
                            ->helperText('Otomatis terisi, bisa diubah manual jika diperlukan')
                            ->unique(ignoreRecord: true)
                            ->columnSpan(3)
                            ->default(fn() => app(CashBankService::class)->generateNumber('CB')),
                        DatePicker::make('date')->label('Tanggal')->required()->default(now())->columnSpan(3),
                        Select::make('type')->label('Tipe')->options([
                            'cash_in' => 'Kas Masuk',
                            'cash_out' => 'Kas Keluar',
                            'bank_in' => 'Bank Masuk',
                            'bank_out' => 'Bank Keluar',
                        ])->required()->columnSpan(3),
                        TextInput::make('amount')->numeric()->minValue(0.01)->required()->prefix('Rp')->columnSpan(3),
                        Select::make('account_coa_id')->label('Kas/Bank (COA)')->searchable()
                            ->options(fn() => ChartOfAccount::where(function ($q) {
                                $q->where('code', 'like', '1111%')
                                    ->orWhere('code', 'like', '1112%');
                            })->orderBy('code')->get()->mapWithKeys(fn($coa) => [$coa->id => $coa->code . ' - ' . $coa->name]))
                            ->required()->columnSpan(6),
                        Select::make('offset_coa_id')->label('Rincian Pembayaran (COA)')->searchable()
                            ->options(fn() => ChartOfAccount::where(function ($q) {
                                $q->whereNot('code', 'like', '1111%')
                                    ->whereNot('code', 'like', '1112%');
                            })->orderBy('code')->get()->mapWithKeys(fn($coa) => [$coa->id => $coa->code . ' - ' . $coa->name]))
                            ->required()->columnSpan(6)
                            ->rule('different:account_coa_id'),
                        TextInput::make('counterparty')->label('Pihak Terkait')->columnSpan(4),
                        Textarea::make('description')->label('Keterangan')->columnSpan(8),
                        FileUpload::make('attachment_path')->label('Lampiran')->directory('cashbank')->columnSpan(12),
                    ]),
                ])
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label('No.'),
                TextColumn::make('date')->date('d/m/Y')->label('Tanggal'),
                TextColumn::make('type')->badge()->label('Tipe'),
                TextColumn::make('accountCoa.code')->label('Akun Kas/Bank')->formatStateUsing(fn ($state, $record) => $record->accountCoa->code . ' - ' . $record->accountCoa->name),
                TextColumn::make('offsetCoa.code')->label('Lawan Akun')->formatStateUsing(fn ($state, $record) => $record->offsetCoa->code . ' - ' . $record->offsetCoa->name),
                TextColumn::make('amount')->money('IDR')->label('Jumlah'),
            ])
            ->filters([])
            ->actions([
                EditAction::make(),
                Action::make('view_reconciliation')->label('Lihat Rekonsiliasi Bank')->icon('heroicon-o-eye')
                    ->url(fn ($record) => '/bank-reconciliations?tableFilters[coa_id][value]=' . ($record->accountCoa && str_starts_with($record->accountCoa->code, '111') ? $record->accountCoa->id : ''))
                    ->visible(fn ($record) => $record->status === 'posted' && $record->accountCoa && str_starts_with($record->accountCoa->code, '111')),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCashBankTransactions::route('/'),
            'create' => Pages\CreateCashBankTransaction::route('/create'),
            'edit' => Pages\EditCashBankTransaction::route('/{record}/edit'),
        ];
    }
}
