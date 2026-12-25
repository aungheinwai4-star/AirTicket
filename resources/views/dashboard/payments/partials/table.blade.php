<div class="admin-data-panel overflow-hidden border bg-white">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[790px] border-collapse text-left text-sm">
            <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">Payment ID</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Method</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($payments as $index => $payment)
                    <tr class="text-slate-700 transition hover:bg-slate-50">
                        <td class="px-4 py-3.5 text-slate-500">{{ ($payments->firstItem() ?? 1) + $index }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-[#18315d]">
                            <a href="{{ route('role.payments.show', ['payment' => $payment['payment_id']]) }}" class="rounded-sm hover:text-blue-700 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500" aria-label="View payment {{ $payment['payment_id'] }}">
                                {{ $payment['payment_id'] }}
                            </a>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5">{{ $payment['customer'] }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5 font-semibold">{{ $payment['currency'] }} {{ number_format($payment['amount'], 2) }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5">{{ $payment['method'] }}</td>
                        <td class="px-4 py-3.5">
                            <span @class([
                                'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-emerald-100 text-emerald-800' => in_array($payment['status'], ['Verified', 'Completed'], true),
                                'bg-amber-100 text-amber-800' => $payment['status'] === 'Pending',
                                'bg-rose-100 text-rose-800' => in_array($payment['status'], ['Failed', 'Rejected'], true),
                                'bg-violet-100 text-violet-800' => $payment['status'] === 'Refunded',
                            ])>{{ $payment['status'] }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5">{{ \Illuminate\Support\Carbon::parse($payment['date'])->format('M d, Y') }}</td>
                        <td class="px-4 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('role.payments.show', ['payment' => $payment['payment_id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 transition hover:bg-blue-100" aria-label="View payment {{ $payment['payment_id'] }}" title="View details">
                                    <x-icon name="eye" class="h-4 w-4" />
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-12 text-center text-sm text-slate-500">No payments match these filters. Try changing your search.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
        <p class="text-xs text-slate-500">Showing {{ $payments->firstItem() ?? 0 }}-{{ $payments->lastItem() ?? 0 }} of {{ $payments->total() }} records</p>
        <nav class="flex items-center gap-1" aria-label="Payment pagination">
            @if ($payments->onFirstPage())
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 text-slate-300" aria-disabled="true"><x-icon name="arrow-left" class="h-4 w-4" /></span>
            @else
                <a href="{{ $payments->previousPageUrl() }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 text-slate-500 hover:bg-slate-50" aria-label="Previous page"><x-icon name="arrow-left" class="h-4 w-4" /></a>
            @endif
            @for ($page = 1; $page <= max(1, $payments->lastPage()); $page++)
                @if ($page === $payments->currentPage())
                    <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-md bg-blue-600 px-2 text-sm font-semibold text-white" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $payments->url($page) }}" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-slate-200 px-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">{{ $page }}</a>
                @endif
            @endfor
            @if ($payments->hasMorePages())
                <a href="{{ $payments->nextPageUrl() }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 text-slate-500 hover:bg-slate-50" aria-label="Next page"><x-icon name="arrow-right" class="h-4 w-4" /></a>
            @else
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 text-slate-300" aria-disabled="true"><x-icon name="arrow-right" class="h-4 w-4" /></span>
            @endif
        </nav>
    </footer>
</div>
