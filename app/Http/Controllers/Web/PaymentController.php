<?php

namespace App\Http\Controllers\Web;

use App\Services\CustomerAddOnSelection;
use App\Services\Bookings;
use App\Services\Payments;
use App\Services\Refunds;
use App\Services\StripeCheckout;
use App\Services\Tickets;
use App\Services\CustomerSeatSelection;
use App\Models\User;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Barryvdh\DomPDF\Facade\Pdf;
use RuntimeException;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\SignatureVerificationException;

class PaymentController
{
    public function continueToPayment(
        Request $request,
        CustomerAddOnSelection $customerAddOns,
        Bookings $bookings
    ): RedirectResponse {
        $data = $request->validate([
            'booking_id' => ['required', 'integer', 'min:1'],
        ]);
        $bookingId = (int) $data['booking_id'];
        $user = $request->user();

        if ($user instanceof User) {
            if ((int) $request->session()->get('payment_return_to_review', 0) === $bookingId) {
                $request->session()->forget('payment_return_to_review');
                $guestToken = $request->session()->get('customer_booking_token');
                $claimed = is_string($guestToken)
                    && $bookings->claimGuestBooking($bookingId, $guestToken, $user);

                abort_unless(
                    $claimed || $customerAddOns->canAccessBooking($user, $bookingId),
                    404
                );

                if ($claimed) {
                    $request->session()->forget('customer_booking_token');
                }

                return redirect()->route('flights.booking-review', ['booking_id' => $bookingId]);
            }

            return redirect()->route('payment.select', ['booking_id' => $bookingId]);
        }

        $guestToken = $request->session()->get('customer_booking_token');
        abort_unless(
            $bookingId === (int) $request->session()->get('customer_booking_id', 0)
                && is_string($guestToken)
                && $customerAddOns->canAccessBooking(null, $bookingId, $guestToken),
            404
        );

        $request->session()->put('payment_return_to_review', $bookingId);

        return redirect()->guest(route('login'));
    }

    public function showPaymentForm(
        Request $request,
        CustomerAddOnSelection $customerAddOns,
        Bookings $bookings,
        Payments $payments
    ): View|RedirectResponse
    {
        $bookingId = (int) $request->query('booking_id', $request->session()->get('customer_booking_id', 0));
        $user = $request->user();
        $guestToken = $request->session()->get('customer_booking_token');
        if (
            $user instanceof User
            && $bookingId > 0
            && $bookingId === (int) $request->session()->get('customer_booking_id', 0)
            && is_string($guestToken)
        ) {
            if ($bookings->claimGuestBooking($bookingId, $guestToken, $user)) {
                $request->session()->forget('customer_booking_token');
            }
        }
        if (
            $user instanceof User
            && $bookingId > 0
            && $payments->latestPaymentForCustomerBooking($bookingId, (int) $user->getKey()) !== null
        ) {
            return redirect()->route('payment.confirmation', ['booking_id' => $bookingId]);
        }

        $booking = $user instanceof User && $bookingId > 0
            ? $customerAddOns->checkoutDataForCustomer($user, $bookingId)
            : null;
        if ($booking) $request->session()->put('customer_booking_id', $bookingId);

        $manualPaymentMethods = MasterDataItem::query()
            ->whereHas('category', fn (Builder $query) => $query
                ->where('key', 'payment-method')
                ->where('is_active', true))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get(['id', 'key', 'value', 'label', 'account_number', 'account_holder_name', 'image_path']);

        return view('payment.select_gateway', [
            'booking' => $booking,
            'manualPaymentMethods' => $manualPaymentMethods,
        ]);
    }

