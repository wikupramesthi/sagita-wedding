<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Venue extends Model
{
    use HasUuids;

    public const CITIES = ['Jakarta', 'Bogor', 'Depok', 'Tangerang', 'Bekasi'];

    protected $table = 'venues';

    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'name',
        'slug',
        'excerpt',
        'description',
        'address',
        'city',
        'phone',
        'email',
        'google_maps_url',
        'image',
        'status',
    ];

    protected static function booted()
    {
        static::creating(function ($venue) {
            if (empty($venue->uuid)) {
                $venue->uuid = (string) Str::uuid();
            }

            if (empty($venue->slug)) {
                $venue->slug = Str::slug($venue->name);
            }
        });

        static::updating(function ($venue) {
            if ($venue->isDirty('name')) {
                $venue->slug = Str::slug($venue->name);
            }
        });
    }
}
