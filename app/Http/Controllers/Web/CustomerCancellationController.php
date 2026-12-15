<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CustomerCancellationWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerCancellationController extends Controller
{
    private const REASONS = [
        'Change of travel plans',
        'Duplicate booking',
        'Flight schedule changed',
        'Other',
    ];

    public function create(Request $request, int $bookingId, CustomerCancellationWorkflow $workflow): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        try {
            $data = $workflow->summary($user, $bookingId);
        } catch (ValidationException $exception) {
            return redirect()->route('payment.confirmation', ['booking_id' => $bookingId])
                ->withErrors($exception->errors());
        }

        return view('payment.cancellation-request', $data + [
            'bookingId' => $bookingId,
            'reasons' => self::REASONS,
        ]);
    }

    public function storeSummary(Request $request, int $bookingId): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', Rule::in(self::REASONS)],
            'passenger_ids' => ['required', 'array', 'min:1'],
            'passenger_ids.*' => [
                'required',
                'integer',
                Rule::exists('booking_passengers', 'id')->where('booking_id', $bookingId),
            ],
        ], [
            'passenger_ids.required' => 'Please select at least one passenger.',
            'passenger_ids.array' => 'Please select at least one passenger.',
            'passenger_ids.min' => 'Please select at least one passenger.',
            'passenger_ids.*.exists' => 'One or more selected passengers do not belong to this booking.',
        ]);

        $request->session()->put($this->draftKey($bookingId), [
            'reason' => $validated['reason'],
            'passenger_ids' => array_values(array_unique(array_map('intval', $validated['passenger_ids']))),
        ]);

        return redirect()->route('payment.cancel-booking.summary', ['bookingId' => $bookingId]);
    }

    public function summary(
        Request $request,
        int $bookingId,
        CustomerCancellationWorkflow $workflow
    ): View|RedirectResponse {
        $draft = $request->session()->get($this->draftKey($bookingId));
        if (
            ! is_array($draft)
            || ! is_string($draft['reason'] ?? null)
            || ! in_array($draft['reason'], self::REASONS, true)
            || ! is_array($draft['passenger_ids'] ?? null)
        ) {
            return redirect()->route('payment.cancel-booking.create', ['bookingId' => $bookingId]);
        }

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        try {
            $data = $workflow->summary($user, $bookingId, $draft['passenger_ids']);
        } catch (ValidationException $exception) {
            return redirect()->route('payment.cancel-booking.create', ['bookingId' => $bookingId])
                ->withErrors($exception->errors())
                ->withInput(['passenger_ids' => $draft['passenger_ids']]);
        }

        return view('payment.cancellation-summary', $data + [
            'bookingId' => $bookingId,
            'reason' => $draft['reason'],
        ]);
    }

    public function confirmCancellation(
        Request $request,
        int $bookingId,
        CustomerCancellationWorkflow $workflow
    ): RedirectResponse {
        $draft = $request->session()->get($this->draftKey($bookingId));
        if (
            ! is_array($draft)
            || ! is_string($draft['reason'] ?? null)
            || ! in_array($draft['reason'], self::REASONS, true)
            || ! is_array($draft['passenger_ids'] ?? null)
        ) {
            return redirect()->route('payment.cancel-booking.create', ['bookingId' => $bookingId]);
        }

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        try {
            $cancellation = $workflow->createCancellation(
                $user,
                $bookingId,
                $draft['reason'],
                $draft['passenger_ids']
            );
        } catch (ValidationException $exception) {
            return redirect()->route('payment.cancel-booking.create', ['bookingId' => $bookingId])
                ->withErrors($exception->errors())
                ->withInput(['passenger_ids' => $draft['passenger_ids']]);
        }

        $request->session()->forget($this->draftKey($bookingId));

        return redirect()->route('payment.cancel-booking.success', [
            'bookingId' => $bookingId,
            'cancellationId' => $cancellation->getKey(),
        ]);
    }

    public function success(
        Request $request,
        int $bookingId,
        int $cancellationId,
        CustomerCancellationWorkflow $workflow
    ): View {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $cancellation = $workflow->findCancellationForCustomer($user, $cancellationId);
        abort_unless($cancellation && (int) $cancellation->booking_id === $bookingId, 404);

        return view('payment.cancellation-success', [
            'booking' => $cancellation->booking,
            'cancellation' => $cancellation,
            'cancellationPassengers' => $cancellation->passengers,
            'refunds' => $workflow->refundsForCancellation($cancellationId),
        ]);
    }

    private function draftKey(int $bookingId): string
    {
        return 'customer_cancellation_draft.'.$bookingId;
    }
}
