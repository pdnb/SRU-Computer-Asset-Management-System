<?php

namespace App\Models;

use App\Data\MisImportFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MisAsset extends Model
{
    protected $connection = 'promis';
    protected $table = 'promis.asset';
    protected $primaryKey = 'assetid';
    public $timestamps = false;
    protected $guarded = [];

    /** กรองข้อมูลตาม MisImportFilters */
    public function scopeForImport(Builder $query, MisImportFilters $filters): Builder
    {
        if (! empty($filters->materialgroupids)) {
            $query->whereIn('materialgroupid', $filters->materialgroupids);
        }

        if ($filters->departmentid !== null) {
            $query->where('departmentid', $filters->departmentid);
        }

        if ($filters->received_from !== null) {
            $query->where('receivedate', '>=', $filters->received_from);
        }

        if ($filters->received_to !== null) {
            $query->where('receivedate', '<=', $filters->received_to);
        }

        if ($filters->assetcode !== null) {
            $query->where('assetcode', 'LIKE', '%'.$filters->assetcode.'%');
        }

        if ($filters->assetstatus !== null) {
            $query->where('assetstatus', $filters->assetstatus);
        }

        return $query;
    }
}