    public function seatHoldExpired(
        Request $request,
        CustomerSeatSelection $customerSeatSelection,
        Payments $payments,
        StripeCheckout $stripeCheckout
    ): View|RedirectResponse|JsonResponse {
        $data = $request->validate([
            'booking_id' => ['required', 'integer', 'min:1'],
        ]);
        $authenticatedUser = $request->user();
        $user = $authenticatedUser instanceof User ? $authenticatedUser : null;
        $bookingId = (int) $data['booking_id'];
        $guestToken = $request->session()->get('customer_booking_token');
        $guestToken = is_string($guestToken) ? $guestToken : null;

        abort_unless(
            $customerSeatSelection->canAccessBooking($user, $bookingId, $guestToken),
            404
        );

        if ($user !== null) {
            $paymentRedirect = $this->redirectToVerifiedPaymentIfPresent(
                $request,
                $user,
                $bookingId,
                $payments,
                $stripeCheckout
            );

            if ($paymentRedirect !== null) {
                return $request->expectsJson()
                    ? response()->json([
                        'status' => 'protected',
                        'redirect' => $paymentRedirect->getTargetUrl(),
                    ])
                    : $paymentRedirect;
            }
        }

        $expiration = $customerSeatSelection->expireSeatHoldsIfExpired(
            $user,
            $bookingId,
            $guestToken
        );

        if ($request->expectsJson()) {
            return response()->json($expiration);
        }

        if (
            $request->boolean('return_to_seats')
            || $expiration['status'] !== 'expired'
        ) {
            return redirect()->route('flights.seats', ['booking_id' => $bookingId]);
        }

        return view('flights.seat-hold-expired', [
            'bookingId' => $bookingId,
        ]);
    }

