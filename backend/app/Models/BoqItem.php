<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoqItem extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
            'quantity' => 'decimal:4',
            'estimated_unit_cost' => 'decimal:2',
            'unit_sell_price' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'total_sell' => 'decimal:2',
            'expected_margin_pct' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(ProjectStage::class, 'stage_id');
    }
}
