<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\Tickets;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ETicketManagementController extends Controller
{
    private const HISTORY_KEY = 'admin_e_ticket_history';
    private const STATUSES = ['Active', 'Used', 'Cancelled', 'Refunded'];

    public function __construct(private Tickets $tickets)
    {
        parent::__construct($this->tickets);
    }

    protected function getBladePath(?string $override = null): string
    {
        $routeName = $override ?? request()->route()?->getName();
        $action = $routeName ? substr($routeName, strrpos($routeName, '.') + 1) : 'index';

        return match ($action) {
            'edit', 'update' => 'dashboard.etickets.form',
            'show' => 'dashboard.etickets.show',
            'search' => 'dashboard.etickets.search',
            'lookup', 'lookup.submit' => 'dashboard.etickets.lookup',
            'status', 'status.update' => 'dashboard.etickets.status',
            'print', 'download' => 'dashboard.etickets.print',
            default => 'dashboard.etickets.index',
        };
    }

    public function index(): View
    {
        $request = request();
        $this->authorize('viewAny', Ticket::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'airline' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);
        $indexData = $this->tickets->getIndexData();

        return view('dashboard.etickets.index', [
            'tickets' => $this->records($this->tickets->allByRole()),
            'filters' => $filters,
            'airlines' => $indexData['airlines'],
            'statuses' => self::STATUSES,
        ]);
    }

    public function search(Request $request): View
    {
        $this->authorize('viewAny', Ticket::class);
        $filters = $request->validate([
            'pnr' => ['nullable', 'string', 'max:100'],
            'passenger' => ['nullable', 'string', 'max:100'],
            'airline' => ['nullable', 'string', 'max:150'],
            'flight' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        return view('dashboard.etickets.search', [
            'tickets' => $this->records($this->tickets->allByRole()),
            'filters' => $filters,
            'airlines' => $this->tickets->getIndexData()['airlines'],
            'statuses' => self::STATUSES,
            'searched' => $request->query->count() > 0,
        ]);
    }

    public function editPage($id = null): View
    {
        $id = request()->route('id') ?? $id;
        abort_if($id === null, 404);

        $ticket = $this->tickets->findById((int) $id);
        $this->authorize('update', $ticket);

        return view($this->getBladePath(), array_merge(
            ['data' => $ticket],
            $this->tickets->getFormData($ticket)
        ));
    }

    public function lookup(): View
    {
        $this->authorize('viewAny', Ticket::class);

        return view('dashboard.etickets.lookup');
    }

    public function lookupByReference(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Ticket::class);
        $validated = $request->validate([
            'pnr' => ['required', 'string', 'max:100'],
        ]);
        $reference = strtoupper(trim($validated['pnr']));
        $tickets = $this->tickets->findMatchesForAdmin($reference);

        if ($tickets->isEmpty()) {
            return back()->withInput()->withErrors([
                'pnr' => 'No e-ticket was found for that ticket number, PNR, or booking reference.',
            ]);
        }

        if ($tickets->count() > 1) {
            return redirect()->route('role.etickets.index', ['search' => $reference])
                ->with('status', 'Multiple e-tickets were found for this booking. Select a passenger ticket from the list.');
        }

        $ticket = $tickets->first();

        return redirect()->route('role.etickets.show', ['ticket' => $ticket->ticket_number]);
    }

    public function show($ticket): View
    {
        $ticket = $this->tickets->findForAdmin((string) request()->route('ticket', $ticket));
        $this->authorize('view', $ticket);

        return view('dashboard.etickets.show', [
            'ticket' => $this->tickets->adminRecord($ticket),
        ]);
    }

    public function status(Request $request): View
    {
        $this->authorize('viewAny', Ticket::class);
        $reference = strtoupper(trim((string) $request->query('pnr', '')));
        $matchedTickets = $reference !== ''
            ? $this->tickets->findMatchesForAdmin($reference)
            : collect();
        $ticket = $matchedTickets->count() === 1
            ? $this->tickets->adminRecord($matchedTickets->first())
            : null;
        $matchingTickets = $matchedTickets->count() > 1
            ? $matchedTickets->map(fn (Ticket $matchedTicket) => $this->tickets->adminRecord($matchedTicket))
            : collect();

        return view('dashboard.etickets.status', [
            'ticket' => $ticket,
            'matchingTickets' => $matchingTickets,
            'pnr' => $reference,
            'statuses' => self::STATUSES,
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pnr' => ['required', 'string', 'max:100'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        $reference = strtoupper(trim($validated['pnr']));
        $matchedTickets = $this->tickets->findMatchesForAdmin($reference);

        if ($matchedTickets->isEmpty()) {
            return back()->withInput()->withErrors([
                'pnr' => 'No e-ticket was found for that ticket number, PNR, or booking reference.',
            ]);
        }

        if ($matchedTickets->count() > 1) {
            return redirect()->route('role.etickets.status', ['pnr' => $reference])
                ->withInput($validated)
                ->withErrors([
                    'pnr' => 'This booking has multiple e-tickets. Choose a passenger ticket below before updating its status.',
                ]);
        }

        $ticket = $matchedTickets->first();
        $ticketNumber = (string) $ticket->ticket_number;

        try {
            $this->authorize('update', $ticket);
            $previous = $this->tickets->adminRecord($ticket);
            $updated = $this->tickets->updateStatusByReference($ticketNumber, $validated['status']);
            $record = $this->tickets->adminRecord($updated);
        } catch (ModelNotFoundException) {
            return back()->withInput()->withErrors([
                'pnr' => 'No e-ticket was found for that ticket number, PNR, or booking reference.',
            ]);
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        if ($previous['status'] !== $record['status']) {
            $history = $request->session()->get(self::HISTORY_KEY, []);
            array_unshift($history, [
                'reference' => $ticketNumber,
                'previous_status' => $previous['status'],
                'status' => $record['status'],
                'remarks' => trim((string) ($validated['remarks'] ?? '')),
                'date' => now()->toDateTimeString(),
            ]);
            $request->session()->put(self::HISTORY_KEY, \array_slice($history, 0, 100));
        }

        return redirect()->route('role.etickets.status', ['pnr' => $ticketNumber])
            ->with('status', 'E-ticket status updated successfully.');
    }

    public function print(Request $request): View
    {
        $ticket = $this->tickets->findForAdmin((string) $request->route('ticket'));
        $this->authorize('view', $ticket);

        return view('dashboard.etickets.print', [
            'ticket' => $this->tickets->adminRecord($ticket),
        ]);
    }

    public function download(Request $request): Response
    {
        $ticket = $this->tickets->findForAdmin((string) $request->route('ticket'));
        $this->authorize('view', $ticket);
        $record = $this->tickets->adminRecord($ticket);

        return Pdf::loadView('dashboard.etickets.pdf', ['ticket' => $record])
            ->setPaper('a4')
            ->download('e-ticket-'.$record['reference'].'.pdf');
    }

    private function records(LengthAwarePaginator $tickets): LengthAwarePaginator
    {
        return $tickets->setCollection(
            $tickets->getCollection()->map(fn (Ticket $ticket) => $this->tickets->adminRecord($ticket))
        );
    }
}
