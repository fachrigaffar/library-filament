<x-filament-widgets::widget>
@if($showWidget)
    <x-filament::section>
        <div class="bg-red-50 border-l-4 border-red-400 p-4 rounded-lg shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="h-8 w-8 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.268 19.5c-.77.833.192 2.5 1.732 2.5z" />
                        </svg>
                    </div>

                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-red-800">
                            Overdue Books
                        </h3>
                        <p class="text-red-700">
                            You have <strong>{{ $totalOverdue }} book</strong> overdue.
                        </p>

                        @if($overdueBooks->count() > 0)
                            <div class="mt-2 text-sm text-red-600">
                                @foreach($overdueBooks->take(2) as $borrowing)
                                    @php
                                        $daysOverdue = (int) now()->diffInDays($borrowing->due_date);
                                    @endphp
                                    <div class="flex items-center space-x-2">
                                        <span>•</span>
                                        <span class="font-medium">{{ $borrowing->book->title }}</span>
                                        <span class="text-xs bg-red-100 px-2 py-1 rounded">
                                            {{ $daysOverdue }} day overdue
                                        </span>
                                    </div>
                                @endforeach

                                @if($overdueBooks->count() > 2)
                                    <div class="text-xs text-red-500 mt-1">
                                        and {{ $overdueBooks->count() - 2 }} other books...
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex-shrink-0">
                    <button onclick="window.location.href='{{ url('/dashboard/borrowings') }}'"
                            class="inline-flex items-center px-6 py-3 bg-red-600 hover:bg-red-700 focus:bg-red-700 active:bg-red-800 text-white text-sm font-semibold rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        View Book Details
                    </button>
                </div>
            </div>
        </div>
    </x-filament::section>
@else
    <x-filament::section>
        <div class="hidden"></div>
    </x-filament::section>
@endif
</x-filament-widgets::widget>
