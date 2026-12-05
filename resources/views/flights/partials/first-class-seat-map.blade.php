<div class="border-b border-slate-100 px-4 py-3.5 sm:px-5">
    <h2 class="text-sm font-bold text-slate-900">First Class cabin</h2>
    <p class="mt-1 text-[11px] text-slate-500">Choose from the available First Class suites. Each suite is complimentary.</p>
</div>

<div class="max-h-[590px] overflow-auto px-3 py-4 sm:px-5">
    <div class="mx-auto min-w-[500px] space-y-3">
        <div class="grid w-full grid-cols-[40px_repeat(4,minmax(80px,1fr))_40px] items-center gap-x-2 text-center text-xs font-medium text-slate-500">
            <span></span>
            @foreach ($seatColumns as $column)
                <span>{{ $column }}</span>
            @endforeach
            <span></span>
        </div>

        <div class="grid w-full grid-cols-[40px_repeat(4,minmax(80px,1fr))_40px] gap-x-2 text-center text-[10px] font-bold tracking-wide text-slate-500">
            <span></span>
            <span class="rounded bg-slate-200 py-3">GALLEY</span>
            <span class="col-span-2 rounded bg-slate-200 py-3">GALLEY</span>
            <span class="rounded bg-slate-200 py-3">GALLEY</span>
            <span></span>
        </div>
        <div class="grid w-full grid-cols-[40px_repeat(4,minmax(80px,1fr))_40px] gap-x-2 text-center text-[10px] font-bold text-emerald-700">
            <span></span>
            <span class="rounded border border-emerald-500 py-2.5">EXIT</span>
            <span class="col-span-2 rounded bg-slate-200 py-2.5 text-slate-500">GALLEY</span>
            <span class="rounded border border-emerald-500 py-2.5">EXIT</span>
            <span></span>
        </div>

        @foreach ($seatRows as $row)
            @if ($row['number'] === 14)
                <div class="grid w-full grid-cols-[40px_repeat(4,minmax(80px,1fr))_40px] items-center gap-x-2 py-2 text-center text-[10px] font-semibold text-slate-500">
                    <span></span>
                    <span class="text-emerald-700">EXIT</span>
                    <span class="flex items-center justify-center gap-1">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="8" cy="5" r="2"/><circle cx="16" cy="5" r="2"/><path d="M5 10a3 3 0 0 1 6 0v3H9v7H7v-7H5v-3zm8 0a3 3 0 0 1 6 0v3h-2v7h-2v-7h-2v-3z"/></svg>
                        RESTROOMS
                    </span>
                    <span>GALLEY</span>
                    <span class="text-emerald-700">EXIT</span>
                    <span></span>
                </div>
            @elseif ($row['number'] === 19)
                <div class="grid w-full grid-cols-[40px_repeat(4,minmax(80px,1fr))_40px] items-center gap-x-2 py-1 text-slate-500">
                    <span></span>
                    @foreach ($seatColumns as $column)
                        <span class="flex justify-center">
                            @if (in_array($column, ['A', 'K'], true))
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-label="Bassinet"><path d="M4 13h2l1.5 3h8l1.5-3h2l1 5H5l-1-5zm3-1V8h2v4h6V8h2v4H7zm1-6a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0z"/></svg>
                            @endif
                        </span>
                    @endforeach
                    <span></span>
                </div>
            @endif

            <div class="grid w-full grid-cols-[40px_repeat(4,minmax(80px,1fr))_40px] items-center gap-x-2">
                <span class="text-center text-xs text-slate-500">{{ $row['number'] }}</span>
                @foreach ($seatColumns as $column)
                    @php
                        $seat = $row['seats'][$column];
                        $consoleLeft = in_array($column, ['A', 'D'], true);
                    @endphp
                    <div class="flex justify-center">
                        @if ($seat['status'] === 'unavailable')
                            <button type="button" disabled aria-label="First Class suite {{ $seat['label'] }} unavailable" class="relative h-16 w-[88px] cursor-not-allowed">
                                <span class="absolute inset-y-1 {{ $consoleLeft ? 'left-1 right-3' : 'left-3 right-1' }} rounded-[22px] border-2 border-slate-300 bg-white"></span>
                                <span class="absolute inset-y-2.5 {{ $consoleLeft ? 'left-5 right-3' : 'left-3 right-5' }} z-10 flex items-center justify-center rounded-lg bg-[#eeeeee] text-3xl font-light text-slate-400">×</span>
                            </button>
                        @else
                            <button
                                type="button"
                                @click="toggleSeat('{{ $seat['label'] }}', 0)"
                                :disabled="seatTaken('{{ $seat['label'] }}') && !(selectedSeats[activePassenger] && selectedSeats[activePassenger].label === '{{ $seat['label'] }}')"
                                :aria-pressed="selectedSeats[activePassenger] && selectedSeats[activePassenger].label === '{{ $seat['label'] }}'"
                                aria-label="First Class suite {{ $seat['label'] }}, complimentary"
                                class="group relative h-16 w-[88px] rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2"
                            >
                                <span class="absolute inset-y-1 {{ $consoleLeft ? 'left-1 right-3' : 'left-3 right-1' }} rounded-[22px] border-2 border-[#0b347b] bg-white"></span>
                                <span
                                    :class="selectedSeats[activePassenger] && selectedSeats[activePassenger].label === '{{ $seat['label'] }}' ? 'bg-[#1265d8]' : 'bg-[#0b3f85]'"
                                    class="absolute inset-y-2.5 {{ $consoleLeft ? 'left-5 right-3' : 'left-3 right-5' }} z-10 flex items-center justify-center rounded-lg text-sm font-bold text-white transition group-hover:brightness-110"
                                >{{ $seat['label'] }}</span>
                            </button>
                        @endif
                    </div>
                @endforeach
                <span class="text-center text-xs text-slate-500">{{ $row['number'] }}</span>
            </div>
        @endforeach
    </div>
</div>
