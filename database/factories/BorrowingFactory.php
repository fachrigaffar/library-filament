<?php

namespace Database\Factories;

use App\Models\Borrowing;
use App\Models\User;
use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Borrowing>
 */
class BorrowingFactory extends Factory
{
    protected $model = Borrowing::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $borrowedAt = $this->faker->dateTimeBetween('-1 month', 'now');
        $dueDate = (clone $borrowedAt)->modify('+1 week');
        
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'borrowed_at' => $borrowedAt,
            'due_date' => $dueDate,
            'returned_at' => null,
            'status' => 'borrowed',
            'extended' => false,
        ];
    }

    /**
     * Indicate that the borrowing is returned.
     */
    public function returned(): static
    {
        return $this->state(function (array $attributes) {
            $returnedAt = $this->faker->dateTimeBetween($attributes['borrowed_at'], 'now');
            
            return [
                'returned_at' => $returnedAt,
                'status' => 'returned',
            ];
        });
    }

    /**
     * Indicate that the borrowing is overdue.
     */
    public function overdue(): static
    {
        return $this->state(function (array $attributes) {
            $borrowedAt = $this->faker->dateTimeBetween('-1 month', '-2 weeks');
            $dueDate = (clone $borrowedAt)->modify('+1 week');
            
            return [
                'borrowed_at' => $borrowedAt,
                'due_date' => $dueDate,
                'status' => 'overdue',
            ];
        });
    }

    /**
     * Indicate that the borrowing has been extended.
     */
    public function extended(): static
    {
        return $this->state(function (array $attributes) {
            $borrowedAt = $this->faker->dateTimeBetween('-3 weeks', '-2 weeks');
            $dueDate = (clone $borrowedAt)->modify('+2 weeks'); // Extended by 1 week
            
            return [
                'borrowed_at' => $borrowedAt,
                'due_date' => $dueDate,
                'extended' => true,
            ];
        });
    }
}
