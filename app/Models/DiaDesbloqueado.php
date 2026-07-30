<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiaDesbloqueado extends Model
{
    protected $table = 'dias_desbloqueados';
    protected $fillable = ['fecha'];
    public $timestamps = false;
}
