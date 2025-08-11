<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Models\Borrowing;
use App\Models\Book;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;

class UserResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    public static function getPermissionPrefixes(): array
    {
        return [
            'view',
            'view_any',
            'create',
            'update',
            'delete',
            'delete_any',
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('role')
                    ->options(self::getRoleOptions())
                    ->required(),
                Forms\Components\TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->required(fn (string $context): bool => $context === 'create')
                    ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->live(debounce: 500)
                    ->same('passwordConfirmation'),
                Forms\Components\TextInput::make('passwordConfirmation')
                    ->password()
                    ->revealable()
                    ->required(fn (string $context): bool => $context === 'create')
                    ->dehydrated(false)
                    ->visible(fn (Forms\Get $get): bool => filled($get('password'))),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('role')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'admin' => 'danger',
                        'librarian' => 'warning',
                        'student' => 'success',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->options(self::getRoleOptions()),
            ])
            ->actions([
                // MODAL UNTUK RIWAYAT PEMINJAMAN
                Tables\Actions\Action::make('borrowing_history')
                    ->label('Borrowing History')
                    ->icon('heroicon-o-clock')
                    ->color('info')
                    ->modalHeading(fn ($record) => "Riwayat Peminjaman - {$record->name}")
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalWidth('4xl')
                    ->modalContent(fn ($record) => static::getUserBorrowingHistoryContent($record->id))
                    ->visible(fn () => auth()->user()->hasAnyRole(['admin', 'librarian'])),

                Tables\Actions\EditAction::make()
                    ->visible(fn ($record) => self::canEdit($record)),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn ($record) => self::canDelete($record)),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn () => auth()->user()->hasRole('admin')),
                ]),
            ]);
    }

    // METHOD UNTUK RIWAYAT PEMINJAMAN USER
    public static function getUserBorrowingHistoryContent(int $userId): HtmlString
    {
        $user = User::find($userId);
        $borrowings = Borrowing::where('user_id', $userId)
            ->with(['book', 'user'])
            ->latest()
            ->get();

        $content = '<div class="space-y-4">';
        $content .= '<div class="bg-white rounded-lg shadow overflow-hidden">';
        $content .= '<table class="min-w-full divide-y divide-gray-200">';
        $content .= '<thead class="bg-gray-50">';
        $content .= '<tr>';
        $content .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Book</th>';
        $content .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Author</th>';
        $content .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Borrowed</th>';
        $content .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>';
        $content .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Returned</th>';
        $content .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>';
        $content .= '</tr>';
        $content .= '</thead>';
        $content .= '<tbody class="bg-white divide-y divide-gray-200">';

        if ($borrowings->isEmpty()) {
            $content .= '<tr>';
            $content .= '<td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500">Tidak ada riwayat peminjaman</td>';
            $content .= '</tr>';
        } else {
            foreach ($borrowings as $borrowing) {
                $statusClass = match($borrowing->status) {
                    'borrowed' => 'bg-yellow-100 text-yellow-800',
                    'returned' => 'bg-green-100 text-green-800',
                    'overdue' => 'bg-red-100 text-red-800',
                    default => 'bg-gray-100 text-gray-800'
                };

                $content .= '<tr>';
                $content .= '<td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">' . e($borrowing->book->title) . '</td>';
                $content .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . e($borrowing->book->author) . '</td>';
                $content .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . $borrowing->borrowed_at->format('d M Y') . '</td>';
                $content .= '<td class="px-6 py-4 whitespace-nowrap text-sm ' . ($borrowing->isOverdue() && $borrowing->status !== 'returned' ? 'text-red-600 font-bold' : 'text-gray-500') . '">' . $borrowing->due_date->format('d M Y') . '</td>';
                $content .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . ($borrowing->returned_at ? $borrowing->returned_at->format('d M Y') : '-') . '</td>';
                $content .= '<td class="px-6 py-4 whitespace-nowrap">';
                $content .= '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ' . $statusClass . '">';
                $content .= ucfirst($borrowing->status);
                $content .= '</span>';
                $content .= '</td>';
                $content .= '</tr>';
            }
        }

        $content .= '</tbody>';
        $content .= '</table>';
        $content .= '</div>';
        $content .= '</div>';

        return new HtmlString($content);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    // Filter role options berdasarkan user yang login
    public static function getRoleOptions(): array
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return [
                'admin' => 'Admin',
                'librarian' => 'Librarian',
                'student' => 'Student',
            ];
        }

        if ($user->hasRole('librarian')) {
            return [
                'student' => 'Student',
            ];
        }

        return [];
    }

    // Librarian hanya bisa edit student
    public static function canEdit($record): bool
    {
        $currentUser = auth()->user();

        if ($currentUser->hasRole('admin')) {
            return true;
        }

        if ($currentUser->hasRole('librarian')) {
            return $record->role === 'student';
        }

        return false;
    }

    // Librarian hanya bisa delete student
    public static function canDelete($record): bool
    {
        $currentUser = auth()->user();

        if ($currentUser->hasRole('admin')) {
            return true;
        }

        if ($currentUser->hasRole('librarian')) {
            return $record->role === 'student';
        }

        return false;
    }
}
