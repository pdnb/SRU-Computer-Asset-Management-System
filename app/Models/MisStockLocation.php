<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MisStockLocation extends Model
{
    protected $connection = 'promis';

    protected $table = 'promis.stocklocation';

    protected $primaryKey = 'slcode';

    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $guarded = [];
}
