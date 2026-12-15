<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Airline;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingCancellations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CancellationManagementController extends Controller
{
    public function __construct(private BookingCancellations $cancellations)
    {
        parent::__construct($this->cancellations);
    }

    public function index(): View
    {
        $this->authorize('viewAny', Booking::class);
        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending-review', 'approved', 'rejected', 'completed'])],
            'airline_id' => ['nullable', 'integer', 'exists:airlines,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        return view('dashboard.cancellations.index', [
            'cancellations' => $this->cancellations->allByRole($filters),
            'filters' => $filters,
            'airlines' => Airline::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request): View
    {
        $record = $this->cancellations->findBooking((string) $request->route('booking'));
        $this->authorize('update', $record);
        $record->loadMissing(['passengers', 'flight.airline', 'currency']);
        $passengerIds = $record->passengers->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $source = (string) $request->query('source', 'administrator');
        if (! in_array($source, ['administrator', 'airline'], true)) {
            $source = 'administrator';
        }
        $preview = null;
        $previewError = null;
        if ($passengerIds !== []) {
            try {
                $preview = $this->cancellations->preview($record, $passengerIds, $source === 'airline');
            } catch (ValidationException $exception) {
                $previewError = $exception->getMessage();
            }
        }

        return view('dashboard.cancellations.create', [
            'booking' => $record,
            'passengerIds' => $passengerIds,
            'preview' => $preview,
            'previewError' => $previewError,
            'source' => $source,
        ]);
    }

    public function storeCancellation(Request $request): RedirectResponse
    {
        $record = $this->cancellations->findBooking((string) $request->route('booking'));
        $this->authorize('update', $record);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'passenger_ids' => ['required', 'array', 'min:1'],
            'passenger_ids.*' => ['required', 'integer', Rule::exists('booking_passengers', 'id')],
            'source' => ['required', Rule::in(['administrator', 'airline'])],
        ]);
        $admin = $request->user();
        abort_unless($admin instanceof User, 403);

        $cancellation = $this->cancellations->request(
            (int) $record->getKey(),
            $admin,
            $validated['reason'],
            $validated['passenger_ids'],
            null,
            $validated['source']
        );

        return redirect()
            ->route('role.cancellations.show', ['cancellation' => $cancellation->getKey()])
            ->with('status', 'Cancellation request submitted for review.');
    }

    public function showCancellation(Request $request): View
    {
        $cancellation = (int) $request->route('cancellation');
        $record = $this->cancellations->findForAdmin($cancellation);
        abort_unless($record !== null, 404);
        $this->authorize('view', $record->booking);

        return view('dashboard.cancellations.show', [
            'cancellation' => $record,
        ]);
    }

    public function approve(Request $request): RedirectResponse
    {
        $cancellation = (int) $request->route('cancellation');
        $record = $this->cancellations->findForAdmin($cancellation);
        abort_unless($record !== null, 404);
        $this->authorize('update', $record->booking);
        $admin = $request->user();
        abort_unless($admin instanceof User, 403);

        $this->cancellations->approve($cancellation, $admin);

        return redirect()->route('role.cancellations.show', ['cancellation' => $cancellation])
            ->with('status', 'Cancellation request approved. Complete it after final eligibility checks.');
    }

    public function reject(Request $request): RedirectResponse
    {
        $cancellation = (int) $request->route('cancellation');
        $record = $this->cancellations->findForAdmin($cancellation);
        abort_unless($record !== null, 404);
        $this->authorize('update', $record->booking);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $admin = $request->user();
        abort_unless($admin instanceof User, 403);

        $this->cancellations->reject($cancellation, $admin, $validated['reason']);

        return redirect()->route('role.cancellations.show', ['cancellation' => $cancellation])
            ->with('status', 'Cancellation request rejected.');
    }

    public function complete(Request $request): RedirectResponse
    {
        $cancellation = (int) $request->route('cancellation');
        $record = $this->cancellations->findForAdmin($cancellation);
        abort_unless($record !== null, 404);
        $this->authorize('update', $record->booking);
        $admin = $request->user();
        abort_unless($admin instanceof User, 403);

        try {
            $this->cancellations->complete($cancellation, $admin);
        } catch (ValidationException $exception) {
            return redirect()->route('role.cancellations.show', ['cancellation' => $cancellation])
                ->withErrors($exception->errors());
        }

        return redirect()->route('role.cancellations.show', ['cancellation' => $cancellation])
            ->with('status', 'Cancellation completed. Refunds are pending Stripe processing.');
    }
}
