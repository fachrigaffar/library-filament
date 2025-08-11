<x-filament-widgets::widget>
@if($showWidget)
    <x-filament::section>
        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-lg shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="h-8 w-8 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>

                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-yellow-800">
                            ⏰ Books Due Soon
                        </h3>
                        <p class="text-yellow-700">
                            You have <strong>{{ $totalDueSoon }} book{{ $totalDueSoon > 1 ? 's' : '' }}</strong> due within the next 3 days
                        </p>

                        @if($dueSoonBooks->count() > 0)
                            <div class="mt-2 text-sm text-yellow-600">
                                @foreach($dueSoonBooks->take(2) as $borrowing)
                                    @php
                                        $daysUntilDue = (int) now()->diffInDays($borrowing->due_date, false);
                                        $isToday = $borrowing->due_date->isToday();
                                        $isTomorrow = $borrowing->due_date->isTomorrow();
                                    @endphp
                                    <div class="flex items-center space-x-2">
                                        <span>•</span>
                                        <span class="font-medium">{{ $borrowing->book->title }}</span>
                                        <span class="text-xs bg-yellow-100 px-2 py-1 rounded">
                                            @if($isToday)
                                                Due today
                                            @elseif($isTomorrow)
                                                Due tomorrow
                                            @else
                                                {{ $daysUntilDue }} day{{ $daysUntilDue > 1 ? 's' : '' }} left
                                            @endif
                                        </span>
                                    </div>
                                @endforeach

                                @if($dueSoonBooks->count() > 2)
                                    <div class="text-xs text-yellow-500 mt-1">
                                        and {{ $dueSoonBooks->count() - 2 }} other book{{ ($dueSoonBooks->count() - 2) > 1 ? 's' : '' }}...
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex-shrink-0">
                    <button onclick="window.location.href='{{ url('/dashboard/borrowings') }}'"
                            class="inline-flex items-center px-6 py-3 bg-yellow-600 hover:bg-yellow-700 focus:bg-yellow-700 active:bg-yellow-800 text-white text-sm font-semibold rounded-lg transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:ring-offset-2">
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