    public function confirmDemoBooking(
        Request $request,
        CustomerAddOnSelection $customerAddOns,
        Payments $payments,
        CustomerSeatSelection $customerSeatSelection,
        StripeCheckout $stripeCheckout
    ): RedirectResponse
    {
        $data = $request->validate([
            'terms' => ['accepted'],
            'booking_id' => ['required', 'integer', 'min:1'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $booking = $customerAddOns->checkoutDataForCustomer($user, (int) $data['booking_id']);
        try {
            $customerSeatSelection->reserveSeatsForPayment($user, (int) $booking['id']);
        } catch (ValidationException $exception) {
            return $this->seatReservationFailureRedirect(
                $request,
                (int) $booking['id'],
                $exception
            );
        }
        $payment = $payments->processTestPayment(
            (int) $booking['id'],
            (int) $user->getKey(),
            $payments->generateTestTransactionReference(),
            (float) $booking['total'],
            (string) $booking['currency']
        );
        $request->session()->put('flight_checkout_confirmation', [
            'bookingKey' => $booking['id'],
            'paymentId' => $payment->getKey(),
            'gateway' => 'kbz-test',
            'paidAt' => now()->toAtomString(),
        ]);
        $request->session()->put('customer_booking_id', $booking['id']);

        return redirect()->route('payment.confirmation', ['booking_id' => $booking['id']]);
    }

    public function showDemoConfirmation(
        Request $request,
        CustomerAddOnSelection $customerAddOns,
        Payments $payments,
        Tickets $tickets
    ): View|RedirectResponse
    {
        $user = $request->user();
        $bookingId = (int) $request->query('booking_id', 0);

        if (! $user instanceof User || $bookingId < 1) {
            return redirect()->route('payment.select');
        }

        $payment = $payments->confirmedPaymentForBooking($bookingId, (int) $user->getKey());
        $paymentConfirmed = $payment !== null;
        $payment ??= $payments->latestPaymentForCustomerBooking($bookingId, (int) $user->getKey());
        if ($payment === null) {
            return redirect()->route('payment.select', ['booking_id' => $bookingId])
                ->withErrors(['payment' => 'A verified payment was not found for this booking.']);
        }

        $issuedTickets = collect();
        $ticketError = null;
        if ($paymentConfirmed) {
            try {
                $issuedTickets = $tickets->generateForBooking($bookingId);
            } catch (ValidationException $exception) {
                $ticketError = collect($exception->errors())->flatten()->first();
            }
        }

        $booking = $customerAddOns->confirmationDataForCustomer($user, $bookingId);

        return view('payment.confirmation', [
            'booking' => $booking,
            'payment' => $payments->confirmationRecord($payment),
            'tickets' => $issuedTickets->map(fn ($ticket) => $tickets->adminRecord($ticket->fresh())),
            'paymentConfirmed' => $paymentConfirmed,
            'ticketError' => $ticketError,
        ]);
    }

    public function downloadDemoETicket(
        Request $request,
        CustomerAddOnSelection $customerAddOns,
        Payments $payments,
        Tickets $tickets
    ): Response|RedirectResponse
    {
        $user = $request->user();
        $bookingId = (int) $request->query('booking_id', 0);

        if (! $user instanceof User || $bookingId < 1) {
            return redirect()->route('payment.select');
        }

        $payment = $payments->confirmedPaymentForBooking($bookingId, (int) $user->getKey());
        if ($payment === null) {
            return redirect()->route('payment.select', ['booking_id' => $bookingId])
                ->withErrors(['payment' => 'A verified payment was not found for this booking.']);
        }

        $booking = $customerAddOns->confirmationDataForCustomer($user, $bookingId);
        $confirmation = $payments->confirmationRecord($payment);
        try {
            $issuedTickets = $tickets->generateForBooking($bookingId);
        } catch (ValidationException $exception) {
            return redirect()->route('payment.confirmation', ['booking_id' => $bookingId])
                ->withErrors($exception->errors());
        }
        if ($issuedTickets->isEmpty()) {
            return redirect()->route('payment.confirmation', ['booking_id' => $bookingId]);
        }

        return Pdf::loadView('payment.eticket', [
            'booking' => $booking,
            'confirmation' => $confirmation,
            'tickets' => $issuedTickets->map(fn ($ticket) => $tickets->adminRecord($ticket->fresh())),
        ])->setPaper('a4')->download('e-ticket-'.$confirmation['booking_reference'].'.pdf');
    }

    public function downloadDemoETicketForPassenger(
        Request $request,
        int $ticketId,
        CustomerAddOnSelection $customerAddOns,
        Payments $payments,
        Tickets $tickets
    ): Response|RedirectResponse {
        $user = $request->user();
        $bookingId = (int) $request->query('booking_id', 0);

        if (! $user instanceof User || $bookingId < 1) {
            return redirect()->route('payment.select');
        }

        $payment = $payments->confirmedPaymentForBooking($bookingId, (int) $user->getKey());
        if ($payment === null) {
            return redirect()->route('payment.select', ['booking_id' => $bookingId])
                ->withErrors(['payment' => 'A verified payment was not found for this booking.']);
        }

        $booking = $customerAddOns->confirmationDataForCustomer($user, $bookingId);
        $confirmation = $payments->confirmationRecord($payment);

        try {
            $issuedTickets = $tickets->generateForBooking($bookingId);
        } catch (ValidationException $exception) {
            return redirect()->route('payment.confirmation', ['booking_id' => $bookingId])
                ->withErrors($exception->errors());
        }
        if ($issuedTickets->isEmpty()) {
            return redirect()->route('payment.confirmation', ['booking_id' => $bookingId]);
        }

        $ticket = $issuedTickets
            ->first(fn ($issuedTicket): bool => (int) $issuedTicket->getKey() === $ticketId);
        abort_unless($ticket !== null, 404);

        $record = $tickets->adminRecord($ticket->fresh());

        return Pdf::loadView('payment.eticket', [
            'booking' => $booking,
            'confirmation' => $confirmation,
            'tickets' => collect([$record]),
        ])->setPaper('a4')->download('e-ticket-'.$record['reference'].'.pdf');
    }

    public function processPayment(
        Request $request,
        CustomerAddOnSelection $customerAddOns,
        StripeCheckout $stripeCheckout,
        Payments $payments,
        CustomerSeatSelection $customerSeatSelection
    ): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $data = $request->validate([
            'gateway' => ['required', Rule::in(['stripe', 'kbz'])],
            'manual_payment_method_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'terms' => ['accepted'],
            'booking_id' => ['required', 'integer', 'min:1'],
            'kpay_receipt' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $bookingId = (int) $data['booking_id'];
        if ($bookingId < 1) return redirect()->route('payment.select')->withErrors(['message' => 'No booking was found to pay for.']);
        $booking = $customerAddOns->checkoutDataForCustomer($user, $bookingId);
        try {
            $customerSeatSelection->reserveSeatsForPayment($user, $bookingId);
        } catch (ValidationException $exception) {
            if (\array_key_exists('seat_hold_expired', $exception->errors())) {
                return $this->seatReservationFailureRedirect(
                    $request,
                    $bookingId,
                    $exception
                );
            }

            return redirect()->route('payment.select', ['booking_id' => $bookingId])
                ->withErrors($exception->errors());
        }

        if ($data['gateway'] === 'stripe') {
            try {
                $session = $stripeCheckout->createSession([
                    'mode' => 'payment',
                    'expires_at' => now()->addHours(23)->timestamp,
                    'payment_method_types' => ['card'],
                    'line_items' => [[
                        'quantity' => 1,
                        'price_data' => [
                            'currency' => strtolower($booking['currency']),
                            'unit_amount' => (int) round($booking['total'] * 100),
                            'product_data' => [
                                'name' => 'Flyma Airlines booking '.$booking['booking_reference'],
                            ],
                        ],
                    ]],
                    'client_reference_id' => (string) $bookingId,
                    'metadata' => [
                        'booking_id' => (string) $bookingId,
                        'customer_id' => (string) $user->getKey(),
                    ],
                    'success_url' => str_replace(
                        '%7BCHECKOUT_SESSION_ID%7D',
                        '{CHECKOUT_SESSION_ID}',
                        route('payment.success', [
                            'gateway' => 'stripe',
                            'session_id' => '{CHECKOUT_SESSION_ID}',
                        ], true)
                    ),
                    'cancel_url' => route('payment.cancel', ['gateway' => 'stripe'], true),
                ]);
            } catch (ApiErrorException|\RuntimeException $exception) {
                return back()->withErrors([
                    'gateway' => 'Stripe test payment could not be started: '.$exception->getMessage(),
                ]);
            }

            $request->session()->put('stripe_test_payment', [
                'booking_id' => $bookingId,
                'session_id' => $session->id,
                'amount' => $booking['total'],
                'currency' => $booking['currency'],
            ]);

            return redirect()->away($session->url);
        }

        $receipt = $request->file('kpay_receipt');
        $receiptData = null;
        if ($receipt !== null) {
            $receiptPath = $receipt->store('kpay-receipts', 'private');
            $receiptData = [
                'path' => $receiptPath,
                'original_filename' => $receipt->getClientOriginalName(),
                'mime_type' => $receipt->getMimeType() ?? 'application/octet-stream',
                'size' => $receipt->getSize() ?? 0,
            ];
        }

        $manualPaymentMethod = null;
        if ($data['gateway'] === 'kbz' && ! empty($data['manual_payment_method_id'])) {
            $manualPaymentMethod = MasterDataItem::query()
                ->whereKey((int) $data['manual_payment_method_id'])
                ->where('is_active', true)
                ->whereHas('category', fn (Builder $query) => $query
                    ->where('key', 'payment-method')
                    ->where('is_active', true))
                ->first();

            abort_unless($manualPaymentMethod, 422, 'The selected payment method is unavailable.');
        }

        $request->session()->put('kbz_test_payment', [
            'booking_id' => $bookingId,
            'amount' => $booking['total'],
            'currency' => $booking['currency'],
            'transaction_reference' => $payments->generateTestTransactionReference(),
            'receipt' => $receiptData,
            'manual_payment_method_id' => $manualPaymentMethod?->getKey(),
            'manual_payment_method_label' => $manualPaymentMethod
                ? ($manualPaymentMethod->label ?: $manualPaymentMethod->value)
                : 'KBZ Pay',
        ]);

        return redirect()->route('payment.success', ['gateway' => 'kbz']);
    }

    public function paymentSuccess(
        Request $request,
        StripeCheckout $stripeCheckout,
        CustomerAddOnSelection $customerAddOns,
        Payments $payments,
        Tickets $tickets
    ): View|RedirectResponse
    {
        $gateway = (string) $request->query('gateway', '');

        if ($gateway === 'kbz') {
            $testPayment = $request->session()->get('kbz_test_payment');
            if (
                ! is_array($testPayment)
                || (int) ($testPayment['booking_id'] ?? 0) < 1
                || ! isset($testPayment['transaction_reference'])
            ) {
                return redirect()->route('payment.select')->withErrors([
                    'gateway' => 'KBZ Pay test payment was not found.',
                ]);
            }

            $bookingId = (int) $testPayment['booking_id'];
            $user = $request->user();
            abort_unless($user instanceof User, 403);

            try {
                $payment = $payments->processTestPayment(
                    $bookingId,
                    (int) $user->getKey(),
                    (string) $testPayment['transaction_reference'],
                    (float) $testPayment['amount'],
                    (string) $testPayment['currency'],
                    isset($testPayment['manual_payment_method_id'])
                        ? (int) $testPayment['manual_payment_method_id']
                        : null,
                    isset($testPayment['manual_payment_method_label'])
                        ? (string) $testPayment['manual_payment_method_label']
                        : null
                );
                if (is_array($testPayment['receipt'] ?? null)) {
                    $receipt = $testPayment['receipt'];
                    $payment->media()->updateOrCreate(
                        ['mediable_type' => $payment->getMorphClass(), 'mediable_id' => $payment->getKey()],
                        [
                            'url' => $receipt['path'],
                            'original_filename' => $receipt['original_filename'],
                            'mime_type' => $receipt['mime_type'],
                            'size' => $receipt['size'],
                            'uploaded_at' => now(),
                        ]
                    );
                }
                if (! isset($testPayment['manual_payment_method_id'])) {
                    $tickets->generateForBooking($bookingId);
                }
            } catch (ValidationException $exception) {
                if (\array_key_exists('seat_hold_expired', $exception->errors())) {
                    return $this->seatReservationFailureRedirect(
                        $request,
                        $bookingId,
                        $exception
                    );
                }

                return redirect()->route('payment.select', ['booking_id' => $bookingId])
                    ->withErrors($exception->errors());
            } catch (ModelNotFoundException) {
                return redirect()->route('payment.select', ['booking_id' => $bookingId])
                    ->withErrors(['payment' => 'The test payment booking was not found.']);
            }

            $request->session()->put('flight_checkout_confirmation', [
                'bookingKey' => $bookingId,
                'paymentId' => $payment->getKey(),
                'gateway' => 'kbz-test',
                'paidAt' => now()->toAtomString(),
            ]);
            $request->session()->put('customer_booking_id', $bookingId);

            return redirect()->route('payment.confirmation', [
                'booking_id' => $bookingId,
            ]);
        }

        if ($gateway === 'stripe') {
            $sessionId = (string) $request->query('session_id', '');
            $testPayment = $request->session()->get('stripe_test_payment');
            if (
                $sessionId === ''
                || ! is_array($testPayment)
                || $sessionId !== ($testPayment['session_id'] ?? null)
                || (int) ($testPayment['booking_id'] ?? 0) < 1
            ) {
                return redirect()->route('payment.select')->withErrors([
                    'payment' => 'Stripe test payment could not be verified.',
                ]);
            }

            try {
                $session = $stripeCheckout->retrieveSession($sessionId);
            } catch (ApiErrorException|\RuntimeException) {
                return redirect()->route('payment.select')->withErrors([
                    'payment' => 'Stripe test payment could not be verified.',
                ]);
            }

            if ($session->status !== 'complete' || $session->payment_status !== 'paid') {
                return redirect()->route('payment.select')->withErrors([
                    'payment' => 'Stripe test payment is not complete.',
                ]);
            }

            $bookingId = (int) $testPayment['booking_id'];
            $user = $request->user();
            abort_unless($user instanceof User, 403);

            try {
                $payment = $payments->processStripeSession(
                    $session,
                    $bookingId,
                    (int) $user->getKey()
                );
                $tickets->generateForBooking($bookingId);
            } catch (ValidationException $exception) {
                if (\array_key_exists('seat_hold_expired', $exception->errors())) {
                    return $this->seatReservationFailureRedirect(
                        $request,
                        $bookingId,
                        $exception
                    );
                }

                return redirect()->route('payment.select', ['booking_id' => $bookingId])
                    ->withErrors($exception->errors());
            } catch (ModelNotFoundException) {
                return redirect()->route('payment.select', ['booking_id' => $bookingId])
                    ->withErrors(['payment' => 'The Stripe payment booking was not found.']);
            }

            $request->session()->put('flight_checkout_confirmation', [
                'bookingKey' => $bookingId,
                'paymentId' => $payment->getKey(),
                'gateway' => 'stripe',
                'paidAt' => now()->toAtomString(),
            ]);
            $request->session()->put('customer_booking_id', $bookingId);

            return redirect()->route('payment.confirmation', [
                'booking_id' => $bookingId,
            ]);
        }

        return redirect()->route('payment.select')->withErrors([
            'gateway' => 'Invalid payment gateway.',
        ]);
    }

    public function stripeWebhook(
        Request $request,
        StripeCheckout $stripeCheckout,
        Payments $payments,
        Tickets $tickets,
        Refunds $refunds
    ): JsonResponse {
        try {
            $event = $stripeCheckout->constructWebhookEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature', '')
            );
        } catch (SignatureVerificationException|RuntimeException) {
            return response()->json(['error' => 'Invalid Stripe webhook signature.'], 400);
        }

        if ($event->type === 'refund.updated') {
            try {
                $refunds->handleStripeRefundEvent($event->data->object->toArray());
            } catch (ValidationException|ModelNotFoundException $exception) {
                return response()->json(['error' => $exception->getMessage()], 400);
            }

            return response()->json(['received' => true]);
        }

        if ($event->type !== 'checkout.session.completed') {
            return response()->json(['received' => true]);
        }

        $sessionId = (string) ($event->data->object->id ?? '');
        if ($sessionId === '') {
            return response()->json(['error' => 'Invalid Stripe session event.'], 400);
        }

        try {
            $session = $stripeCheckout->retrieveSession($sessionId);
            $payment = $payments->processStripeSession($session);
            $tickets->generateForBooking((int) $payment->booking_id);
        } catch (ApiErrorException|RuntimeException|ValidationException|ModelNotFoundException $exception) {
            return response()->json([
                'error' => $exception instanceof ValidationException
                    ? $exception->getMessage()
                    : 'Unable to process the Stripe webhook.',
            ], 400);
        }

        return response()->json(['received' => true]);
    }
    public function paymentCancel(Request $request)
    {
        return view('payment.cancel');
    }

    private function seatReservationFailureRedirect(
        Request $request,
        int $bookingId,
        ValidationException $exception
    ): RedirectResponse {
        $errors = $exception->errors();

        if (\array_key_exists('seat_hold_expired', $errors)) {
            $request->session()->forget(['stripe_test_payment', 'kbz_test_payment']);

            return redirect()->route('flights.seat-hold-expired', [
                'booking_id' => $bookingId,
                'seat_hold_expired' => 1,
            ]);
        }

        return redirect()->route('flights.seats', ['booking_id' => $bookingId])
            ->withErrors($errors);
    }

    private function redirectToVerifiedPaymentIfPresent(
        Request $request,
        User $user,
        int $bookingId,
        Payments $payments,
        StripeCheckout $stripeCheckout
    ): ?RedirectResponse {
        if ($payments->confirmedPaymentForBooking($bookingId, (int) $user->getKey()) !== null) {
            return redirect()->route('payment.confirmation', ['booking_id' => $bookingId]);
        }

        $testPayment = $request->session()->get('stripe_test_payment');
        $sessionId = \is_array($testPayment) ? ($testPayment['session_id'] ?? null) : null;

        if (
            ! \is_array($testPayment)
            || (int) ($testPayment['booking_id'] ?? 0) !== $bookingId
            || ! \is_string($sessionId)
            || $sessionId === ''
        ) {
            return null;
        }

        try {
            $session = $stripeCheckout->retrieveSession($sessionId);
        } catch (ApiErrorException|RuntimeException) {
            return redirect()->route('payment.success', [
                'gateway' => 'stripe',
                'session_id' => $sessionId,
            ]);
        }

        if ($session->status === 'complete' && $session->payment_status === 'paid') {
            return redirect()->route('payment.success', [
                'gateway' => 'stripe',
                'session_id' => $sessionId,
            ]);
        }

        return null;
    }
}
