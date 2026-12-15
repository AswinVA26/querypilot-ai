<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GeneratedQuery extends Model
{
    protected $fillable = [
        'workspace_id', 'user_id', 'question', 'sql_query', 'explanation',
        'status', 'result_preview', 'error_message',
    ];

    protected $casts = ['result_preview' => 'array'];

    public function workspace(): BelongsTo { return $this->belongsTo(Workspace::class); }
    public function executions(): HasMany { return $this->hasMany(QueryExecution::class); }
}
