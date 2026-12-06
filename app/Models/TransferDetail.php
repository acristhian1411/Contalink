<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransferDetail extends Model implements AuditableContract
{
    use HasFactory;
    use Auditable;
    use SoftDeletes;

    protected $fillable = [
        't_transfer_id',
        'product_id',
        'td_qty',
        'td_amount',
    ];

    protected $casts = [
        'td_qty' => 'float',
        'td_amount' => 'float',
    ];

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(Transfer::class, 't_transfer_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'product_id');
    }
}
