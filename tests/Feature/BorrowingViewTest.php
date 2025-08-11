<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Book;
use App\Models\Borrowing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class BorrowingViewTest extends TestCase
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

    public function test_student_can_view_their_own_borrowing_record()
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
        
        // Create a borrowing record for the student
        $borrowing = Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book->id,
            'status' => 'borrowed'
        ]);
        
        // Act as the student and try to view the borrowing record
        $response = $this->actingAs($student)
            ->get("/admin/borrowings/{$borrowing->id}");
        
        $response->assertStatus(200);
    }

    public function test_student_cannot_view_other_students_borrowing_record()
    {
        // Create two student users
        $student1 = User::factory()->create();
        $student1->assignRole('student');
        
        $student2 = User::factory()->create();
        $student2->assignRole('student');
        
        // Create a book
        $book = Book::factory()->create([
            'title' => 'Test Book',
            'author' => 'Test Author',
            'stock' => 5
        ]);
        
        // Create a borrowing record for student2
        $borrowing = Borrowing::factory()->create([
            'user_id' => $student2->id,
            'book_id' => $book->id,
            'status' => 'borrowed'
        ]);
        
        // Act as student1 and try to view student2's borrowing record
        $response = $this->actingAs($student1)
            ->get("/admin/borrowings/{$borrowing->id}");
        
        // Should be forbidden or redirect
        $response->assertStatus(403);
    }

    public function test_admin_can_view_any_borrowing_record()
    {
        // Create an admin user
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        
        // Create a student user
        $student = User::factory()->create();
        $student->assignRole('student');
        
        // Create a book
        $book = Book::factory()->create([
            'title' => 'Test Book',
            'author' => 'Test Author',
            'stock' => 5
        ]);
        
        // Create a borrowing record for the student
        $borrowing = Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book->id,
            'status' => 'borrowed'
        ]);
        
        // Act as the admin and try to view the borrowing record
        $response = $this->actingAs($admin)
            ->get("/admin/borrowings/{$borrowing->id}");
        
        $response->assertStatus(200);
    }

    public function test_librarian_can_view_any_borrowing_record()
    {
        // Create a librarian user
        $librarian = User::factory()->create();
        $librarian->assignRole('librarian');
        
        // Create a student user
        $student = User::factory()->create();
        $student->assignRole('student');
        
        // Create a book
        $book = Book::factory()->create([
            'title' => 'Test Book',
            'author' => 'Test Author',
            'stock' => 5
        ]);
        
        // Create a borrowing record for the student
        $borrowing = Borrowing::factory()->create([
            'user_id' => $student->id,
            'book_id' => $book->id,
            'status' => 'borrowed'
        ]);
        
        // Act as the librarian and try to view the borrowing record
        $response = $this->actingAs($librarian)
            ->get("/admin/borrowings/{$borrowing->id}");
        
        $response->assertStatus(200);
    }
}
