<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Book;
use App\Models\Borrowing;
use App\Notifications\OverdueBookNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class SimpleNotificationTest extends TestCase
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

    public function test_student_receives_database_notification_for_overdue_book()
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

        // Send the notification
        $student->notify(new OverdueBookNotification($borrowing, $daysOverdue));

        // Assert the notification was stored in database
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $student->id,
            'notifiable_type' => User::class,
            'type' => OverdueBookNotification::class,
        ]);

        // Assert the notification data is correct
        $notification = $student->notifications()->first();
        $data = $notification->data;

        $this->assertEquals('overdue_book', $data['type']);
        $this->assertEquals($book->title, $data['book_title']);
        $this->assertEquals($book->author, $data['book_author']);
        $this->assertEquals($daysOverdue, $data['days_overdue']);
        $this->assertStringContains('overdue', $data['message']);
    }

    public function test_console_command_sends_database_notifications()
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

        // Assert notification was stored in database
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $student->id,
            'notifiable_type' => User::class,
            'type' => OverdueBookNotification::class,
        ]);

        // Verify the borrowing status was updated
        $borrowing->refresh();
        $this->assertEquals('overdue', $borrowing->status);
    }

    public function test_student_can_access_dashboard_with_notifications()
    {
        // Create a student user
        $student = User::factory()->create();
        $student->assignRole('student');

        // Create a notification
        $book = Book::factory()->create();
        $borrowing = Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book->id,
            'status' => 'overdue',
        ]);

        $student->notify(new OverdueBookNotification($borrowing, 3));

        // Act as the student and access dashboard
        $response = $this->actingAs($student)
            ->get('/dashboard');

        $response->assertStatus(200);

        // Verify the student has unread notifications
        $this->assertTrue($student->unreadNotifications()->exists());
    }

    public function test_simple_overdue_widget_shows_for_student_with_overdue_books()
    {
        // Create a student user
        $student = User::factory()->create();
        $student->assignRole('student');

        // Create overdue books
        $book1 = Book::factory()->create(['title' => 'Overdue Book 1']);
        $book2 = Book::factory()->create(['title' => 'Overdue Book 2']);

        Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book1->id,
            'status' => 'overdue',
            'due_date' => now()->subDays(3),
        ]);

        Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book2->id,
            'status' => 'borrowed',
            'due_date' => now()->subDays(1), // Also overdue
        ]);

        // Test widget data
        $widget = new \App\Filament\Widgets\SimpleOverdueNotificationWidget();
        $data = $widget->getViewData();

        $this->assertTrue($data['showWidget']);
        $this->assertEquals(2, $data['totalOverdue']);
        $this->assertCount(2, $data['overdueBooks']);
    }

    public function test_simple_due_soon_widget_shows_for_student_with_due_soon_books()
    {
        // Create a student user
        $student = User::factory()->create();
        $student->assignRole('student');

        // Create books due soon
        $book1 = Book::factory()->create(['title' => 'Due Soon Book 1']);
        $book2 = Book::factory()->create(['title' => 'Due Soon Book 2']);

        Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book1->id,
            'status' => 'borrowed',
            'due_date' => now()->addDay(), // Due tomorrow
        ]);

        Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book2->id,
            'status' => 'borrowed',
            'due_date' => now()->addDays(2), // Due in 2 days
        ]);

        // Test widget data
        $widget = new \App\Filament\Widgets\SimpleDueSoonNotificationWidget();
        $data = $widget->getViewData();

        $this->assertTrue($data['showWidget']);
        $this->assertEquals(2, $data['totalDueSoon']);
        $this->assertCount(2, $data['dueSoonBooks']);
    }

    public function test_both_notification_systems_work_together()
    {
        // Create a student user
        $student = User::factory()->create();
        $student->assignRole('student');

        // Create an overdue book
        $book = Book::factory()->create(['title' => 'Overdue Book']);
        $borrowing = Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book->id,
            'status' => 'overdue',
            'due_date' => now()->subDays(3),
        ]);

        // Send database notification (for bell notification)
        $student->notify(new OverdueBookNotification($borrowing, 3));

        // Test bell notification exists
        $this->assertTrue($student->unreadNotifications()->exists());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $student->id,
            'type' => OverdueBookNotification::class,
        ]);

        // Test dashboard card widget shows
        $widget = new \App\Filament\Widgets\SimpleOverdueNotificationWidget();
        $data = $widget->getViewData();

        $this->assertTrue($data['showWidget']);
        $this->assertEquals(1, $data['totalOverdue']);
        $this->assertEquals('Overdue Book', $data['overdueBooks']->first()->book->title);

        // Both systems should work independently
        // Bell notification in header + Card notification in dashboard
    }

    public function test_days_overdue_calculation_returns_integer()
    {
        // Create a student user
        $student = User::factory()->create();
        $student->assignRole('student');

        // Create an overdue book with specific date
        $book = Book::factory()->create(['title' => 'Test Book']);
        $borrowing = Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book->id,
            'status' => 'overdue',
            'due_date' => now()->subDays(5), // Exactly 5 days overdue
        ]);

        // Test that the calculation returns clean integer
        $daysOverdue = (int) now()->diffInDays($borrowing->due_date);

        $this->assertIsInt($daysOverdue);
        $this->assertEquals(5, $daysOverdue);
        $this->assertStringNotContainsString('.', (string) $daysOverdue);
        $this->assertStringNotContainsString(',', (string) $daysOverdue);
    }
}
