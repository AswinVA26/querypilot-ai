<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueryExecution extends Model
{
    protected $fillable = ['generated_query_id', 'duration_ms', 'row_count', 'status', 'error_message'];

    public function generatedQuery(): BelongsTo
    {
        return $this->belongsTo(GeneratedQuery::class, 'generated_query_id');
    }
}
