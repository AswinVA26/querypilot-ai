<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workspace extends Model
{
    protected $fillable = ['user_id', 'name'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function queries(): HasMany { return $this->hasMany(GeneratedQuery::class); }
    public function dashboards(): HasMany { return $this->hasMany(Dashboard::class); }
}
