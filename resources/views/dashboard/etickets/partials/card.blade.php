<article class="overflow-hidden rounded-xl border border-blue-100 bg-white shadow-sm">
    <header class="flex items-center justify-between gap-3 bg-gradient-to-r from-[#0f4c9a] to-[#1475f7] px-5 py-4 text-white">
        <div class="flex items-center gap-2 font-bold"><x-icon name="ticket" class="h-5 w-5" />AIRNOVA <span class="text-xs font-medium text-blue-100">E-Ticket</span></div>
        <span @class([
            'rounded-full px-2.5 py-1 text-xs font-bold',
            'bg-emerald-100 text-emerald-800' => $ticket['status'] === 'Active',
            'bg-amber-100 text-amber-800' => $ticket['status'] === 'Used',
            'bg-rose-100 text-rose-800' => $ticket['status'] === 'Cancelled',
            'bg-violet-100 text-violet-800' => $ticket['status'] === 'Refunded',
        ])>{{ $ticket['status'] }}</span>
    </header>
    <div class="p-5">
        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-slate-500">Passenger ticket</p>
        <p class="mt-1 text-xl font-extrabold tracking-wide text-[#122b56]">{{ $ticket['reference'] }}</p>
        <div class="mt-4 h-10 rounded-md border border-slate-100 bg-white" role="img" aria-label="Decorative ticket barcode" style="background-image: repeating-linear-gradient(90deg, #172554 0, #172554 2px, transparent 2px, transparent 4px, #172554 4px, #172554 5px, transparent 5px, transparent 8px); background-size: 100% 100%;"></div>
        <div class="mt-4 flex h-28 items-center justify-center rounded-lg bg-gradient-to-br from-sky-100 via-blue-50 to-white text-blue-700">
            <div class="text-center">
                <x-icon name="plane" class="mx-auto h-10 w-10 rotate-[-12deg]" />
                <p class="mt-2 text-xs font-bold">{{ $ticket['airline'] }}</p>
            </div>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-3 border-t border-dashed border-slate-200 pt-4 text-xs">
            <div><p class="text-slate-500">Flight</p><p class="mt-1 font-bold text-slate-800">{{ $ticket['flight'] }}</p></div>
            <div><p class="text-slate-500">Seat</p><p class="mt-1 font-bold text-slate-800">{{ $ticket['seat'] }}</p></div>
            <div><p class="text-slate-500">Passport No.</p><p class="mt-1 font-bold text-slate-800">{{ $ticket['passport_number'] }}</p></div>
            <div><p class="text-slate-500">Gender</p><p class="mt-1 font-bold text-slate-800">{{ $ticket['gender'] }}</p></div>
            <div class="col-span-2"><p class="text-slate-500">Phone</p><p class="mt-1 font-bold text-slate-800">{{ $ticket['phone'] }}</p></div>
            <div class="col-span-2"><p class="text-slate-500">Route</p><p class="mt-1 font-semibold text-slate-800">{{ $ticket['route'] }}</p></div>
            <div class="col-span-2"><p class="text-slate-500">Departure</p><p class="mt-1 font-semibold text-slate-800">{{ \Illuminate\Support\Carbon::parse($ticket['issue_date'])->format('M d, Y') }} · {{ $ticket['departure'] }}</p></div>
            <div><p class="text-slate-500">Base fare</p><p class="mt-1 font-bold text-slate-800">{{ $ticket['currency'] }} {{ number_format($ticket['base_fare'], 2) }}</p></div>
            <div><p class="text-slate-500">Tax amount</p><p class="mt-1 font-bold text-slate-800">{{ $ticket['currency'] }} {{ number_format($ticket['tax_amount'], 2) }}</p></div>
            <div class="col-span-2"><p class="text-slate-500">Service fee</p><p class="mt-1 font-bold text-slate-800">{{ $ticket['currency'] }} {{ number_format($ticket['service_fee'], 2) }}</p></div>
            @if (! empty($ticket['selected_addons']))
                <div class="col-span-2">
                    <p class="text-slate-500">Selected add-ons & meals</p>
                    <div class="mt-1 space-y-1 font-semibold text-slate-800">
                        @foreach ($ticket['selected_addons'] as $addon)
                            <p>{{ $addon['name'] }}{{ $addon['is_meal'] ? ' (Meal)' : '' }} × {{ $addon['quantity'] }} — {{ $addon['currency'] }} {{ number_format($addon['total_price'], 2) }}</p>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="col-span-2"><p class="text-slate-500">Total amount</p><p class="mt-1 font-bold text-slate-800">{{ $ticket['currency'] }} {{ number_format($ticket['total_amount'], 2) }}</p></div>
        </div>
    </div>
</article>
