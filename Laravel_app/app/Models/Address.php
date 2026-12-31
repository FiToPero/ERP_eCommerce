<?php

namespace App\Models;

use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory;

    protected $fillable = [
        'type',
        'street',
        'number',
        'floor',
        'apartment',
        'city',
        'province',
        'postal_code',
        'country',
        'additional_info',
    ];

    public function addressable(): MorphTo
    {
        return $this->morphTo();
    }

    public function formatForDisplay(): string
    {
        $location = collect([
            trim(implode(' ', array_filter([$this->street, $this->number]))),
            trim(implode(' ', array_filter([$this->floor, $this->apartment]))),
            $this->city,
            $this->province,
            $this->postal_code,
            $this->country,
        ])->filter()->implode(', ');

        $type = __(ucfirst($this->type));

        return filled($location) ? "{$type}: {$location}" : $type;
    }
}
