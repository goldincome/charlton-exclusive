<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TableImage extends Model
{
    protected $fillable = ['dining_table_id', 'path', 'alt_text', 'order'];

    protected $casts = ['order' => 'integer'];

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }
}
