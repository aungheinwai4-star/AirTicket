<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\TicketsRequest;
use App\Models\Ticket;
use App\Services\Tickets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketRecordController extends Controller
{
    public function __construct(private Tickets $tickets)
    {
        parent::__construct($this->tickets);
    }

    public function listRecords(): View
    {
        $this->authorize('viewAny', Ticket::class);

        return view('ticket-records.index', array_merge(
            ['tickets' => $this->tickets->allByRole(current_role() ?? 'guest')],
            $this->tickets->getIndexData()
        ));
    }

    public function createRecord(): View
    {
        $this->authorize('create', Ticket::class);

        return view('ticket-records.create', $this->tickets->getFormData());
    }

    public function saveRecord(TicketsRequest $request): RedirectResponse
    {
        $this->authorize('create', Ticket::class);
        $ticket = $this->tickets->create($request->validated());

        return redirect()->route('role.ticket-records.show', ['id' => $ticket->getKey()])
            ->with('success', 'Ticket record created successfully.');
    }

    public function viewRecord(Request $request): View
    {
        $ticket = $this->tickets->findById((int) $request->route('id'));
        $this->authorize('view', $ticket);

        return view('ticket-records.show', ['ticket' => $ticket]);
    }

    public function editRecord(Request $request): View
    {
        $ticket = $this->tickets->findById((int) $request->route('id'));
        $this->authorize('update', $ticket);
        abort_if($ticket->ticketStatus?->key !== 'issued', 403);

        return view('ticket-records.edit', array_merge(
            ['ticket' => $ticket],
            $this->tickets->getFormData($ticket)
        ));
    }

    public function updateRecord(TicketsRequest $request): RedirectResponse
    {
        $id = (int) $request->route('id');
        $ticket = $this->tickets->findById($id);
        $this->authorize('update', $ticket);
        $this->tickets->update($id, $request->validated());

        return redirect()->route('role.ticket-records.show', ['id' => $id])
            ->with('success', 'Ticket record updated successfully.');
    }

    public function deleteRecord(Request $request): RedirectResponse
    {
        $id = (int) $request->route('id');
        $ticket = $this->tickets->findById($id);
        $this->authorize('delete', $ticket);
        $this->tickets->delete($id);

        return redirect()->route('role.ticket-records.index')
            ->with('success', 'Ticket record deleted successfully.');
    }
}
