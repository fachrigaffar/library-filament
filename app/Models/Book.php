<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'author',
        'isbn',
        'stock',
        'total_stock',
    ];

    // Relasi: Buku memiliki banyak peminjaman
    public function borrowings()
    {
        return $this->hasMany(Borrowing::class);
    }

    // Scope untuk pencarian
    public function scopeSearch($query, $search)
    {
        return $query->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%");
    }

    // Cek apakah buku tersedia
    public function isAvailable(): bool
    {
        return $this->stock > 0;
    }

    // Event saat membuat buku
    protected static function booted()
    {
        static::creating(function ($book) {
            if ($book->stock === null) {
                $book->stock = $book->total_stock;
            }

            // Validasi stock tidak melebihi total_stock
            if ($book->stock > $book->total_stock) {
                $book->stock = $book->total_stock;
            }
        });

        static::updating(function ($book) {
            // Validasi stock tidak melebihi total_stock
            if ($book->stock > $book->total_stock) {
                $book->stock = $book->total_stock;
            }
        });
    }
}
