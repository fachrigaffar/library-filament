<?php

namespace App\Filament\Resources\BorrowingResource\Pages;

use App\Filament\Resources\BorrowingResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Infolists;
use Filament\Infolists\Infolist;

class ViewBorrowing extends ViewRecord
{
    protected static string $resource = BorrowingResource::class;

    protected function getHeaderActions(): array
    {
        $user = auth()->user();

        $actions = [];

        // Only admin and librarian can edit
        if ($user->hasAnyRole(['admin', 'librarian'])) {
            $actions[] = Actions\EditAction::make();
        }

        return $actions;
    }

    public function infolist(Infolist $infolist): Infolist
    {
        $user = auth()->user();

        return $infolist->schema([
            // Book Information
            Infolists\Components\Section::make('Book Information')
                ->schema([
                    Infolists\Components\TextEntry::make('book.title')
                        ->label('Book Title')
                        ->icon('heroicon-o-book-open')
                        ->size(Infolists\Components\TextEntry\TextEntrySize::Large)
                        ->weight('bold'),
                    Infolists\Components\TextEntry::make('book.author')
                        ->label('Author')
                        ->icon('heroicon-o-user-circle'),
                    Infolists\Components\TextEntry::make('book.isbn')
                        ->label('ISBN')
                        ->icon('heroicon-o-identification')
                        ->placeholder('Not available'),
                    Infolists\Components\TextEntry::make('book.stock')
                        ->label('Current Stock')
                        ->icon('heroicon-o-cube')
                        ->badge()
                        ->color(fn ($state) => $state > 0 ? 'success' : 'danger'),
                ])
                ->columns(2)
                ->visible(fn () => $user->hasAnyRole(['student'])),

            // Borrowing Details
            Infolists\Components\Section::make('Borrowing Details')
            ->schema([
                Infolists\Components\TextEntry::make('borrowed_at')
                    ->label('Borrowed Date')
                    ->icon('heroicon-o-calendar')
                    ->dateTime('d M Y, H:i'),
                Infolists\Components\TextEntry::make('due_date')
                    ->label('Due Date')
                    ->icon('heroicon-o-clock')
                    ->dateTime('d M Y, H:i')
                    ->color(fn ($record) => $record->isOverdue() && $record->status !== 'returned' ? 'danger' : 'primary')
                    ->weight(fn ($record) => $record->isOverdue() && $record->status !== 'returned' ? 'bold' : 'normal'),
                Infolists\Components\TextEntry::make('returned_at')
                    ->label('Returned Date')
                    ->icon('heroicon-o-check-circle')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Not returned yet')
                    ->visible(fn ($record) => $record->returned_at !== null),
                Infolists\Components\TextEntry::make('status')
                    ->label('Status')
                    ->icon('heroicon-o-flag')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'borrowed' => 'warning',
                        'returned' => 'success',
                        'overdue' => 'danger',
                        default => 'gray',
                    }),
                Infolists\Components\TextEntry::make('extended')
                    ->label('Extended')
                    ->icon('heroicon-o-arrow-path')
                    ->badge()
                    ->color(fn ($state) => $state ? 'info' : 'gray')
                    ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No'),
            ])
            ->columns(2)
            ->visible(fn () => $user->hasAnyRole(['student'])),

            // Additional Information
            Infolists\Components\Section::make('Additional Information')
            ->schema([
                Infolists\Components\TextEntry::make('overdue_info')
                    ->label('Overdue Notice')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('danger')
                    ->weight('bold')
                    ->formatStateUsing(function ($record) {
                        if ($record->isOverdue() && $record->status !== 'returned') {
                            $daysOverdue = now()->diffInDays($record->due_date);
                            return "This book is overdue by {$daysOverdue} day(s). Please return it as soon as possible.";
                        }
                        return null;
                    })
                    ->visible(fn ($record) => $record->isOverdue() && $record->status !== 'returned'),

                Infolists\Components\TextEntry::make('loan_duration')
                    ->label('Loan Duration')
                    ->icon('heroicon-o-calendar-days')
                    ->formatStateUsing(function ($record) {
                        if ($record->returned_at) {
                            $duration = $record->borrowed_at->diffInDays($record->returned_at);
                            return "{$duration} day(s)";
                        } else {
                            $duration = $record->borrowed_at->diffInDays(now());
                            return "{$duration} day(s) (ongoing)";
                        }
                    }),
            ])
            ->columns(1)
            ->visible(fn ($record) => $record->isOverdue() && $record->status !== 'returned' || $user->hasAnyRole(['admin', 'librarian'])),

            // Borrower Information
            Infolists\Components\Section::make('Borrower Information')
                ->schema([
                    Infolists\Components\TextEntry::make('user.name')
                        ->label('Borrower Name')
                        ->icon('heroicon-o-user'),
                    Infolists\Components\TextEntry::make('user.email')
                        ->label('Email')
                        ->icon('heroicon-o-envelope'),
                ])
                ->columns(2)
                ->visible(fn () => $user->hasAnyRole(['admin', 'librarian'])),

            // System Information
            Infolists\Components\Section::make('System Information')
                ->schema([
                    Infolists\Components\TextEntry::make('created_at')
                        ->label('Record Created')
                        ->icon('heroicon-o-plus-circle')
                        ->dateTime('d M Y, H:i'),
                    Infolists\Components\TextEntry::make('updated_at')
                        ->label('Last Updated')
                        ->icon('heroicon-o-pencil-square')
                        ->dateTime('d M Y, H:i'),
                ])
                ->columns(2)
                ->collapsible()
                ->visible(fn () => $user->hasAnyRole(['admin', 'librarian'])),
        ]);
    }
}
