<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BorrowingResource\Pages;
use App\Models\Borrowing;
use App\Models\Book;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;

class BorrowingResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = Borrowing::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-path';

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
        $user = auth()->user();

        $formSchema = [];

        // Untuk student, user otomatis adalah diri sendiri
        if ($user->hasRole('student')) {
            $formSchema[] = Forms\Components\Placeholder::make('user_info')
                ->label('Borrower')
                ->content($user->name);

            // Hidden field untuk user_id
            $formSchema[] = Forms\Components\Hidden::make('user_id')
                ->default($user->id);
        } else {
            // Untuk admin/librarian, bisa pilih user
            $formSchema[] = Forms\Components\Select::make('user_id')
                ->relationship('user', 'name')
                ->searchable()
                ->required()
                ->getOptionLabelFromRecordUsing(fn (User $record) => "{$record->name} ({$record->email})");
        }

        // Book selection
        $formSchema[] = Forms\Components\Select::make('book_id')
            ->relationship('book', 'title')
            ->required()
            ->getOptionLabelFromRecordUsing(function ($record) {
                // Ensure we're working with a Book model
                if ($record instanceof Book) {
                    return "{$record->title} by {$record->author} (Stock: {$record->stock})";
                }
                return 'Unknown Book';
            })
            ->disableOptionWhen(function ($record) {
                // Ensure we're working with a Book model and check stock
                return $record instanceof Book && $record->stock <= 0;
            })
            ->searchable()
            ->live();

        // Tanggal peminjaman (default hari ini)
        $formSchema[] = Forms\Components\DateTimePicker::make('borrowed_at')
            ->default(now())
            ->required()
            ->disabled(!$user->hasAnyRole(['admin', 'librarian']))
            ->live()
            ->afterStateUpdated(function (Forms\Set $set, $state) {
                if ($state) {
                    $set('due_date', Carbon::parse($state)->addWeek());
                }
            });

        // Tanggal jatuh tempo (default 1 minggu)
        $formSchema[] = Forms\Components\DateTimePicker::make('due_date')
            ->default(now()->addWeek())
            ->required()
            ->disabled(!$user->hasAnyRole(['admin', 'librarian']));

        // Untuk admin/librarian, bisa edit status dan tanggal kembali
        if ($user->hasAnyRole(['admin', 'librarian'])) {
            $formSchema[] = Forms\Components\DateTimePicker::make('returned_at');

            $formSchema[] = Forms\Components\Select::make('status')
                ->options([
                    'borrowed' => 'Borrowed',
                    'returned' => 'Returned',
                    'overdue' => 'Overdue',
                ])
                ->required()
                ->live()
                ->afterStateUpdated(function (Forms\Get $get, Forms\Set $set, $state) {
                    // Jika status diubah menjadi returned, set returned_at
                    if ($state === 'returned' && !$get('returned_at')) {
                        $set('returned_at', now());
                    }
                    // Jika status diubah menjadi borrowed, bisa clear returned_at jika perlu
                    // Tapi biarkan user mengontrol returned_at secara manual
                });
        } else {
            // Hidden fields untuk student
            $formSchema[] = Forms\Components\Hidden::make('status')
                ->default('borrowed');
        }

        return $form->schema($formSchema);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();

        $columns = [
            Tables\Columns\TextColumn::make('user.name')
                ->searchable()
                ->sortable()
                ->visible($user->hasAnyRole(['admin', 'librarian'])),
            Tables\Columns\TextColumn::make('book.title')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('borrowed_at')
                ->dateTime()
                ->sortable(),
            Tables\Columns\TextColumn::make('due_date')
                ->dateTime()
                ->sortable()
                ->color(fn ($record) => $record->isOverdue() ? 'danger' : 'primary'),
            Tables\Columns\TextColumn::make('returned_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\TextColumn::make('status')
                ->badge()
                ->color(fn (string $state): string => match ($state) {
                    'borrowed' => 'warning',
                    'returned' => 'success',
                    'overdue' => 'danger',
                    default => 'gray',
                }),
            Tables\Columns\TextColumn::make('created_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];

        $actions = [];

        // Untuk admin dan librarian
        if ($user->hasAnyRole(['admin', 'librarian'])) {
            $actions[] = Tables\Actions\Action::make('return')
                ->label('Mark as Returned')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn ($record) => $record->status !== 'returned')
                ->requiresConfirmation()
                ->action(function ($record) {
                    // Periksa apakah sudah returned sebelumnya
                    if ($record->status === 'returned') {
                        \Filament\Notifications\Notification::make()
                            ->title('Error')
                            ->body('Book already returned')
                            ->danger()
                            ->send();
                        return;
                    }

                    $record->update([
                        'returned_at' => now(),
                        'status' => 'returned',
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title('Success')
                        ->body('Book marked as returned')
                        ->success()
                        ->send();
                });

            // ACTION UNTUK RE-BORROW (mengubah dari returned ke borrowed)
            $actions[] = Tables\Actions\Action::make('re_borrow')
                ->label('Re-borrow')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->visible(fn ($record) => $record->status === 'returned')
                ->requiresConfirmation()
                ->action(function ($record) {
                    $record->update([
                        'returned_at' => null,
                        'status' => 'borrowed',
                        'borrowed_at' => now(),
                        'due_date' => now()->addWeek(),
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title('Success')
                        ->body('Book re-borrowed successfully')
                        ->success()
                        ->send();
                });

            $actions[] = Tables\Actions\Action::make('extend')
                ->label('Extend Loan')
                ->icon('heroicon-o-clock')
                ->color('warning')
                ->visible(fn ($record) => $record->status === 'borrowed' && !$record->extended)
                ->requiresConfirmation()
                ->action(function ($record) {
                    $record->update([
                        'due_date' => Carbon::parse($record->due_date)->addWeek(),
                        'extended' => true,
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title('Success')
                        ->body('Loan extended for 1 week')
                        ->success()
                        ->send();
                });

            // MODAL UNTUK USER HISTORY
            $actions[] = Tables\Actions\Action::make('user_history')
                ->label('User History')
                ->icon('heroicon-o-user-circle')
                ->color('info')
                ->modalHeading(fn ($record) => "Riwayat Peminjaman - {$record->user->name}")
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->modalWidth('4xl')
                ->modalContent(fn ($record) => static::getUserHistoryContent($record->user_id));

            // MODAL UNTUK BOOK HISTORY
            $actions[] = Tables\Actions\Action::make('book_history')
                ->label('Book History')
                ->icon('heroicon-o-book-open')
                ->color('info')
                ->modalHeading(fn ($record) => "Riwayat Peminjaman - {$record->book->title}")
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->modalWidth('4xl')
                ->modalContent(fn ($record) => static::getBookHistoryContent($record->book_id));

            $actions[] = Tables\Actions\EditAction::make();
        }

        // Untuk student, hanya bisa lihat view
        if ($user->hasRole('student')) {
            $actions[] = Tables\Actions\ViewAction::make();
        }

        return $table
            ->columns($columns)
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'borrowed' => 'Borrowed',
                        'returned' => 'Returned',
                        'overdue' => 'Overdue',
                    ])
                    ->visible($user->hasAnyRole(['admin', 'librarian'])),
                Tables\Filters\SelectFilter::make('book')
                    ->relationship('book', 'title'),
            ])
            ->actions($actions)
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible($user->hasAnyRole(['admin', 'librarian'])),
                ]),
            ]);
    }

    // METHOD UNTUK USER HISTORY CONTENT
    public static function getUserHistoryContent(int $userId): HtmlString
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

    // METHOD UNTUK BOOK HISTORY CONTENT
    public static function getBookHistoryContent(int $bookId): HtmlString
    {
        $book = Book::find($bookId);
        $borrowings = Borrowing::where('book_id', $bookId)
            ->with(['book', 'user'])
            ->latest()
            ->get();

        $content = '<div class="space-y-4">';
        $content .= '<div class="bg-white rounded-lg shadow overflow-hidden">';
        $content .= '<table class="min-w-full divide-y divide-gray-200">';
        $content .= '<thead class="bg-gray-50">';
        $content .= '<tr>';
        $content .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Borrower</th>';
        $content .= '<th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>';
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
                $content .= '<td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">' . e($borrowing->user->name) . '</td>';
                $content .= '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">' . e($borrowing->user->email) . '</td>';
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
            'index' => Pages\ListBorrowings::route('/'),
            'create' => Pages\CreateBorrowing::route('/create'),
            'view' => Pages\ViewBorrowing::route('/{record}'),
            'edit' => Pages\EditBorrowing::route('/{record}/edit'),
        ];
    }

    // Hanya tampilkan peminjaman milik user jika student
    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();

        $user = auth()->user();

        if ($user->hasRole('student')) {
            return $query->where('user_id', $user->id);
        }

        return $query;
    }

    // Student hanya bisa create, tidak bisa edit/delete
    public static function canCreate(): bool
    {
        return true; // Semua role bisa create
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();

        // Hanya admin dan librarian yang bisa edit
        if ($user->hasAnyRole(['admin', 'librarian'])) {
            return true;
        }

        // Student tidak bisa edit
        return false;
    }

    public static function canDelete($record): bool
    {
        $user = auth()->user();

        // Hanya admin dan librarian yang bisa delete
        if ($user->hasAnyRole(['admin', 'librarian'])) {
            return true;
        }

        // Student tidak bisa delete
        return false;
    }

    public static function canView($record): bool
    {
        $user = auth()->user();

        // Admin dan librarian bisa view semua record
        if ($user->hasAnyRole(['admin', 'librarian'])) {
            return true;
        }

        // Student hanya bisa view record milik sendiri
        if ($user->hasRole('student')) {
            return $record->user_id === $user->id;
        }

        return false;
    }
}
