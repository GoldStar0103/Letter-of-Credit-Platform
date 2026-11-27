<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ValorHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['carta_id', 'campo', 'valor_antigo', 'valor_novo', 'changed_by', 'origem'];

    public function carta(): BelongsTo
    {
        return $this->belongsTo(Carta::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
