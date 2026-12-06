<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;

class Deposit extends Model implements AuditableContract
{
    use HasFactory;
    use Auditable;
    use SoftDeletes;

    protected $fillable = [
        'deposit_desc',
        'deposit_code',
        'person_id',
        'deposit_is_main',
        'deposit_is_active',
    ];

    protected $casts = [
        'deposit_is_main' => 'boolean',
        'deposit_is_active' => 'boolean',
    ];

    /**
     * El funcionario responsable del deposito (NULL para el deposito general/local).
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Persons::class, 'person_id');
    }

    /**
     * Stock actual de este deposito, producto por producto.
     */
    public function products(): HasMany
    {
        return $this->hasMany(DepositProduct::class, 'deposit_id');
    }

    public function transfersFrom(): HasMany
    {
        return $this->hasMany(Transfer::class, 'origin_id');
    }

    public function transfersTo(): HasMany
    {
        return $this->hasMany(Transfer::class, 'destiny_id');
    }

    /**
     * Deposito general (el local). Es el deposito por defecto cuando el
     * funcionario no tiene uno asignado.
     */
    public static function main()
    {
        return static::where('deposit_is_main', true)->first();
    }

    /**
     * Depositos asignados a un funcionario.
     */
    public static function assignedToPerson(int $personId)
    {
        return static::where('person_id', $personId)
            ->where('deposit_is_active', true)
            ->get();
    }
}
