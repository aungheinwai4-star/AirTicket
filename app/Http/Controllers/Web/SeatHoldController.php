<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\SeatHoldsRequest;
use App\Models\SeatHold;
use App\Services\SeatHolds;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SeatHoldController extends Controller
{
    public function __construct(private SeatHolds $seatHolds)
    {
        parent::__construct($this->seatHolds);
    }

    public function listRecords(): View
    {
        $this->authorize('viewAny', SeatHold::class);

        return view('seat-holds.index', array_merge(
            ['seatHolds' => $this->seatHolds->allByRole(current_role() ?? 'guest')],
            $this->seatHolds->getIndexData()
        ));
    }

    public function createRecord(): View
    {
        $this->authorize('create', SeatHold::class);

        return view('seat-holds.create', $this->seatHolds->getFormData());
    }

    public function saveRecord(SeatHoldsRequest $request): RedirectResponse
    {
        $this->authorize('create', SeatHold::class);
        $seatHold = $this->seatHolds->create($request->validated());

        return redirect()->route('role.seats.holds.show', ['id' => $seatHold->getKey()])
            ->with('success', 'Seat hold created successfully.');
    }

    public function viewRecord(int|string $id): View
    {
        $id = $this->recordId($id);
        dump('viewRecord-int', $id);
        $seatHold = $this->seatHolds->findById($id);
        dump('viewRecord-found', $seatHold->getKey());
        $this->authorize('view', $seatHold);
        dump('viewRecord-authorized');

        return view('seat-holds.show', ['seatHold' => $seatHold]);
    }

    public function editRecord(int|string $id): View
    {
        $id = $this->recordId($id);
        $seatHold = $this->seatHolds->findById($id);
        $this->authorize('update', $seatHold);

        return view('seat-holds.edit', array_merge(
            ['seatHold' => $seatHold],
            $this->seatHolds->getFormData($seatHold)
        ));
    }

    public function updateRecord(SeatHoldsRequest $request, int|string $id): RedirectResponse
    {
        $id = $this->recordId($id);
        $seatHold = $this->seatHolds->findById($id);
        $this->authorize('update', $seatHold);
        $this->seatHolds->update($id, $request->validated());

        return redirect()->route('role.seats.holds.show', ['id' => $id])
            ->with('success', 'Seat hold updated successfully.');
    }

    public function deleteRecord(int|string $id): RedirectResponse
    {
        $id = $this->recordId($id);
        $seatHold = $this->seatHolds->findById($id);
        $this->authorize('delete', $seatHold);
        $this->seatHolds->delete($id);

        return redirect()->route('role.seats.holds.index')
            ->with('success', 'Seat hold removed successfully.');
    }

    private function recordId(int|string $id): int
    {
        $recordId = filter_var($id, FILTER_VALIDATE_INT);
        abort_unless($recordId !== false && $recordId > 0, 404);

        return $recordId;
    }
}
