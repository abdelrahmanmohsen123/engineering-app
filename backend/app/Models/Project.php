<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use BelongsToCompany;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'area_sqm' => 'decimal:2',
            'original_contract_value' => 'decimal:2',
            'approved_change_orders_value' => 'decimal:2',
            'estimated_cost' => 'decimal:2',
            'budget' => 'decimal:2',
            'estimated_cost_to_complete' => 'decimal:2',
            'completion_percentage' => 'decimal:2',
            'is_public_portfolio' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function projectManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_manager_id');
    }

    public function siteEngineer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'site_engineer_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function changeOrders(): HasMany
    {
        return $this->hasMany(ChangeOrder::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(ProjectStage::class)->orderBy('sort_order');
    }

    public function boqItems(): HasMany
    {
        return $this->hasMany(BoqItem::class);
    }

    public function dailyReports(): HasMany
    {
        return $this->hasMany(DailySiteReport::class)->latest('report_date');
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProjectMedia::class)->latest();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function materialMovements(): HasMany
    {
        return $this->hasMany(MaterialMovement::class);
    }

    public function workerTimesheets(): HasMany
    {
        return $this->hasMany(WorkerTimesheet::class);
    }

    public function subcontractorClaims(): HasMany
    {
        return $this->hasMany(SubcontractorClaim::class);
    }

    public function recalculateCompletionFromStages(): void
    {
        $stages = $this->stages()->get();
        if ($stages->isEmpty()) {
            return;
        }
        $totalWeight = (float) $stages->sum('weight');
        if ($totalWeight <= 0) {
            return;
        }
        $weighted = $stages->reduce(fn ($carry, $s) => $carry + ((float) $s->weight * (float) $s->completion_percentage), 0.0);
        $this->update(['completion_percentage' => round($weighted / $totalWeight, 2)]);
    }
}
