<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Book;
use App\Models\Borrowing;
use App\Notifications\OverdueBookNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class OverdueNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles
        Role::create(['name' => 'student']);
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'librarian']);
    }

    public function test_overdue_notification_can_be_created()
    {
        // Create a student user
        $student = User::factory()->create();
        $student->assignRole('student');
        
        // Create a book
        $book = Book::factory()->create([
            'title' => 'Test Book',
            'author' => 'Test Author',
            'stock' => 5
        ]);
        
        // Create an overdue borrowing record
        $borrowing = Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book->id,
            'status' => 'overdue',
            'borrowed_at' => now()->subWeeks(2),
            'due_date' => now()->subDays(3),
        ]);
        
        $daysOverdue = 3;
        
        // Create the notification
        $notification = new OverdueBookNotification($borrowing, $daysOverdue);
        
        // Test database representation
        $databaseData = $notification->toDatabase($student);
        
        $this->assertEquals('overdue_book', $databaseData['type']);
        $this->assertEquals($borrowing->id, $databaseData['borrowing_id']);
        $this->assertEquals($book->title, $databaseData['book_title']);
        $this->assertEquals($book->author, $databaseData['book_author']);
        $this->assertEquals($daysOverdue, $databaseData['days_overdue']);
        $this->assertStringContains('overdue', $databaseData['message']);
    }

    public function test_overdue_notification_can_be_sent()
    {
        Notification::fake();
        
        // Create a student user
        $student = User::factory()->create();
        $student->assignRole('student');
        
        // Create a book
        $book = Book::factory()->create([
            'title' => 'Test Book',
            'author' => 'Test Author',
            'stock' => 5
        ]);
        
        // Create an overdue borrowing record
        $borrowing = Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book->id,
            'status' => 'overdue',
            'borrowed_at' => now()->subWeeks(2),
            'due_date' => now()->subDays(3),
        ]);
        
        $daysOverdue = 3;
        
        // Send the notification
        $student->notify(new OverdueBookNotification($borrowing, $daysOverdue));
        
        // Assert notification was sent
        Notification::assertSentTo($student, OverdueBookNotification::class);
    }

    public function test_console_command_finds_overdue_books()
    {
        // Create a student user
        $student = User::factory()->create();
        $student->assignRole('student');
        
        // Create a book
        $book = Book::factory()->create([
            'title' => 'Overdue Test Book',
            'author' => 'Test Author',
            'stock' => 5
        ]);
        
        // Create an overdue borrowing record (borrowed status but past due date)
        $borrowing = Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book->id,
            'status' => 'borrowed', // Still marked as borrowed
            'borrowed_at' => now()->subWeeks(2),
            'due_date' => now()->subDays(3), // 3 days overdue
        ]);
        
        // Run the command without sending notifications
        $this->artisan('library:check-overdue')
            ->expectsOutput('Checking for overdue books...')
            ->expectsOutput('Found 1 overdue book(s).')
            ->expectsOutput('Updated 1 borrowing(s) status to overdue.')
            ->assertExitCode(0);
        
        // Verify the borrowing status was updated
        $borrowing->refresh();
        $this->assertEquals('overdue', $borrowing->status);
    }

    public function test_console_command_sends_notifications()
    {
        Notification::fake();
        
        // Create a student user
        $student = User::factory()->create();
        $student->assignRole('student');
        
        // Create a book
        $book = Book::factory()->create([
            'title' => 'Overdue Test Book',
            'author' => 'Test Author',
            'stock' => 5
        ]);
        
        // Create an overdue borrowing record
        $borrowing = Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book->id,
            'status' => 'borrowed',
            'borrowed_at' => now()->subWeeks(2),
            'due_date' => now()->subDays(3),
        ]);
        
        // Run the command with notifications
        $this->artisan('library:check-overdue --send-notifications')
            ->expectsOutput('Checking for overdue books...')
            ->expectsOutput('Sending overdue notifications...')
            ->assertExitCode(0);
        
        // Assert notification was sent
        Notification::assertSentTo($student, OverdueBookNotification::class);
    }
}
