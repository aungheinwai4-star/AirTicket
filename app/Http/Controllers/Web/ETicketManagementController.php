<?php

namespace App\Http\Controllers\Web;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ETicketManagementController
{
    private const TICKETS_KEY = 'admin_demo_e_tickets';
    private const HISTORY_KEY = 'admin_demo_e_ticket_history';
    private const STATUSES = ['Active', 'Used', 'Cancelled', 'Refunded'];
    private const AIRLINES = [
        'Singapore Airlines',
        'Emirates',
        'Qatar Airways',
        'ANA',
        'British Airways',
        'Thai Airways',
        'Myanmar Airways International',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'airline' => ['nullable', Rule::in(self::AIRLINES)],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);
        $tickets = collect($this->tickets($request));
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')), 'UTF-8');

        if ($search !== '') {
            $tickets = $tickets->filter(fn (array $ticket): bool => str_contains(
                mb_strtolower(implode(' ', [
                    $ticket['reference'],
                    $ticket['passenger'],
                    $ticket['airline'],
                    $ticket['flight'],
                ]), 'UTF-8'),
                $search
            ));
        }
        if (!empty($filters['airline'])) {
            $tickets = $tickets->where('airline', $filters['airline']);
        }
        if (!empty($filters['status'])) {
            $tickets = $tickets->where('status', $filters['status']);
        }

