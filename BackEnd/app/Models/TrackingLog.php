<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrackingLog extends Model
{
    use HasFactory;

    protected $fillable = ['container_id', 'location', 'description'];

    public function container()
    {
        return $this->belongsTo(Container::class);
    }
}