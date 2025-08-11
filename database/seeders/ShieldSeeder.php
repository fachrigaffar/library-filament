<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class ShieldSeeder extends Seeder
{
    public function run()
    {
        // Roles
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $librarian = Role::firstOrCreate(['name' => 'librarian']);
        $student = Role::firstOrCreate(['name' => 'student']);

        // Assign semua permissions ke admin
        $admin->givePermissionTo(Permission::all());

        // Librarian permissions - dengan prefix yang benar
        $librarianPermissions = [
            // User permissions
            'view_any_user',
            'create_user',
            'update_user',
            'delete_user',

            // Book permissions
            'view_any_book',
            'view_book',
            'create_book',
            'update_book',
            'delete_book',

            // Borrowing permissions
            'view_any_borrowing',
            'view_borrowing',
            'create_borrowing',
            'update_borrowing',
            'delete_borrowing',
        ];

        $librarian->syncPermissions(array_filter($librarianPermissions, function($permission) {
            return Permission::where('name', $permission)->exists();
        }));

        // Student permissions
        $studentPermissions = [
            'view_any_book',
            'view_book',
            'view_borrowing',
        ];

        $student->syncPermissions(array_filter($studentPermissions, function($permission) {
            return Permission::where('name', $permission)->exists();
        }));

        // Pastikan user librarian ada
        $librarianUser = \App\Models\User::where('email', 'librarian@example.com')->first();
        if (!$librarianUser) {
            $librarianUser = \App\Models\User::create([
                'name' => 'Librarian User',
                'email' => 'librarian@example.com',
                'password' => bcrypt('password'),
                'role' => 'librarian',
            ]);
        }
        $librarianUser->assignRole('librarian');

        // Pastikan user student ada
        $studentUser = \App\Models\User::where('email', 'student@example.com')->first();
        if (!$studentUser) {
            $studentUser = \App\Models\User::create([
                'name' => 'Student User',
                'email' => 'student@example.com',
                'password' => bcrypt('password'),
                'role' => 'student',
            ]);
        }
        $studentUser->assignRole('student');
    }
}
