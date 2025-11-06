<?php

namespace App\Models;

use App\Traits\LogsGlobalActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashBankTransaction extends Model
{
    use SoftDeletes, HasFactory, LogsGlobalActivity;

    protected $fillable = [
        'number', 'date', 'type', 'account_coa_id', 'offset_coa_id', 'amount', 'counterparty', 'description', 'attachment_path',
        'cabang_id', 'department_id', 'project_id', 'cash_bank_account_id'
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function accountCoa()
    {
        return $this->belongsTo(ChartOfAccount::class, 'account_coa_id');
    }

    public function offsetCoa()
    {
        return $this->belongsTo(ChartOfAccount::class, 'offset_coa_id');
    }

    public function transactionDetails()
    {
        return $this->hasMany(CashBankTransactionDetail::class);
    }
}
