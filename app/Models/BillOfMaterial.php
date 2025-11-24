<?php

namespace App\Models;

use App\Traits\LogsGlobalActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BillOfMaterial extends Model
{
    use SoftDeletes, HasFactory, LogsGlobalActivity;
    protected $table = 'bill_of_materials';
    protected $fillable = [
        'cabang_id',
        'product_id',
        'quantity',
        'code',
        'nama_bom',
        'note',
        'is_active',
        'uom_id',
        'labor_cost',
        'overhead_cost',
        'total_cost',
    ];

    protected $casts = [
        'labor_cost' => 'decimal:2',
        'overhead_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::deleting(function ($bom) {
            // Cascade soft delete to items
            $bom->items()->delete();
        });
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'cabang_id')->withDefault();
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id')->withDefault();
    }

    public function uom()
    {
        return $this->belongsTo(UnitOfMeasure::class, 'uom_id')->withDefault();
    }

    public function items()
    {
        return $this->hasMany(BillOfMaterialItem::class, 'bill_of_material_id');
    }

    /**
     * Calculate total cost of BOM (Material + Labor + Overhead)
     */
    public function calculateTotalCost(): float
    {
        $materialCost = $this->items()
            ->with('product')
            ->get()
            ->sum(function ($item) {
                return (float) $item->quantity * (float) ($item->product->cost_price ?? 0);
            });

        return $materialCost + $this->labor_cost + $this->overhead_cost;
    }

    /**
     * Update the total_cost field
     */
    public function updateTotalCost(): void
    {
        $this->total_cost = $this->calculateTotalCost();
        $this->save();
    }
}
