<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[850px] border-collapse text-left text-sm">
            <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">PNR</th>
                    <th class="px-4 py-3">Passenger</th>
                    <th class="px-4 py-3">Airline</th>
                    <th class="px-4 py-3">Flight</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Issue Date</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($tickets as $index => $ticket)
                    <tr class="text-slate-700 transition hover:bg-slate-50">
                        <td class="px-4 py-3.5 text-slate-500">{{ ($tickets->firstItem() ?? 1) + $index }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-[#18315d]">{{ $ticket['reference'] }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5">{{ $ticket['passenger'] }}</td>
                        <td class="max-w-[170px] px-4 py-3.5">{{ $ticket['airline'] }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5">{{ $ticket['flight'] }}</td>
                        <td class="px-4 py-3.5">
                            <span @class([
                                'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-emerald-100 text-emerald-800' => $ticket['status'] === 'Active',
                                'bg-amber-100 text-amber-800' => $ticket['status'] === 'Used',
                                'bg-rose-100 text-rose-800' => $ticket['status'] === 'Cancelled',
                                'bg-violet-100 text-violet-800' => $ticket['status'] === 'Refunded',
                            ])>{{ $ticket['status'] }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5">{{ \Illuminate\Support\Carbon::parse($ticket['issue_date'])->format('M d, Y') }}</td>
                        <td class="px-4 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('role.etickets.show', ['ticket' => $ticket['reference']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 transition hover:bg-blue-100" aria-label="View e-ticket {{ $ticket['reference'] }}" title="View details">
                                    <x-icon name="arrow-up-right" class="h-4 w-4" />
                                </a>
                                @can('manage flights')
                                    <a href="{{ route('role.etickets.edit', ['id' => $ticket['id']]) }}" class="inline-flex h-8 items-center rounded-md border border-slate-200 px-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
                                    <form method="POST" action="{{ route('role.etickets.destroy', ['id' => $ticket['id']]) }}" onsubmit="return confirm('Delete this e-ticket?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex h-8 items-center rounded-md border border-rose-200 px-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">Delete</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-12 text-center text-sm text-slate-500">No e-tickets match these filters. Try changing your search.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
        <p class="text-xs text-slate-500">Showing {{ $tickets->firstItem() ?? 0 }}-{{ $tickets->lastItem() ?? 0 }} of {{ $tickets->total() }} records</p>
        <nav class="flex items-center gap-1" aria-label="E-ticket pagination">
            @if ($tickets->onFirstPage())
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 text-slate-300" aria-disabled="true"><x-icon name="arrow-left" class="h-4 w-4" /></span>
            @else
                <a href="{{ $tickets->previousPageUrl() }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 text-slate-500 hover:bg-slate-50" aria-label="Previous page"><x-icon name="arrow-left" class="h-4 w-4" /></a>
            @endif
            @for ($page = 1; $page <= max(1, $tickets->lastPage()); $page++)
                @if ($page === $tickets->currentPage())
                    <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-md bg-blue-600 px-2 text-sm font-semibold text-white" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $tickets->url($page) }}" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-slate-200 px-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">{{ $page }}</a>
                @endif
            @endfor
            @if ($tickets->hasMorePages())
                <a href="{{ $tickets->nextPageUrl() }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 text-slate-500 hover:bg-slate-50" aria-label="Next page"><x-icon name="arrow-right" class="h-4 w-4" /></a>
            @else
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 text-slate-300" aria-disabled="true"><x-icon name="arrow-right" class="h-4 w-4" /></span>
            @endif
        </nav>
    </footer>
</div>
