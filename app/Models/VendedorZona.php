<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendedorZona extends Model
{
    protected $connection = 'company';
    protected $table = 'vendedor_zona';
    protected $fillable = ['vendedor_id', 'zona_id'];
}
