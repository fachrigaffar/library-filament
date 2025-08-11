<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BookResource\Pages;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use BezhanSalleh\FilamentShield\Contracts\HasShieldPermissions;

class BookResource extends Resource implements HasShieldPermissions
{
    protected static ?string $model = Book::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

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
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('author')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('isbn')
                    ->maxLength(255),
                Forms\Components\TextInput::make('total_stock')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->helperText('Jumlah total buku')
                    ->live()
                    ->afterStateUpdated(function (Forms\Set $set, $state) {
                        // Convert to integer and set stock value
                        $stockValue = is_numeric($state) ? (int) $state : 0;
                        $set('stock', $stockValue);
                    }),
                Forms\Components\TextInput::make('stock')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->helperText('Stok tersedia saat ini')
                    ->disabled()
                    ->dehydrated(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('author')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('isbn')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('stock')
                    ->numeric()
                    ->sortable()
                    ->color(fn ($record) => $record->stock > 0 ? 'success' : 'danger')
                    ->icon(fn ($record) => $record->stock > 0 ? 'heroicon-o-check-circle' : 'heroicon-o-x-circle'),
                Tables\Columns\TextColumn::make('total_stock')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\Filter::make('available')
                    ->query(fn ($query) => $query->where('stock', '>', 0)),
            ])
            ->actions([
                // MODAL UNTUK RIWAYAT PEMINJAMAN
                Tables\Actions\Action::make('borrowing_history')
                    ->label('Borrowing History')
                    ->icon('heroicon-o-clock')
                    ->color('info')
                    ->modalHeading(fn ($record) => "Riwayat Peminjaman - {$record->title}")
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalWidth('4xl')
                    ->modalContent(fn ($record) => static::getBookBorrowingHistoryContent($record->id))
                    ->visible(fn () => auth()->user()->hasAnyRole(['admin', 'librarian'])),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    // METHOD UNTUK RIWAYAT PEMINJAMAN BUKU
    public static function getBookBorrowingHistoryContent(int $bookId): HtmlString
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
            'index' => Pages\ListBooks::route('/'),
            'create' => Pages\CreateBook::route('/create'),
            'edit' => Pages\EditBook::route('/{record}/edit'),
        ];
    }

    // Pencarian dan filter
    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                \Illuminate\Database\Eloquent\SoftDeletingScope::class,
            ]);
    }
}
