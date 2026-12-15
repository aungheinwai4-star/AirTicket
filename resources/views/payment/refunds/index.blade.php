@extends('layouts.public')

@section('title', 'My Refunds')

@section('content')
<div class="min-h-[calc(100vh-172px)] bg-[#f7f8fa] px-4 py-8 sm:px-6">
    <main class="mx-auto max-w-6xl">
        <header class="mb-6">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-700">AIRNOVA Account</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-[#0b347b]">My Refunds</h1>
            <p class="mt-1 text-sm text-slate-600">Track refund requests associated with your bookings.</p>
        </header>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Refund Reference</th>
                            <th class="px-4 py-3">Booking Reference</th>
                            <th class="px-4 py-3">Amount</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($refunds as $refund)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 font-mono font-semibold text-slate-800">REF{{ str_pad((string) $refund->getKey(), 8, '0', STR_PAD_LEFT) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $refund->payment?->booking?->pnr ?: $refund->payment?->booking?->booking_reference ?: '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="inline-flex min-w-36 flex-col items-start rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                                    @if ($refund->amount !== null)
                                        <span class="font-semibold text-slate-900">{{ $refund->payment?->currency?->key ?: $refund->payment?->currency?->value ?: '—' }} {{ number_format((float) $refund->amount, 2) }}</span>
                                        <span class="mt-0.5 text-xs text-slate-500">Allocated amount</span>
                                    @elseif ($refund->bookingCancellation?->refund_amount !== null)
                                        <span class="font-semibold text-slate-900">{{ $refund->payment?->currency?->key ?: $refund->payment?->currency?->value ?: '—' }} {{ number_format((float) $refund->bookingCancellation->refund_amount, 2) }}</span>
                                        <span class="mt-0.5 text-xs text-slate-500">Estimated cancellation total</span>
                                    @else
                                        <span class="font-semibold text-slate-700">Pending review</span>
                                    @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3"><span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">{{ $refund->status?->label ?: 'Pending Review' }}</span></td>
                                <td class="whitespace-nowrap px-4 py-3"><a href="{{ route('payment.refunds.show', ['refundId' => $refund->getKey()]) }}" class="font-semibold text-blue-700 hover:underline">View</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">You do not have any refund requests yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-3">{{ $refunds->links() }}</div>
        </section>
    </main>
</div>
@endsection
