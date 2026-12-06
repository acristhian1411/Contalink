<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transfer extends Model implements AuditableContract
{
    use HasFactory;
    use Auditable;
    use SoftDeletes;

    protected $fillable = [
        't_transfer_number',
        'origin_id',
        'destiny_id',
        't_transfer_date',
        'person_id',
        't_transfer_obs',
    ];

    protected $casts = [
        't_transfer_date' => 'date',
    ];

    /**
     * Deposito de origen (de donde sale el stock).
     */
    public function origin(): BelongsTo
    {
        return $this->belongsTo(Deposit::class, 'origin_id');
    }

    /**
     * Deposito de destino (adonde llega el stock).
     */
    public function destiny(): BelongsTo
    {
        return $this->belongsTo(Deposit::class, 'destiny_id');
    }

    /**
     * El funcionario que hizo la transferencia.
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Persons::class, 'person_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(TransferDetail::class, 't_transfer_id');
    }
}
