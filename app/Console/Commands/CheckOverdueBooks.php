<?php

namespace App\Console\Commands;

use App\Models\Borrowing;
use App\Models\User;
use App\Notifications\OverdueBookNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckOverdueBooks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'library:check-overdue {--send-notifications : Send notifications to users}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for overdue books and optionally send notifications to students';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking for overdue books...');

        // Get all overdue borrowings
        $overdueBorrowings = Borrowing::with(['user', 'book'])
            ->where('status', 'borrowed')
            ->where('due_date', '<', now())
            ->get();

        if ($overdueBorrowings->isEmpty()) {
            $this->info('No overdue books found.');
            return 0;
        }

        $this->info("Found {$overdueBorrowings->count()} overdue book(s).");

        // Update status to overdue for books that are still marked as borrowed
        $updatedCount = 0;
        foreach ($overdueBorrowings as $borrowing) {
            if ($borrowing->status === 'borrowed') {
                $borrowing->update(['status' => 'overdue']);
                $updatedCount++;
            }
        }

        if ($updatedCount > 0) {
            $this->info("Updated {$updatedCount} borrowing(s) status to overdue.");
        }

        // Display overdue books table
        $tableData = [];
        foreach ($overdueBorrowings as $borrowing) {
            $daysOverdue = now()->diffInDays($borrowing->due_date);
            $tableData[] = [
                'Student' => $borrowing->user->name,
                'Email' => $borrowing->user->email,
                'Book' => $borrowing->book->title,
                'Due Date' => $borrowing->due_date->format('d M Y'),
                'Days Overdue' => $daysOverdue,
            ];
        }

        $this->table(
            ['Student', 'Email', 'Book', 'Due Date', 'Days Overdue'],
            $tableData
        );

        // Send notifications if requested
        if ($this->option('send-notifications')) {
            $this->info('Sending overdue notifications...');
            $notificationsSent = 0;

            foreach ($overdueBorrowings as $borrowing) {
                // Only send to students
                if ($borrowing->user->hasRole('student')) {
                    $daysOverdue = now()->diffInDays($borrowing->due_date);

                    // Check if we already sent a notification today for this borrowing
                    $existingNotification = $borrowing->user->notifications()
                        ->where('type', OverdueBookNotification::class)
                        ->where('data->borrowing_id', $borrowing->id)
                        ->whereDate('created_at', today())
                        ->first();

                    if (!$existingNotification) {
                        try {
                            // Send database notification for frontend display
                            $borrowing->user->notify(new OverdueBookNotification($borrowing, $daysOverdue));
                            $notificationsSent++;
                            $this->line("✓ Frontend notification sent to {$borrowing->user->name} for \"{$borrowing->book->title}\"");
                        } catch (\Exception $e) {
                            $this->error("✗ Failed to send notification to {$borrowing->user->name}: " . $e->getMessage());
                            Log::error("Failed to send overdue notification", [
                                'user_id' => $borrowing->user->id,
                                'borrowing_id' => $borrowing->id,
                                'error' => $e->getMessage()
                            ]);
                        }
                    } else {
                        $this->line("- Notification already sent today to {$borrowing->user->name} for \"{$borrowing->book->title}\"");
                    }
                }
            }

            $this->info("Sent {$notificationsSent} notification(s).");
        } else {
            $this->comment('Use --send-notifications flag to send notifications to students.');
        }

        return 0;
    }
}
