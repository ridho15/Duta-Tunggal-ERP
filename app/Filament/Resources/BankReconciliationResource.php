<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BankReconciliationResource\Pages;
use App\Models\BankReconciliation;
use App\Models\ChartOfAccount;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BankReconciliationResource extends Resource
{
    protected static ?string $model = BankReconciliation::class;
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Finance';
    protected static ?string $modelLabel = 'Rekonsiliasi Bank';
    protected static ?int $navigationSort = 17;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Grid::make(12)->schema([
                Forms\Components\Select::make('coa_id')->label('Akun Bank')
                    ->options(fn () => ChartOfAccount::where('code', 'like', '1112%')->pluck('name', 'id'))
                    ->searchable()->required()->columnSpan(6),
                Forms\Components\DatePicker::make('period_start')->label('Periode Dari')->required()->columnSpan(3),
                Forms\Components\DatePicker::make('period_end')->label('Sampai')->required()->columnSpan(3),
                Forms\Components\TextInput::make('statement_ending_balance')->numeric()->prefix('Rp')->label('Saldo Akhir Rekening Koran')->required()->columnSpan(4),
                Forms\Components\Textarea::make('notes')->label('Catatan')->columnSpan(8),
            ])
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('coa.code')->label('Akun Bank'),
                Tables\Columns\TextColumn::make('period_start')->date('d/m/Y')->label('Mulai'),
                Tables\Columns\TextColumn::make('period_end')->date('d/m/Y')->label('Selesai'),
                Tables\Columns\TextColumn::make('statement_ending_balance')->money('IDR')->label('Saldo Rek Koran'),
                Tables\Columns\BadgeColumn::make('status')->colors(['secondary' => 'open', 'success' => 'closed']),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBankReconciliations::route('/'),
            'create' => Pages\CreateBankReconciliation::route('/create'),
            'edit' => Pages\EditBankReconciliation::route('/{record}/edit'),
        ];
    }
}
