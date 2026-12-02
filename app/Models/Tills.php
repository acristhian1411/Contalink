<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tills extends Model implements AuditableContract
{
    use HasFactory;
    use Auditable;
    use SoftDeletes;
    protected $fillable = [
        'till_name',
        'till_account_number',
        't_type_id',
        'till_status'
    ];

    public function type()
    {
        return $this->belongsTo(TillType::class, 't_type_id');
    }

    public function transfers(){
        return $this->hasMany(TillsTransfer::class);
    }
    public function details(){
        return $this->hasMany(TillDetails::class);
    }

    public function scopeOpenedByPerson(Builder $query, int $personId): Builder
    {
        return $query
            ->where('tills.till_status', true)
            ->whereExists(function ($query) use ($personId) {
                $query->selectRaw('1')
                    ->from('till_details as opening')
                    ->whereColumn('opening.till_id', 'tills.id')
                    ->where('opening.person_id', $personId)
                    ->where('opening.td_desc', 'Apertura de Caja')
                    ->whereNull('opening.deleted_at')
                    ->whereRaw(
                        'opening.id = (
                            SELECT latest_event.id
                            FROM till_details AS latest_event
                            WHERE latest_event.till_id = opening.till_id
                              AND latest_event.td_desc IN (?, ?)
                              AND latest_event.deleted_at IS NULL
                            ORDER BY latest_event.created_at DESC, latest_event.id DESC
                            LIMIT 1
                        )',
                        ['Apertura de Caja', 'Cierre de Caja']
                    );
            });
    }

    public function open(){
        $this->till_status = true;
        $this->save();
    }
    public function close(){
        $this->till_status = false;
        $this->save();
    }
}
