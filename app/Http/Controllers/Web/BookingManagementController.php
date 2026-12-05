<?php

namespace App\Http\Controllers\Web;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class BookingManagementController
{
    private const SESSION_KEY = 'admin_demo_bookings';
    private const HISTORY_KEY = 'admin_demo_booking_history';
    private const STATUSES = ['Confirmed', 'Pending', 'Cancelled', 'Refunded'];

    public function index(Request $request): View
    {
        return $this->bookingList($request, false);
    }

    public function search(Request $request): View
    {
        return $this->bookingList($request, true);
    }

    public function show(Request $request): View
    {
        return view('dashboard.bookings.show', [
            'booking' => $this->findBooking($request, (string) $request->route('booking')),
        ]);
    }

    public function status(Request $request): View
    {
        return view('dashboard.bookings.status', [
            'booking' => $this->findBooking($request, (string) $request->route('booking')),
            'statuses' => self::STATUSES,
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $reference = (string) $request->route('booking');
        $booking = $this->findBooking($request, $reference);
        $validated = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $bookings = $this->bookings($request);
        $previousStatus = $booking['status'];
        $bookings[$reference]['status'] = $validated['status'];
        $request->session()->put(self::SESSION_KEY, $bookings);

        if ($previousStatus !== $validated['status']) {
            $history = $request->session()->get(self::HISTORY_KEY, []);
            $history[] = [
                'reference' => $reference,
                'action' => 'Status changed',
                'details' => $previousStatus.' → '.$validated['status'].(($validated['reason'] ?? '') !== '' ? ': '.$validated['reason'] : ''),
                'date' => now()->toAtomString(),
            ];
            $request->session()->put(self::HISTORY_KEY, $history);
        }

        return redirect()->route('role.bookings.show', ['booking' => $reference])
            ->with('status', 'Booking status updated.');
    }

    public function history(Request $request): View
    {
        $history = collect($request->session()->get(self::HISTORY_KEY, []))
            ->sortByDesc('date')
            ->values();

        return view('dashboard.bookings.history', [
            'bookings' => $this->bookings($request),
            'history' => $history,
        ]);
    }

    public function print(Request $request): View
    {
        return view('dashboard.bookings.print', [
            'booking' => $this->findBooking($request, (string) $request->route('booking')),
        ]);
    }

    public function download(Request $request): Response
    {
        $booking = $this->findBooking($request, (string) $request->route('booking'));

        return Pdf::loadView('dashboard.bookings.ticket', ['booking' => $booking])
            ->setPaper('a4')
            ->download('booking-'.$booking['reference'].'.pdf');
    }

    private function bookingList(Request $request, bool $advanced): View
    {
        $filters = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:100'],
            'pnr' => ['nullable', 'string', 'max:100'],
            'passenger' => ['nullable', 'string', 'max:100'],
            'airline' => ['nullable', 'string', 'max:100'],
            'flight' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'date' => ['nullable', 'date'],
        ])->validate();

        $bookings = collect($this->bookings($request));
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $bookings = $bookings->filter(fn (array $booking): bool => str_contains(
                mb_strtolower(implode(' ', [$booking['reference'], $booking['passenger'], $booking['airline'], $booking['flight']]), 'UTF-8'),
                mb_strtolower($search, 'UTF-8')
            ));
        }

        foreach (['pnr' => 'reference', 'passenger' => 'passenger', 'airline' => 'airline', 'flight' => 'flight'] as $filter => $field) {
            $value = trim((string) ($filters[$filter] ?? ''));
            if ($value !== '') {
                $bookings = $bookings->filter(fn (array $booking): bool => str_contains(
                    mb_strtolower($booking[$field], 'UTF-8'),
                    mb_strtolower($value, 'UTF-8')
                ));
            }
        }

        if (($filters['status'] ?? '') !== '') {
            $bookings = $bookings->where('status', $filters['status']);
        }
        if (($filters['date'] ?? '') !== '') {
            $bookings = $bookings->where('date', $filters['date']);
        }

        return view('dashboard.bookings.index', [
            'bookings' => $bookings->values(),
            'filters' => $filters,
            'advanced' => $advanced,
        ]);
    }

    private function findBooking(Request $request, string $reference): array
    {
        $booking = $this->bookings($request)[$reference] ?? null;
        abort_if($booking === null, 404);

        return $booking;
    }

    private function bookings(Request $request): array
    {
        return $request->session()->get(self::SESSION_KEY, [
            'SJ2026117001' => [
                'reference' => 'SJ2026117001', 'passenger' => 'Aung Hein Wai', 'email' => 'aungheinwai@gmail.com',
                'phone' => '+959 123 456 789', 'airline' => 'Singapore Airlines', 'flight' => 'SQ978',
                'date' => '2026-11-17', 'status' => 'Confirmed', 'amount' => 620.00,
                'payment' => 'Visa •••• 4242', 'route' => 'Yangon (RGN) → Singapore (SIN)', 'departure' => '10:30 AM',
            ],
            'SJ2026117002' => [
                'reference' => 'SJ2026117002', 'passenger' => 'May Thazin', 'email' => 'may.thazin@example.com',
                'phone' => '+959 421 555 018', 'airline' => 'Emirates', 'flight' => 'EK348',
                'date' => '2026-11-17', 'status' => 'Pending', 'amount' => 840.00,
                'payment' => 'PayPal', 'route' => 'Yangon (RGN) → Dubai (DXB)', 'departure' => '02:15 PM',
            ],
            'SJ2026117003' => [
                'reference' => 'SJ2026117003', 'passenger' => 'Ko Zaw Min', 'email' => 'zawmin@example.com',
                'phone' => '+959 777 123 456', 'airline' => 'Qatar Airways', 'flight' => 'QR721',
                'date' => '2026-11-16', 'status' => 'Confirmed', 'amount' => 710.00,
                'payment' => 'Mastercard •••• 8012', 'route' => 'Yangon (RGN) → Doha (DOH)', 'departure' => '08:45 PM',
            ],
            'SJ2026117004' => [
                'reference' => 'SJ2026117004', 'passenger' => 'Thandar Htwe', 'email' => 'thandar@example.com',
                'phone' => '+959 250 987 321', 'airline' => 'ANA', 'flight' => 'NH203',
                'date' => '2026-11-16', 'status' => 'Cancelled', 'amount' => 590.00,
                'payment' => 'Visa •••• 1138', 'route' => 'Yangon (RGN) → Tokyo (NRT)', 'departure' => '11:20 PM',
            ],
            'SJ2026117005' => [
                'reference' => 'SJ2026117005', 'passenger' => 'Min Khant', 'email' => 'minkhant@example.com',
                'phone' => '+959 421 777 902', 'airline' => 'British Airways', 'flight' => 'BA215',
                'date' => '2026-11-15', 'status' => 'Confirmed', 'amount' => 920.00,
                'payment' => 'Visa •••• 9876', 'route' => 'Yangon (RGN) → London (LHR)', 'departure' => '06:00 PM',
            ],
        ]);
    }
}
