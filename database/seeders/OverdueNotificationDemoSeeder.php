<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Book;
use App\Models\Borrowing;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class OverdueNotificationDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create roles if they don't exist
        $studentRole = Role::firstOrCreate(['name' => 'student']);
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $librarianRole = Role::firstOrCreate(['name' => 'librarian']);

        // Create demo students
        $student1 = User::firstOrCreate(
            ['email' => 'student1@demo.com'],
            [
                'name' => 'Alice Johnson',
                'password' => bcrypt('password'),
                'role' => 'student'
            ]
        );
        $student1->assignRole($studentRole);

        $student2 = User::firstOrCreate(
            ['email' => 'student2@demo.com'],
            [
                'name' => 'Bob Smith',
                'password' => bcrypt('password'),
                'role' => 'student'
            ]
        );
        $student2->assignRole($studentRole);

        $student3 = User::firstOrCreate(
            ['email' => 'student3@demo.com'],
            [
                'name' => 'Carol Wilson',
                'password' => bcrypt('password'),
                'role' => 'student'
            ]
        );
        $student3->assignRole($studentRole);

        // Create demo admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@demo.com'],
            [
                'name' => 'Admin User',
                'password' => bcrypt('password'),
                'role' => 'admin'
            ]
        );
        $admin->assignRole($adminRole);

        // Create demo books
        $books = [
            [
                'title' => 'Laravel: Up & Running',
                'author' => 'Matt Stauffer',
                'isbn' => '978-1491936672',
                'stock' => 3,
                'total_stock' => 5
            ],
            [
                'title' => 'PHP: The Right Way',
                'author' => 'Josh Lockhart',
                'isbn' => '978-1491905012',
                'stock' => 2,
                'total_stock' => 4
            ],
            [
                'title' => 'Clean Code',
                'author' => 'Robert C. Martin',
                'isbn' => '978-0132350884',
                'stock' => 1,
                'total_stock' => 3
            ],
            [
                'title' => 'Database Design for Mere Mortals',
                'author' => 'Michael J. Hernandez',
                'isbn' => '978-0321884497',
                'stock' => 4,
                'total_stock' => 6
            ],
            [
                'title' => 'JavaScript: The Good Parts',
                'author' => 'Douglas Crockford',
                'isbn' => '978-0596517748',
                'stock' => 2,
                'total_stock' => 3
            ]
        ];

        $createdBooks = [];
        foreach ($books as $bookData) {
            $createdBooks[] = Book::firstOrCreate(
                ['isbn' => $bookData['isbn']],
                $bookData
            );
        }

        // Create demo borrowings with different scenarios

        // Scenario 1: Overdue book (7 days overdue)
        Borrowing::firstOrCreate([
            'user_id' => $student1->id,
            'book_id' => $createdBooks[0]->id,
        ], [
            'borrowed_at' => now()->subDays(14),
            'due_date' => now()->subDays(7),
            'status' => 'overdue',
            'extended' => false,
        ]);

        // Scenario 2: Very overdue book (14 days overdue)
        Borrowing::firstOrCreate([
            'user_id' => $student2->id,
            'book_id' => $createdBooks[1]->id,
        ], [
            'borrowed_at' => now()->subDays(21),
            'due_date' => now()->subDays(14),
            'status' => 'overdue',
            'extended' => false,
        ]);

        // Scenario 3: Recently overdue (2 days overdue)
        Borrowing::firstOrCreate([
            'user_id' => $student3->id,
            'book_id' => $createdBooks[2]->id,
        ], [
            'borrowed_at' => now()->subDays(9),
            'due_date' => now()->subDays(2),
            'status' => 'overdue',
            'extended' => false,
        ]);

        // Scenario 4: Due today
        Borrowing::firstOrCreate([
            'user_id' => $student1->id,
            'book_id' => $createdBooks[3]->id,
        ], [
            'borrowed_at' => now()->subDays(7),
            'due_date' => now()->endOfDay(),
            'status' => 'borrowed',
            'extended' => false,
        ]);

        // Scenario 5: Due tomorrow
        Borrowing::firstOrCreate([
            'user_id' => $student2->id,
            'book_id' => $createdBooks[4]->id,
        ], [
            'borrowed_at' => now()->subDays(6),
            'due_date' => now()->addDay()->endOfDay(),
            'status' => 'borrowed',
            'extended' => false,
        ]);

        // Scenario 6: Extended loan (due in 3 days)
        Borrowing::firstOrCreate([
            'user_id' => $student3->id,
            'book_id' => $createdBooks[0]->id,
        ], [
            'borrowed_at' => now()->subDays(11),
            'due_date' => now()->addDays(3),
            'status' => 'borrowed',
            'extended' => true,
        ]);

        $this->command->info('Demo data created successfully!');
        $this->command->info('');
        $this->command->info('Demo Users:');
        $this->command->info('- Student 1: student1@demo.com / password');
        $this->command->info('- Student 2: student2@demo.com / password');
        $this->command->info('- Student 3: student3@demo.com / password');
        $this->command->info('- Admin: admin@demo.com / password');
        $this->command->info('');
        $this->command->info('Demo Scenarios:');
        $this->command->info('- Alice has 1 overdue book (7 days) and 1 due today');
        $this->command->info('- Bob has 1 very overdue book (14 days) and 1 due tomorrow');
        $this->command->info('- Carol has 1 recently overdue book (2 days) and 1 extended loan');
        $this->command->info('');
        $this->command->info('To test notifications, run:');
        $this->command->info('php artisan library:check-overdue --send-notifications');
    }
}
