<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WastePicker extends Model
{
    protected $fillable = ['name', 'phone', 'service_area', 'materials', 'status'];
}