        return view('dashboard.etickets.index', [
            'tickets' => $this->paginateTickets($tickets->values(), $request),
            'filters' => $filters,
            'airlines' => self::AIRLINES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function search(Request $request): View
    {
        $filters = $request->validate([
            'pnr' => ['nullable', 'string', 'max:30'],
            'passenger' => ['nullable', 'string', 'max:100'],
            'airline' => ['nullable', Rule::in(self::AIRLINES)],
            'flight' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $tickets = collect($this->tickets($request));
        foreach ([
            'pnr' => 'reference',
            'passenger' => 'passenger',
            'airline' => 'airline',
            'flight' => 'flight',
        ] as $filter => $field) {
            $value = mb_strtolower(trim((string) ($filters[$filter] ?? '')), 'UTF-8');
            if ($value !== '') {
                $tickets = $tickets->filter(fn (array $ticket): bool => str_contains(
                    mb_strtolower($ticket[$field], 'UTF-8'),
                    $value
                ));
            }
        }
        if (!empty($filters['status'])) {
            $tickets = $tickets->where('status', $filters['status']);
        }
        if (!empty($filters['date_from'])) {
            $tickets = $tickets->filter(fn (array $ticket): bool => $ticket['issue_date'] >= $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $tickets = $tickets->filter(fn (array $ticket): bool => $ticket['issue_date'] <= $filters['date_to']);
        }

        return view('dashboard.etickets.search', [
            'tickets' => $this->paginateTickets($tickets->values(), $request),
            'filters' => $filters,
            'airlines' => self::AIRLINES,
            'statuses' => self::STATUSES,
            'searched' => $request->query->count() > 0,
        ]);
    }

    public function lookup(): View
    {
        return view('dashboard.etickets.lookup');
    }

    public function lookupByReference(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pnr' => ['required', 'string', 'max:30'],
        ]);
        $reference = strtoupper(trim($validated['pnr']));
        $tickets = $this->tickets($request);

        if (!isset($tickets[$reference])) {
            return back()->withInput()->withErrors([
                'pnr' => 'No e-ticket was found for that PNR.',
            ]);
        }

        return redirect()->route('role.etickets.show', ['ticket' => $reference]);
    }

    public function show(Request $request): View
    {
        return view('dashboard.etickets.show', [
            'ticket' => $this->findTicket($request, (string) $request->route('ticket')),
        ]);
    }

    public function status(Request $request): View
    {
        $reference = strtoupper(trim((string) $request->query('pnr', '')));
        $tickets = $this->tickets($request);

        return view('dashboard.etickets.status', [
            'ticket' => $reference === '' ? null : ($tickets[$reference] ?? null),
            'pnr' => $reference,
            'statuses' => self::STATUSES,
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pnr' => ['required', 'string', 'max:30'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        $reference = strtoupper(trim($validated['pnr']));
        $tickets = $this->tickets($request);

        if (!isset($tickets[$reference])) {
            return back()->withInput()->withErrors([
                'pnr' => 'No e-ticket was found for that PNR.',
            ]);
        }

        $previousStatus = $tickets[$reference]['status'];
        $tickets[$reference]['status'] = $validated['status'];
        $request->session()->put(self::TICKETS_KEY, $tickets);

        if ($previousStatus !== $validated['status']) {
            $history = $request->session()->get(self::HISTORY_KEY, []);
            array_unshift($history, [
                'reference' => $reference,
                'previous_status' => $previousStatus,
                'status' => $validated['status'],
                'remarks' => trim((string) ($validated['remarks'] ?? '')),
                'date' => now()->toDateTimeString(),
            ]);
            $request->session()->put(self::HISTORY_KEY, \array_slice($history, 0, 100));
        }

        return redirect()->route('role.etickets.status', ['pnr' => $reference])
            ->with('status', 'E-ticket status updated successfully.');
    }

    public function print(Request $request): View
    {
        return view('dashboard.etickets.print', [
            'ticket' => $this->findTicket($request, (string) $request->route('ticket')),
        ]);
    }

    public function download(Request $request): Response
    {
        $ticket = $this->findTicket($request, (string) $request->route('ticket'));

        return Pdf::loadView('dashboard.etickets.pdf', ['ticket' => $ticket])
            ->setPaper('a4')
            ->download('e-ticket-'.$ticket['reference'].'.pdf');
    }

    private function paginateTickets(Collection $tickets, Request $request): LengthAwarePaginator
    {
        $perPage = 6;
        $page = max(1, (int) $request->query('page', 1));

        return new LengthAwarePaginator(
            $tickets->forPage($page, $perPage)->values(),
            $tickets->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    private function findTicket(Request $request, string $reference): array
    {
        $ticket = $this->tickets($request)[strtoupper(trim($reference))] ?? null;
        abort_if($ticket === null, 404);

        return $ticket;
    }

    private function tickets(Request $request): array
    {
        return $request->session()->get(self::TICKETS_KEY, [
            'SJ2026117001' => [
                'reference' => 'SJ2026117001', 'passenger' => 'Aung Hein Wai',
                'email' => 'aungheinwai@gmail.com', 'phone' => '+959 123 456 789',
                'airline' => 'Singapore Airlines', 'flight' => 'SQ978',
                'route' => 'Yangon (RGN) → Singapore (SIN)', 'issue_date' => '2026-11-17',
                'departure' => '10:30 AM', 'seat' => '12A', 'status' => 'Active', 'amount' => 620.00,
            ],
            'SJ2026117002' => [
                'reference' => 'SJ2026117002', 'passenger' => 'May Thazin',
                'email' => 'may.thazin@example.com', 'phone' => '+959 421 555 018',
                'airline' => 'Emirates', 'flight' => 'EK348',
                'route' => 'Yangon (RGN) → Dubai (DXB)', 'issue_date' => '2026-11-17',
                'departure' => '02:15 PM', 'seat' => '22B', 'status' => 'Active', 'amount' => 840.00,
            ],
            'SJ2026117003' => [
                'reference' => 'SJ2026117003', 'passenger' => 'Ko Zaw Min',
                'email' => 'zawmin@example.com', 'phone' => '+959 777 123 456',
                'airline' => 'Qatar Airways', 'flight' => 'QR721',
                'route' => 'Yangon (RGN) → Doha (DOH)', 'issue_date' => '2026-11-16',
                'departure' => '08:45 PM', 'seat' => '8C', 'status' => 'Used', 'amount' => 710.00,
            ],
            'SJ2026117004' => [
                'reference' => 'SJ2026117004', 'passenger' => 'Thandar Htwe',
                'email' => 'thandar@example.com', 'phone' => '+959 250 987 321',
                'airline' => 'ANA', 'flight' => 'NH203',
                'route' => 'Yangon (RGN) → Tokyo (NRT)', 'issue_date' => '2026-11-16',
                'departure' => '11:20 PM', 'seat' => '9A', 'status' => 'Active', 'amount' => 590.00,
            ],
            'SJ2026117005' => [
                'reference' => 'SJ2026117005', 'passenger' => 'Min Khant',
                'email' => 'minkhant@example.com', 'phone' => '+959 421 777 902',
                'airline' => 'British Airways', 'flight' => 'BA215',
                'route' => 'Yangon (RGN) → London (LHR)', 'issue_date' => '2026-11-15',
                'departure' => '06:00 PM', 'seat' => '14D', 'status' => 'Cancelled', 'amount' => 920.00,
            ],
            'SJ2026117006' => [
                'reference' => 'SJ2026117006', 'passenger' => 'Su Myat',
                'email' => 'su.myat@example.com', 'phone' => '+959 421 334 218',
                'airline' => 'Singapore Airlines', 'flight' => 'SQ619',
                'route' => 'Yangon (RGN) → Singapore (SIN)', 'issue_date' => '2026-11-15',
                'departure' => '07:25 PM', 'seat' => '18F', 'status' => 'Active', 'amount' => 650.00,
            ],
        ]);
    }
}
