<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SimulationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'year',
        'model_coverage',
        'coverage_used',
        'buffer_pct',
        'infant_pop',
        'doses_base',
        'doses_with_buffer',
    ];
}