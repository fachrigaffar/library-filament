<?php

namespace App\Filament\Widgets;

use App\Models\Borrowing;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class SimpleOverdueNotificationWidget extends Widget
{
    protected static string $view = 'filament.widgets.simple-overdue-notification-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 1;

    public function getViewData(): array
    {
        $user = Auth::user();
        
        if (!$user || !$user->hasRole('student')) {
            return [
                'showWidget' => false,
                'overdueBooks' => collect(),
                'totalOverdue' => 0,
            ];
        }

        // Get overdue books for the current student
        $overdueBooks = Borrowing::with(['book'])
            ->where('user_id', $user->id)
            ->where(function ($query) {
                $query->where('status', 'overdue')
                      ->orWhere(function ($q) {
                          $q->where('status', 'borrowed')
                            ->where('due_date', '<', now());
                      });
            })
            ->orderBy('due_date', 'asc')
            ->get();

        return [
            'showWidget' => $overdueBooks->isNotEmpty(),
            'overdueBooks' => $overdueBooks,
            'totalOverdue' => $overdueBooks->count(),
        ];
    }

    public static function canView(): bool
    {
        $user = Auth::user();
        return $user && $user->hasRole('student');
    }
}
