<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = [
        'code', 'name', 'building', 'floor', 'capacity', 'description', 'active',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(SubjectAssignment::class, 'room_id');
    }

    public function displayName(): string
    {
        $parts = array_values(array_filter([$this->code, $this->name], fn ($part) => $part !== null && $part !== ''));
        if (count($parts) === 2 && strcasecmp($parts[0], $parts[1]) === 0) {
            return $parts[0];
        }

        return implode(' · ', $parts);
    }
}
