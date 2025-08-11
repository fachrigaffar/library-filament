<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Borrowing extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'book_id',
        'borrowed_at',
        'due_date',
        'returned_at',
        'status',
        'extended',
    ];

    protected $casts = [
        'borrowed_at' => 'datetime',
        'due_date' => 'datetime',
        'returned_at' => 'datetime',
    ];

    // Relasi: Peminjaman dimiliki oleh satu user
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi: Peminjaman dimiliki oleh satu buku
    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    // Cek apakah peminjaman sudah lewat jadwal
    public function isOverdue(): bool
    {
        return $this->status === 'borrowed' && now()->greaterThan($this->due_date);
    }

    // Event saat membuat peminjaman
    protected static function booted()
    {
        static::creating(function ($borrowing) {
            if (!$borrowing->borrowed_at) {
                $borrowing->borrowed_at = now();
            }

            if (!$borrowing->due_date) {
                $borrowing->due_date = now()->addWeek();
            }

            if (!$borrowing->status) {
                $borrowing->status = 'borrowed';
            }
        });

        // Kurangi stok saat peminjaman dibuat
        static::created(function ($borrowing) {
            // Hanya kurangi stok jika status awal adalah borrowed
            if ($borrowing->status === 'borrowed') {
                $borrowing->book->decrement('stock');
            }
        });

        // Handle sebelum update peminjaman
        static::updating(function ($borrowing) {
            // Simpan status lama
            $originalStatus = $borrowing->getOriginal('status');
            $newStatus = $borrowing->status;

            // Jika status berubah dari returned ke borrowed
            if ($originalStatus === 'returned' && $newStatus === 'borrowed') {
                // Clear returned_at
                $borrowing->returned_at = null;
            }

            // Jika status berubah dari borrowed ke returned
            if ($originalStatus === 'borrowed' && $newStatus === 'returned') {
                // Set returned_at jika belum diset
                if (!$borrowing->returned_at) {
                    $borrowing->returned_at = now();
                }
            }
        });

        // Handle setelah update
        static::updated(function ($borrowing) {
            $originalStatus = $borrowing->getOriginal('status');
            $newStatus = $borrowing->status;

            // Handle perubahan status dengan benar
            if ($originalStatus !== $newStatus) {
                // Jika berubah dari returned ke borrowed
                if ($originalStatus === 'returned' && $newStatus === 'borrowed') {
                    // Kurangi stok buku
                    $borrowing->book->decrement('stock');
                }
                // Jika berubah dari borrowed ke returned
                elseif ($originalStatus === 'borrowed' && $newStatus === 'returned') {
                    // Tambahkan stok buku kembali
                    $borrowing->book->increment('stock');
                }
                // Jika berubah dari overdue ke borrowed
                elseif ($originalStatus === 'overdue' && $newStatus === 'borrowed') {
                    // Kurangi stok buku
                    $borrowing->book->decrement('stock');
                }
            }

            // Update status ke overdue jika lewat jadwal dan belum returned
            if ($newStatus !== 'returned' && $borrowing->isOverdue() && $newStatus === 'borrowed') {
                $borrowing->status = 'overdue';
                $borrowing->saveQuietly(); //saveQuietly untuk mencegah infinite loop
            }
        });
    }
}
