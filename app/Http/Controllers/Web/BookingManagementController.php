<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Bookings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class BookingManagementController extends Controller
{
    private const HISTORY_KEY = 'admin_booking_history';

    public function __construct(private Bookings $bookings)
    {
        parent::__construct($this->bookings);
    }

    public function index(): View
    {
        return $this->bookingList(false);
    }

    public function search(Request $request): View
    {
        return $this->bookingList(true);
    }

    public function createPage(): View
    {
        $model = $this->bookings->getModelInstance();
        $this->authorize('create', $model::class);

        return view($this->getBladePath(), $this->bookings->getFormData());
    }

    public function editPage($id = null): View
    {
        $id = request()->route('id') ?? $id;
        abort_if($id === null, 404);

        $booking = $this->bookings->findById((int) $id);
        $this->authorize('update', $booking);

        return view($this->getBladePath(), array_merge(
            ['data' => $booking],
            $this->bookings->getFormData($booking)
        ));
    }

    public function show($booking): View
    {
        $model = $this->bookings->findForAdmin((string) request()->route('booking'));
        $this->authorize('view', $model);

        return view('dashboard.bookings.show', ['booking' => $this->bookings->adminRecord($model)]);
    }

    public function status(Request $request): View
    {
        $model = $this->bookings->findForAdmin((string) $request->route('booking'));
        $this->authorize('update', $model);
        $formData = $this->bookings->getFormData($model);

        return view('dashboard.bookings.status', [
            'booking' => $this->bookings->adminRecord($model),
            'statuses' => $formData['statuses']->map(fn ($item) => $item->label ?: $item->value)->all(),
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $reference = (string) $request->route('booking');
        $booking = $this->bookings->findForAdmin($reference);
        $this->authorize('update', $booking);
        $statuses = $this->bookings->getFormData($booking)['statuses']
            ->map(fn ($item) => $item->label ?: $item->value)->all();
        $validated = $request->validate([
            'status' => ['required', Rule::in($statuses)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $previousStatus = $booking->status?->label ?: $booking->status?->value ?: 'Unknown';
        $updated = $this->bookings->updateStatusByReference($reference, $validated['status']);
        $nextStatus = $updated->status?->label ?: $updated->status?->value ?: $validated['status'];

        if ($previousStatus !== $nextStatus) {
            $history = $request->session()->get(self::HISTORY_KEY, []);
            $history[] = [
                'reference' => $updated->pnr ?: $updated->booking_reference,
                'action' => 'Status changed',
                'details' => $previousStatus.' → '.$nextStatus.(($validated['reason'] ?? '') !== '' ? ': '.$validated['reason'] : ''),
                'date' => now()->toAtomString(),
            ];
            $request->session()->put(self::HISTORY_KEY, $history);
        }

        return redirect()->route('role.bookings.show', ['booking' => $updated->pnr ?: $updated->booking_reference])
            ->with('status', 'Booking status updated.');
    }

    public function history(Request $request): View
    {
        $history = collect($request->session()->get(self::HISTORY_KEY, []))->sortByDesc('date')->values();

        return view('dashboard.bookings.history', [
            'bookings' => $this->records($this->bookings->allByRole()),
            'history' => $history,
        ]);
    }

    public function print(Request $request): View
    {
        return view('dashboard.bookings.print', ['booking' => $this->findBooking($request)]);
    }

    public function download(Request $request): Response
    {
        $booking = $this->findBooking($request);

        return Pdf::loadView('dashboard.bookings.ticket', ['booking' => $booking])
            ->setPaper('a4')
            ->download('booking-'.$booking['reference'].'.pdf');
    }

    protected function getBladePath(?string $override = null): string
    {
        $view = parent::getBladePath($override);

        return str_starts_with($view, 'role.')
            ? substr($view, strlen('role.'))
            : $view;
    }

    private function bookingList(bool $advanced): View
    {
        $this->authorize('viewAny', Booking::class);
        $filters = Validator::make(request()->query(), [
            'search' => ['nullable', 'string', 'max:100'],
            'pnr' => ['nullable', 'string', 'max:100'],
            'passenger' => ['nullable', 'string', 'max:100'],
            'airline' => ['nullable', 'string', 'max:100'],
            'flight' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', 'string', 'max:50'],
            'date' => ['nullable', 'date'],
        ])->validate();

        return view('dashboard.bookings.index', [
            'bookings' => $this->records($this->bookings->allByRole()),
            'filters' => $filters,
            'advanced' => $advanced,
            'statuses' => $this->bookings->getStatusOptions(),
        ]);
    }

    private function findBooking(Request $request): array
    {
        $model = $this->bookings->findForAdmin((string) $request->route('booking'));
        $this->authorize('view', $model);

        return $this->bookings->adminRecord($model);
    }

    private function records(LengthAwarePaginator $bookings): LengthAwarePaginator
    {
        return $bookings->setCollection(
            $bookings->getCollection()->map(fn (Booking $booking) => $this->bookings->adminRecord($booking))
        );
    }
}
