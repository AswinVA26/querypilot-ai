<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dashboard extends Model
{
    protected $fillable = ['workspace_id', 'name'];
    public function workspace(): BelongsTo { return $this->belongsTo(Workspace::class); }
    public function widgets(): HasMany { return $this->hasMany(DashboardWidget::class); }
}
