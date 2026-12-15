<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardWidget extends Model
{
    protected $fillable = ['dashboard_id', 'title', 'chart_type', 'config'];
    protected $casts = ['config' => 'array'];
    public function dashboard(): BelongsTo { return $this->belongsTo(Dashboard::class); }
}
