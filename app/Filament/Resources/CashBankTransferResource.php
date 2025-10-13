<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CashBankTransferResource\Pages;
use App\Models\CashBankTransfer;
use App\Models\ChartOfAccount;
use App\Services\CashBankService;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CashBankTransferResource extends Resource
{
    protected static ?string $model = CashBankTransfer::class;
    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';
    protected static ?string $navigationGroup = 'Finance';
    protected static ?string $modelLabel = 'Transfer Kas/Bank';
    protected static ?int $navigationSort = 16;

    public static function shouldRegisterNavigation(): bool
    {
        return true;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Grid::make(12)->schema([
                TextInput::make('number')->label('Nomor')
                    ->helperText('Auto-generate bila dikosongkan')
                    ->dehydrated()
                    ->columnSpan(3)
                    ->default(fn () => app(CashBankService::class)->generateTransferNumber()),
                DatePicker::make('date')->label('Tanggal')->required()->columnSpan(3),
                TextInput::make('amount')->numeric()->minValue(0.01)->required()->prefix('Rp')->columnSpan(3),
                TextInput::make('other_costs')->label('Biaya Lainnya')->numeric()->minValue(0)->default(0)->prefix('Rp')->columnSpan(3),
                TextInput::make('reference')->label('Referensi')->columnSpan(3),

                Select::make('from_coa_id')->label('Dari Kas/Bank (COA)')
                    ->options(fn () => ChartOfAccount::where(function ($q) {
                        $q->where('code', 'like', '1111%')->orWhere('code', 'like', '1112%');
                    })->orderBy('code')->get()->mapWithKeys(fn ($coa) => [$coa->id => $coa->code . ' - ' . $coa->name]))
                    ->searchable()->required()->columnSpan(6),
                Select::make('to_coa_id')->label('Ke Kas/Bank (COA)')
                    ->options(fn () => ChartOfAccount::where(function ($q) {
                        $q->where('code', 'like', '1111%')->orWhere('code', 'like', '1112%');
                    })->orderBy('code')->get()->mapWithKeys(fn ($coa) => [$coa->id => $coa->code . ' - ' . $coa->name]))
                    ->searchable()->required()->columnSpan(6)
                    ->rule('different:from_coa_id'),
                Textarea::make('description')->label('Keterangan')->columnSpan(12),
                FileUpload::make('attachment_path')->label('Lampiran')->directory('cashbank')->columnSpan(12),
            ])
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label('No.'),
                TextColumn::make('date')->date('d/m/Y')->label('Tanggal'),
                TextColumn::make('fromCoa.code')->label('Dari'),
                TextColumn::make('toCoa.code')->label('Ke'),
                TextColumn::make('amount')->money('IDR')->label('Jumlah'),
                BadgeColumn::make('status')->label('Status')
                    ->colors(['secondary' => 'draft', 'success' => 'posted', 'info' => 'reconciled']),
            ])
            ->actions([
                EditAction::make(),
                Action::make('post')->label('Posting Jurnal')->action(function ($record) {
                    app(CashBankService::class)->postTransfer($record);
                })->visible(fn ($record) => $record->status === 'draft')
                    ->requiresConfirmation()
                    ->color('success')
                    ->icon('heroicon-o-check')
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCashBankTransfers::route('/'),
            'create' => Pages\CreateCashBankTransfer::route('/create'),
            'edit' => Pages\EditCashBankTransfer::route('/{record}/edit'),
        ];
    }
}
