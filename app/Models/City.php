<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

#[ObservedBy(AuditObserver::class)]
#[Fillable(['province_id', 'code', 'name'])]
class City extends Model
{
    use SoftDeletes;

    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    public function districts()
    {
    return $this->hasMany(District::class);
    }
}
