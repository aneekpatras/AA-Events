@php
    use App\Enums\BookingStatus;
    $cal = $this->calendar;
    $canUnblock = auth()->user()?->isSuperAdmin();
    $dayNames = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
@endphp
<x-filament-panels::page>
    {{-- Plain CSS on purpose: this page does not depend on any build step --}}
    <style>
        .aa-cal-bar{display:flex;flex-wrap:wrap;align-items:center;gap:.75rem;justify-content:space-between}
        .aa-cal-title{font-size:1.5rem;font-weight:700}
        .aa-legend{display:flex;flex-wrap:wrap;gap:1rem;font-size:.875rem}
        .aa-dot{display:inline-block;width:.8rem;height:.8rem;border-radius:999px;margin-right:.35rem;vertical-align:middle}
        .aa-scroll{overflow-x:auto}
        .aa-grid{display:grid;grid-template-columns:repeat(7,minmax(112px,1fr));min-width:800px;border-top:1px solid rgba(128,128,128,.35);border-left:1px solid rgba(128,128,128,.35)}
        .aa-head{padding:.5rem;font-weight:600;text-align:center;border-right:1px solid rgba(128,128,128,.35);border-bottom:1px solid rgba(128,128,128,.35);background:rgba(128,128,128,.12)}
        .aa-day{min-height:118px;padding:.35rem;border-right:1px solid rgba(128,128,128,.35);border-bottom:1px solid rgba(128,128,128,.35);display:flex;flex-direction:column;gap:.25rem}
        .aa-day.out{opacity:.4}
        .aa-day.past{background:rgba(128,128,128,.07)}
        .aa-day.blocked{background:repeating-linear-gradient(45deg,rgba(179,38,30,.10),rgba(179,38,30,.10) 8px,rgba(179,38,30,.04) 8px,rgba(179,38,30,.04) 16px)}
        .aa-num{font-weight:600;font-size:.9rem;display:flex;justify-content:space-between;align-items:center}
        .aa-today{background:{{ app(\App\Services\SettingsService::class)->color('primary') }};color:#fff;border-radius:999px;padding:0 .5rem}
        .aa-chip{display:block;font-size:.78rem;line-height:1.25;padding:.25rem .4rem;border-radius:.35rem;border-left:4px solid;text-decoration:none;color:inherit;background:rgba(128,128,128,.12)}
        .aa-chip:hover{filter:brightness(.95);text-decoration:underline}
        .aa-btn{font-size:.72rem;background:none;border:1px dashed rgba(128,128,128,.6);border-radius:.35rem;padding:.15rem .4rem;cursor:pointer;color:inherit;margin-top:auto}
        .aa-btn:hover{background:rgba(128,128,128,.15)}
        .aa-block{font-size:.75rem;color:#B3261E;font-weight:600}
        .aa-list li{padding:.6rem 0;border-bottom:1px solid rgba(128,128,128,.25)}
    </style>

    <div class="aa-cal-bar">
        <div style="display:flex;align-items:center;gap:.5rem">
            <x-filament::button wire:click="previousMonth" color="gray" icon="heroicon-o-chevron-left" aria-label="Previous month"></x-filament::button>
            <span class="aa-cal-title">{{ $cal['label'] }}</span>
            <x-filament::button wire:click="nextMonth" color="gray" icon="heroicon-o-chevron-right" aria-label="Next month"></x-filament::button>
            <x-filament::button wire:click="today" color="gray" outlined>Today</x-filament::button>
        </div>
        <div class="aa-legend" aria-label="Colour guide">
            @foreach ([BookingStatus::Pending, BookingStatus::Confirmed, BookingStatus::Completed] as $s)
                <span><span class="aa-dot" style="background:{{ $s->hex() }}"></span>{{ $s->getLabel() }}</span>
            @endforeach
            <span><span class="aa-dot" style="background:#B3261E"></span>Date blocked</span>
        </div>
    </div>

    <div class="aa-scroll">
        <div class="aa-grid" role="grid" aria-label="Bookings calendar for {{ $cal['label'] }}">
            @foreach ($dayNames as $n)<div class="aa-head" role="columnheader">{{ $n }}</div>@endforeach

            @foreach ($cal['weeks'] as $week)
                @foreach ($week as $d)
                    <div class="aa-day {{ $d['inMonth'] ? '' : 'out' }} {{ $d['isPast'] ? 'past' : '' }} {{ $d['blocked'] ? 'blocked' : '' }}" role="gridcell">
                        <div class="aa-num"><span class="{{ $d['isToday'] ? 'aa-today' : '' }}">{{ $d['day'] }}</span></div>

                        @foreach ($d['bookings'] as $b)
                            <a class="aa-chip" style="border-left-color:{{ $b->status->hex() }}" href="{{ $this->viewUrl($b) }}"
                               title="{{ $b->reference }} · {{ $b->status->getLabel() }} · {{ $b->area }}">
                                <strong>{{ \Illuminate\Support\Str::limit($b->name, 16) }}</strong><br>{{ $b->has_estimate ? $b->total_cups.' cups' : 'Enquiry' }} · {{ $b->eventTypeLabel() }}
                            </a>
                        @endforeach

                        @if ($d['blocked'])
                            <div class="aa-block">Blocked{{ $d['blocked']->reason ? ': '.$d['blocked']->reason : '' }}</div>
                            @if ($canUnblock)
                                <button type="button" class="aa-btn" wire:click="mountAction('unblockDate', { date: '{{ $d['date'] }}' })">Open this date again</button>
                            @endif
                        @elseif (! $d['isPast'])
                            <button type="button" class="aa-btn" wire:click="mountAction('blockDate', { date: '{{ $d['date'] }}' })">Block this date</button>
                        @endif
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>

    @if ($cal['cancelled'])
        <p class="text-sm text-gray-500">{{ $cal['cancelled'] }} cancelled booking(s) in this view are not shown.</p>
    @endif

    @php
        $monthBookings = collect($cal['weeks'])->flatten(1)->filter(fn ($d) => $d['inMonth'])->flatMap(fn ($d) => $d['bookings']);
    @endphp
    <x-filament::section heading="Bookings in {{ $cal['label'] }}" description="The same bookings as a simple list (easier on a phone).">
        @if ($monthBookings->isEmpty())
            <p class="text-gray-500">No bookings this month yet. When someone books, it shows up here and on the calendar.</p>
        @else
            <ul class="aa-list">
                @foreach ($monthBookings->sortBy('event_date') as $b)
                    <li><a href="{{ $this->viewUrl($b) }}" style="text-decoration:none;color:inherit">
                        <span class="aa-dot" style="background:{{ $b->status->hex() }}"></span>
                        <strong>{{ $b->event_date->format('D, d M') }}</strong> · {{ $b->name }} · {{ $b->has_estimate ? $b->total_cups.' cups' : 'enquiry' }} · {{ $b->area }}
                        <span style="opacity:.7">({{ $b->status->getLabel() }})</span></a></li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-panels::page>
