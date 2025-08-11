<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Relasi: User memiliki banyak peminjaman
    public function borrowings()
    {
        return $this->hasMany(Borrowing::class);
    }

    // Scope untuk role - PERBAIKI
    public function scopeRole($query, $role)
    {
        return $query->where('role', $role);
    }

    // Event saat membuat dan mengupdate user - PERBAIKI LOGIKA PASSWORD
    protected static function booted()
    {
        static::creating(function ($user) {
            // Hash password jika belum dihash (hanya jika password diisi)
            if (!empty($user->password) && !\Hash::needsRehash($user->password)) {
                $user->password = \Hash::make($user->password);
            }
        });

        static::created(function ($user) {
            // Jika role sudah diset di database, assign role secara otomatis
            if ($user->role) {
                // Pastikan role exists sebelum assign
                if (\Spatie\Permission\Models\Role::where('name', $user->role)->exists()) {
                    $user->assignRole($user->role);
                }
            }
        });

        static::updated(function ($user) {
            // Jika role berubah, update role secara otomatis
            if ($user->isDirty('role')) {
                // Hapus role lama
                $user->syncRoles([]);
                // Tambahkan role baru jika exists
                if ($user->role && \Spatie\Permission\Models\Role::where('name', $user->role)->exists()) {
                    $user->assignRole($user->role);
                }
            }
        });
    }
}
