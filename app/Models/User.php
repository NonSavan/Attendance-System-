<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['Admin', 'Lecturer', 'Student'];

    protected $fillable = [
        'username',
        'password',
        'role',
        'lecturer_id',
        'student_id',
        'full_name',
        'email',
        'active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'active' => 'boolean',
            'last_login_at' => 'datetime',
            'lecturer_id' => 'integer',
            'student_id' => 'integer',
        ];
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'Admin';
    }

    public function isLecturer(): bool
    {
        return $this->role === 'Lecturer';
    }

    public function isStudent(): bool
    {
        return $this->role === 'Student';
    }

    public function linkedId(): ?int
    {
        return match ($this->role) {
            'Lecturer' => $this->lecturer_id,
            'Student' => $this->student_id,
            default => null,
        };
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->id,
            'username' => $this->username,
            'role' => $this->role,
            'linked_id' => $this->linkedId(),
            'lecturer_id' => $this->lecturer_id,
            'student_id' => $this->student_id,
            'full_name' => $this->full_name ?: $this->username,
            'email' => $this->email,
            'active' => $this->active,
        ];
    }
}
