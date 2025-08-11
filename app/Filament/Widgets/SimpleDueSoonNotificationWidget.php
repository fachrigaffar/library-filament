<?php

namespace App\Filament\Widgets;

use App\Models\Borrowing;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class SimpleDueSoonNotificationWidget extends Widget
{
    protected static string $view = 'filament.widgets.simple-due-soon-notification-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function getViewData(): array
    {
        $user = Auth::user();
        
        if (!$user || !$user->hasRole('student')) {
            return [
                'showWidget' => false,
                'dueSoonBooks' => collect(),
                'totalDueSoon' => 0,
            ];
        }

        // Get books due within the next 3 days
        $dueSoonBooks = Borrowing::with(['book'])
            ->where('user_id', $user->id)
            ->where('status', 'borrowed')
            ->where('due_date', '>', now())
            ->where('due_date', '<=', now()->addDays(3))
            ->orderBy('due_date', 'asc')
            ->get();

        return [
            'showWidget' => $dueSoonBooks->isNotEmpty(),
            'dueSoonBooks' => $dueSoonBooks,
            'totalDueSoon' => $dueSoonBooks->count(),
        ];
    }

    public static function canView(): bool
    {
        $user = Auth::user();
        return $user && $user->hasRole('student');
    }
}
