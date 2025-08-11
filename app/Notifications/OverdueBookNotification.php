<?php

namespace App\Notifications;

use App\Models\Borrowing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\DatabaseMessage;

class OverdueBookNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $borrowing;
    protected $daysOverdue;

    /**
     * Create a new notification instance.
     */
    public function __construct(Borrowing $borrowing, int $daysOverdue)
    {
        $this->borrowing = $borrowing;
        $this->daysOverdue = $daysOverdue;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database']; // Only database notifications for frontend display
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $bookTitle = $this->borrowing->book->title;
        $dueDate = $this->borrowing->due_date->format('d M Y');

        return (new MailMessage)
            ->subject('Overdue Book Reminder - ' . $bookTitle)
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line("Your borrowed book \"{$bookTitle}\" is overdue.")
            ->line("Due date: {$dueDate}")
            ->line("Days overdue: {$this->daysOverdue} day(s)")
            ->line('Please return the book as soon as possible to avoid any penalties.')
            ->action('View My Borrowings', url('/dashboard/borrowings'))
            ->line('Thank you for using our library system!');
    }

    /**
     * Get the database representation of the notification.
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'overdue_book',
            'borrowing_id' => $this->borrowing->id,
            'book_id' => $this->borrowing->book_id,
            'book_title' => $this->borrowing->book->title,
            'book_author' => $this->borrowing->book->author,
            'due_date' => $this->borrowing->due_date->toDateString(),
            'days_overdue' => $this->daysOverdue,
            'message' => "Your book \"{$this->borrowing->book->title}\" is {$this->daysOverdue} day(s) overdue. Please return it as soon as possible.",
            'action_url' => url("/dashboard/borrowings/{$this->borrowing->id}"),
        ];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
