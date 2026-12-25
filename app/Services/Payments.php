<?php

namespace App\Services;

use App\Contracts\PaymentInterface;
use App\Models\Booking;
use App\Models\MasterDataItem;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Stripe\Checkout\Session;

class Payments extends Common
{
    public function __construct(
        PaymentInterface $payments,
        private BookingSeats $bookingSeats
    ) {
        parent::__construct($payments);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->repository->query()->with([
            'booking:id,user_id,flight_id,booking_reference,pnr,total_amount,contact_email,contact_phone_country_code,contact_phone',
            'booking.user:id,first_name,middle_name,last_name,email',
            'booking.flight:id,flight_number,departure_airport_id,arrival_airport_id',
            'booking.flight.departureAirport:id,airport_code',
            'booking.flight.arrivalAirport:id,airport_code',
            'paymentMethod:id,value,label',
            'paymentStatus:id,key,value,label',
            'currency:id,key,value,label',
        ]);

        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'payment_id' => ['nullable', 'string', 'max:100'],
            'customer' => ['nullable', 'string', 'max:100'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'payment_status_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'method' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:50'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $query) use ($search): void {
                $query->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhere('gateway_transaction_id', 'like', "%{$search}%")
                    ->orWhereHas('booking', fn (Builder $bookingQuery) => $bookingQuery
                        ->where('booking_reference', 'like', "%{$search}%")
                        ->orWhere('pnr', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery
                            ->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")));
            });
        }

        if (! empty($filters['payment_id'])) {
            $paymentId = trim($filters['payment_id']);
            $query->where(function (Builder $paymentQuery) use ($paymentId): void {
                $paymentQuery->where('transaction_reference', 'like', "%{$paymentId}%")
                    ->orWhere('gateway_transaction_id', 'like', "%{$paymentId}%");
            });
        }

        if (! empty($filters['customer'])) {
            $customer = trim($filters['customer']);
            $query->whereHas('booking', fn (Builder $bookingQuery) => $bookingQuery
                ->where('contact_email', 'like', "%{$customer}%")
                ->orWhereHas('user', fn (Builder $userQuery) => $userQuery
                    ->where('first_name', 'like', "%{$customer}%")
                    ->orWhere('last_name', 'like', "%{$customer}%")
                    ->orWhere('email', 'like', "%{$customer}%")));
        }

        foreach (['booking_id', 'payment_status_id'] as $filter) {
            if (! empty($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }

        if (! empty($filters['method'])) {
            $method = trim($filters['method']);
            $query->whereHas('paymentMethod', fn (Builder $methodQuery) => $methodQuery
                ->where('key', $method)
                ->orWhere('value', $method)
                ->orWhere('label', $method));
        }

        if (! empty($filters['status'])) {
            $status = trim($filters['status']);
            $query->whereHas('paymentStatus', function (Builder $statusQuery) use ($status): void {
                if ($status === 'completed') {
                    $statusQuery->whereIn('key', ['completed', 'paid']);
                } else {
                    $statusQuery->where('key', $status)
                        ->orWhere('value', $status)
                        ->orWhere('label', $status);
                }
            });
        }

        if (! empty($filters['date_from'])) {
            $dateFrom = $filters['date_from'];
            $query->where(function (Builder $dateQuery) use ($dateFrom): void {
                $dateQuery->whereDate('paid_at', '>=', $dateFrom)
                    ->orWhere(function (Builder $createdQuery) use ($dateFrom): void {
                        $createdQuery->whereNull('paid_at')->whereDate('created_at', '>=', $dateFrom);
                    });
            });
        }

        if (! empty($filters['date_to'])) {
            $dateTo = $filters['date_to'];
            $query->where(function (Builder $dateQuery) use ($dateTo): void {
                $dateQuery->whereDate('paid_at', '<=', $dateTo)
                    ->orWhere(function (Builder $createdQuery) use ($dateTo): void {
                        $createdQuery->whereNull('paid_at')->whereDate('created_at', '<=', $dateTo);
                    });
            });
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->paginate(15)->withQueryString();
    }

    public function getIndexData(): array
    {
        return [
            'bookings' => $this->bookingOptions(),
            'statuses' => $this->masterDataOptions('payment-status'),
        ];
    }

    public function getPaymentMethods()
    {
        return $this->paymentMethodOptions();
    }

    public function getFormData(?Payment $payment = null): array
    {
        return [
            'bookings' => $this->bookingOptions($payment),
            'paymentMethods' => $this->paymentMethodOptions($payment?->payment_method_id),
            'paymentStatuses' => $this->masterDataOptions('payment-status', $payment?->payment_status_id),
            'currencies' => $this->masterDataOptions('currency', $payment?->currency_id),
        ];
    }

    public function amountDueForBooking(Booking $booking, ?Payment $except = null): string
    {
        $paidPayments = Payment::query()
            ->where('booking_id', $booking->getKey())
            ->whereHas('paymentStatus', fn (Builder $query) => $query
                ->where('key', 'paid')
                ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                    ->where('key', 'payment-status')));

        if ($except !== null) {
            $paidPayments->where('id', '!=', $except->getKey());
        }

        $paidCents = $this->amountInCents($paidPayments->sum('amount'));
        $balanceCents = max(0, $this->amountInCents($booking->total_amount) - $paidCents);

        return $this->formatAmount($balanceCents);
    }

    public function create(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            /** @var Booking $booking */
            $booking = Booking::query()->lockForUpdate()->findOrFail($data['booking_id']);
            $statusKey = $this->validateReferences($data, $booking);
            $this->validateAmount($booking, (string) $data['amount']);

            if ($statusKey === 'refunded') {
                throw ValidationException::withMessages([
                    'payment_status_id' => 'Refund status is provider-managed and cannot be set manually.',
                ]);
            }

            $data = $this->applyPaidAt($data, $statusKey);

            return parent::create($data);
        });
    }

    public function update(int $id, array $data): Model
    {
        return DB::transaction(function () use ($id, $data): Model {
            /** @var Payment $current */
            $current = $this->repository->query()->lockForUpdate()->findOrFail($id);

            if ((int) $current->booking_id !== (int) $data['booking_id']) {
                throw ValidationException::withMessages([
                    'booking_id' => 'A payment cannot be reassigned to another booking.',
                ]);
            }

            /** @var Booking $booking */
            $booking = Booking::query()->lockForUpdate()->findOrFail($current->booking_id);
            $statusKey = $this->validateReferences($data, $booking, $current);
            $currentStatus = $this->statusKey((int) $current->payment_status_id);

            if ($statusKey === 'refunded') {
                throw ValidationException::withMessages([
                    'payment_status_id' => 'A payment can be marked refunded only after Stripe confirms the full refund.',
                ]);
            }

            if ($currentStatus === 'refunded') {
                throw ValidationException::withMessages([
                    'payment' => 'Refunded payment records cannot be changed.',
                ]);
            }

            if ($currentStatus === 'paid') {
                $this->validateSettledPaymentUpdate($current, $data, $statusKey);
            } else {
                $this->validateAmount($booking, (string) $data['amount'], $current);
            }

            $data = $this->applyPaidAt($data, $statusKey, $current);

            $updated = parent::update($id, $data);

            if (in_array($statusKey, ['paid', 'completed'], true)) {
                $this->markBookingConfirmed($booking);
            }

            return $updated;
        });
    }

    public function processStripeSession(
        Session $session,
        ?int $expectedBookingId = null,
        ?int $expectedCustomerId = null
    ): Payment {
        $sessionId = (string) $session->id;
        $bookingId = (int) $this->sessionMetadata($session, 'booking_id');
        $customerId = (int) $this->sessionMetadata($session, 'customer_id');
        $clientReferenceId = (int) $session->client_reference_id;

        if (
            $sessionId === ''
            || $bookingId < 1
            || $customerId < 1
            || $clientReferenceId !== $bookingId
            || ($expectedBookingId !== null && $expectedBookingId !== $bookingId)
            || ($expectedCustomerId !== null && $expectedCustomerId !== $customerId)
        ) {
            throw ValidationException::withMessages([
                'payment' => 'The Stripe session does not belong to the expected booking and customer.',
            ]);
        }

        if ($session->status !== 'complete' || $session->payment_status !== 'paid') {
            throw ValidationException::withMessages([
                'payment' => 'The Stripe payment is incomplete or unpaid.',
            ]);
        }

        $paymentIntentId = $this->paymentIntentId($session);
        $sessionAmount = (int) $session->amount_total;
        $sessionCurrency = strtoupper((string) $session->currency);

        try {
            return DB::transaction(function () use (
                $sessionId,
                $bookingId,
                $customerId,
                $paymentIntentId,
                $sessionAmount,
                $sessionCurrency
            ): Payment {
                /** @var Booking $booking */
                $booking = Booking::query()->with('currency')->lockForUpdate()->findOrFail($bookingId);

                if ((int) $booking->user_id !== $customerId) {
                    throw ValidationException::withMessages([
                        'payment' => 'The Stripe session does not belong to this customer.',
                    ]);
                }

                $bookingCurrency = strtoupper((string) ($booking->currency?->key ?: $booking->currency?->value));
                if ($bookingCurrency === '' || $sessionCurrency !== $bookingCurrency) {
                    throw ValidationException::withMessages([
                        'currency' => 'The Stripe payment currency does not match the booking currency.',
                    ]);
                }

                if ($sessionAmount !== $this->amountInCents((string) $booking->total_amount)) {
                    throw ValidationException::withMessages([
                        'amount' => 'The Stripe payment amount does not match the booking total.',
                    ]);
                }

                /** @var Payment|null $existing */
                $existing = Payment::query()
                    ->where('transaction_reference', $sessionId)
                    ->orWhere(function (Builder $query) use ($paymentIntentId): void {
                        $query->where('gateway_name', 'stripe')
                            ->where('gateway_transaction_id', $paymentIntentId);
                    })
                    ->first();

                if ($existing !== null) {
                    if ((int) $existing->booking_id !== $bookingId) {
                        throw ValidationException::withMessages([
                            'payment' => 'This Stripe transaction belongs to another booking.',
                        ]);
                    }

                    if ($this->statusKey((int) $existing->payment_status_id) !== 'paid') {
                        throw ValidationException::withMessages([
                            'payment' => 'This Stripe transaction is not a valid paid payment.',
                        ]);
                    }

                    $this->markBookingConfirmed($booking);

                    return $existing->refresh();
                }

                $this->bookingSeats->confirmSeatHoldsForPayment($booking);

                $paymentMethod = MasterDataItem::query()
                    ->whereHas('category', fn (Builder $query) => $query->where('key', 'payment-method'))
                    ->where('key', 'stripe-card')
                    ->where('is_active', true)
                    ->first();
                $paidStatus = MasterDataItem::query()
                    ->whereHas('category', fn (Builder $query) => $query->where('key', 'payment-status'))
                    ->where('key', 'paid')
                    ->where('is_active', true)
                    ->first();

                if (! $paymentMethod || ! $paidStatus) {
                    throw ValidationException::withMessages([
                        'payment' => 'The Stripe payment master data is unavailable.',
                    ]);
                }

                /** @var Payment $payment */
                $payment = $this->repository->create([
                    'booking_id' => $bookingId,
                    'payment_method_id' => $paymentMethod->getKey(),
                    'payment_status_id' => $paidStatus->getKey(),
                    'currency_id' => $booking->currency_id,
                    'transaction_reference' => $sessionId,
                    'gateway_name' => 'stripe',
                    'gateway_transaction_id' => $paymentIntentId,
                    'amount' => (string) $booking->total_amount,
                    'paid_at' => now(),
                ]);

                $this->markBookingConfirmed($booking);

                return $payment;
            });
        } catch (UniqueConstraintViolationException $exception) {
            /** @var Payment|null $payment */
            $payment = Payment::query()
                ->where('transaction_reference', $sessionId)
                ->orWhere(function (Builder $query) use ($paymentIntentId): void {
                    $query->where('gateway_name', 'stripe')
                        ->where('gateway_transaction_id', $paymentIntentId);
                })
                ->first();

            if ($payment !== null) {
                if (
                    (int) $payment->booking_id !== $bookingId
                    || $this->statusKey((int) $payment->payment_status_id) !== 'paid'
                ) {
                    throw ValidationException::withMessages([
                        'payment' => 'This Stripe transaction is not a valid paid payment.',
                    ]);
                }

                return $payment;
            }

            throw $exception;
        }
    }

    public function generateTestTransactionReference(): string
    {
        do {
            $reference = 'KBZ-'.Str::upper(Str::uuid()->toString());
        } while (Payment::query()->where('transaction_reference', $reference)->exists());

        return $reference;
    }

    public function processTestPayment(
        int $bookingId,
        int $customerId,
        string $transactionReference,
        float|string $amount,
        string $currency,
        ?int $manualPaymentMethodId = null,
        ?string $manualPaymentMethodLabel = null
    ): Payment {
        if ($transactionReference === '') {
            throw ValidationException::withMessages([
                'payment' => 'A test payment transaction reference is required.',
            ]);
        }

        try {
            return DB::transaction(function () use (
                $bookingId,
                $customerId,
                $transactionReference,
                $amount,
                $currency,
                $manualPaymentMethodId,
                $manualPaymentMethodLabel
            ): Payment {
            /** @var Booking $booking */
            $booking = Booking::query()->with('currency')->lockForUpdate()->findOrFail($bookingId);

            if ((int) $booking->user_id !== $customerId) {
                throw ValidationException::withMessages([
                    'payment' => 'The test payment does not belong to this customer.',
                ]);
            }

            $bookingCurrency = strtoupper((string) ($booking->currency?->key ?: $booking->currency?->value));
            if ($bookingCurrency === '' || strtoupper($currency) !== $bookingCurrency) {
                throw ValidationException::withMessages([
                    'currency' => 'The test payment currency does not match the booking currency.',
                ]);
            }

            if ($this->amountInCents($amount) !== $this->amountInCents((string) $booking->total_amount)) {
                throw ValidationException::withMessages([
                    'amount' => 'The test payment amount does not match the booking total.',
                ]);
            }

            /** @var Payment|null $existing */
            $existing = Payment::query()
                ->where('transaction_reference', $transactionReference)
                ->first();

            if ($existing !== null) {
                if ((int) $existing->booking_id !== $bookingId) {
                    throw ValidationException::withMessages([
                        'payment' => 'This test payment transaction is not a valid paid payment.',
                    ]);
                }

                if ($this->statusKey((int) $existing->payment_status_id) === 'paid') {
                    $this->markBookingConfirmed($booking);
                }

                return $existing->refresh();
            }

            $paymentMethod = $manualPaymentMethodId
                ? MasterDataItem::query()
                    ->whereKey($manualPaymentMethodId)
                    ->where('is_active', true)
                    ->whereHas('category', fn (Builder $query) => $query
                        ->where('key', 'payment-method')
                        ->where('is_active', true))
                    ->first()
                : (MasterDataItem::query()
                    ->where('is_active', true)
                    ->whereHas('category', fn (Builder $query) => $query
                        ->where('key', 'payment-method')
                        ->where('is_active', true))
                    ->where(fn (Builder $query) => $query
                        ->where('key', 'kbz-pay')
                        ->orWhere('label', 'like', '%KBZ%'))
                    ->first()
                    ?: MasterDataItem::query()
                    ->whereHas('category', fn (Builder $query) => $query
                        ->where('key', 'payment-method')
                        ->where('is_active', true))
                    ->orderBy('sort_order')
                    ->orderBy('label')
                    ->first());
            $statusKey = $manualPaymentMethodId ? 'pending' : 'paid';
            $paymentStatus = MasterDataItem::query()
                ->whereHas('category', fn (Builder $query) => $query
                    ->where('key', 'payment-status'))
                ->where('key', $statusKey)
                ->where('is_active', true)
                ->first();

            if (! $paymentMethod || ! $paymentStatus) {
                throw ValidationException::withMessages([
                    'payment' => 'The test payment master data is unavailable.',
                ]);
            }

            if (! $manualPaymentMethodId) {
                $this->bookingSeats->confirmSeatHoldsForPayment($booking);
            }

            /** @var Payment $payment */
            $payment = $this->repository->create([
                'booking_id' => $bookingId,
                'payment_method_id' => $paymentMethod->getKey(),
                'payment_status_id' => $paymentStatus->getKey(),
                'currency_id' => $booking->currency_id,
                'transaction_reference' => $transactionReference,
                'gateway_name' => 'kbz-test',
                'gateway_transaction_id' => $transactionReference,
                'amount' => (string) $booking->total_amount,
                'paid_at' => now(),
            ]);

            if (! $manualPaymentMethodId) {
                $this->markBookingConfirmed($booking);
            }

            return $payment;
            });
        } catch (UniqueConstraintViolationException $exception) {
            /** @var Payment|null $payment */
            $payment = Payment::query()
                ->where('transaction_reference', $transactionReference)
                ->first();

            if ($payment !== null) {
                if ((int) $payment->booking_id !== $bookingId) {
                    throw ValidationException::withMessages([
                        'payment' => 'This test payment transaction belongs to another booking.',
                    ]);
                }

                return $payment->refresh();
            }

            throw $exception;
        }
    }

    public function confirmedPaymentForBooking(int $bookingId, int $customerId): ?Payment
    {
        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->where('booking_id', $bookingId)
            ->whereHas('booking', fn (Builder $query) => $query->where('user_id', $customerId))
            ->whereHas('paymentStatus', fn (Builder $query) => $query
                ->where('key', 'paid')
                ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                    ->where('key', 'payment-status')))
            ->with(['booking.status', 'paymentMethod', 'paymentStatus', 'currency'])
            ->latest('paid_at')
            ->first();

        return $payment;
    }

    public function latestPaymentForCustomerBooking(int $bookingId, int $customerId): ?Payment
    {
        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->where('booking_id', $bookingId)
            ->whereHas('booking', fn (Builder $query) => $query->where('user_id', $customerId))
            ->with(['booking.status', 'paymentMethod', 'paymentStatus', 'currency'])
            ->latest('id')
            ->first();

        return $payment;
    }

    public function confirmationRecord(Payment $payment): array
    {
        $payment->loadMissing([
            'booking.status',
            'paymentMethod',
            'paymentStatus',
            'currency',
        ]);

        $booking = $payment->booking;
        $displayMethod = $payment->paymentMethod?->label
            ?: $payment->paymentMethod?->value
            ?: $payment->display_method;

        return [
            'reference' => 'PAY'.str_pad((string) $payment->getKey(), 6, '0', STR_PAD_LEFT),
            'payment_id' => 'PAY'.str_pad((string) $payment->getKey(), 6, '0', STR_PAD_LEFT),
            'transaction_reference' => $payment->transaction_reference,
            'transaction_id' => $payment->gateway_transaction_id,
            'payment_method' => $displayMethod,
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency?->key ?: $payment->currency?->value ?: '—',
            'status_key' => $payment->paymentStatus?->key,
            'status' => $payment->paymentStatus?->label ?: $payment->paymentStatus?->value ?: 'Paid',
            'paid_at' => optional($payment->paid_at)->toIso8601String() ?: '',
            'booking_reference' => $booking?->booking_reference ?: '—',
            'booking_status' => $booking?->status?->label ?: $booking?->status?->value ?: 'Confirmed',
        ];
    }

    public function updateStatusByReference(string $reference, string $status): Payment
    {
        /** @var Payment $payment */
        $payment = $this->findForAdmin($reference);
        $statusKey = $this->statusKeyForUi($status);
        if ($statusKey === 'refunded') {
            throw ValidationException::withMessages([
                'payment_status_id' => 'A payment can be marked refunded only after Stripe confirms the full refund.',
            ]);
        }

        $statusItem = MasterDataItem::query()
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'payment-status'))
            ->where('key', $statusKey)
            ->where('is_active', true)
            ->first();

        if (! $statusItem && $statusKey === 'completed') {
            $statusItem = MasterDataItem::query()
                ->whereHas('category', fn (Builder $query) => $query->where('key', 'payment-status'))
                ->where('key', 'paid')
                ->where('is_active', true)
                ->first();
        }

        abort_if($statusItem === null, 404);

        $data = $this->paymentUpdateData($payment);
        $data['payment_status_id'] = $statusItem->getKey();

        /** @var Payment $updated */
        $updated = $this->update($payment->getKey(), $data);

        return $updated;
    }

    public function findForAdmin(string $reference): Payment
    {
        $query = $this->repository->query()->with([
            'booking.user',
            'booking.flight.departureAirport',
            'booking.flight.arrivalAirport',
            'paymentMethod',
            'paymentStatus',
            'currency',
        ]);

        if (ctype_digit($reference)) {
            $query->whereKey((int) $reference);
        } elseif (preg_match('/^PAY(\d+)$/i', $reference, $matches)) {
            $query->where(function (Builder $paymentQuery) use ($reference): void {
                $paymentQuery->where('transaction_reference', $reference)
                    ->orWhere('gateway_transaction_id', $reference);
            });
            /** @var Payment|null $payment */
            $payment = $query->first();
            if ($payment !== null) {
                return $payment;
            }

            $query = $this->repository->query()->with([
                'booking.user',
                'booking.flight.departureAirport',
                'booking.flight.arrivalAirport',
                'paymentMethod',
                'paymentStatus',
                'currency',
            ]);
            $query->whereKey((int) $matches[1]);
        } else {
            $query->where(function (Builder $paymentQuery) use ($reference): void {
                $paymentQuery->where('transaction_reference', $reference)
                    ->orWhere('gateway_transaction_id', $reference);
            });
        }

        /** @var Payment $payment */
        $payment = $query->firstOrFail();

        return $payment;
    }

    public function adminRecord(Payment $payment): array
    {
        $payment->loadMissing([
            'booking.user',
            'booking.flight.departureAirport',
            'booking.flight.arrivalAirport',
            'paymentMethod',
            'paymentStatus',
            'currency',
        ]);

        $booking = $payment->booking;
        $user = $booking?->user;
        $flight = $booking?->flight;
        $customerName = preg_replace(
            '/\s+/u',
            ' ',
            trim(($user?->first_name ?? '').' '.($user?->middle_name ?? '').' '.($user?->last_name ?? ''))
        );
        $paymentDate = ($payment->paid_at ?? $payment->created_at)
            ?->copy()
            ->timezone(config('app.display_timezone', 'Asia/Yangon'));
        $statusKey = (string) ($payment->paymentStatus?->key ?? '');
        $status = match ($statusKey) {
            'paid', 'completed' => 'Completed',
            'cancelled' => 'Rejected',
            'processing' => 'Pending',
            default => $payment->paymentStatus?->label ?: $payment->paymentStatus?->value ?: 'Unknown',
        };
        $displayMethod = $payment->paymentMethod?->label
            ?: $payment->paymentMethod?->value
            ?: $payment->display_method;
        $departure = $flight?->departureAirport?->airport_code;
        $arrival = $flight?->arrivalAirport?->airport_code;

        return [
            'id' => $payment->getKey(),
            'payment_id' => $payment->transaction_reference
                ?: $payment->gateway_transaction_id
                ?: 'PAY'.str_pad((string) $payment->getKey(), 6, '0', STR_PAD_LEFT),
            'customer' => $customerName ?: $booking?->contact_email ?: '—',
            'email' => $booking?->contact_email ?: $user?->email ?: '—',
            'phone' => trim(($booking?->contact_phone_country_code ?? '').' '.($booking?->contact_phone ?? '')) ?: '—',
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency?->key ?: $payment->currency?->value ?: '—',
            'method' => $displayMethod,
            'method_details' => $displayMethod,
            'status' => $status,
            'date' => optional($paymentDate)->toDateString() ?: now()->toDateString(),
            'time' => optional($paymentDate)->format('h:i A') ?: '',
            'booking_no' => $booking?->booking_reference ?: $booking?->pnr ?: '—',
            'flight' => $flight?->flight_number ?: '—',
            'route' => $departure && $arrival ? "{$departure} → {$arrival}" : '—',
        ];
    }

    public function findById(int $id): Payment
    {
        /** @var Payment $payment */
        $payment = parent::findById($id);
        $payment->load([
            'booking.user',
            'booking.flight',
            'booking.currency',
            'paymentMethod',
            'paymentStatus.category',
            'currency',
        ]);
        $payment->setAttribute('balance_due', $this->amountDueForBooking($payment->booking));

        return $payment;
    }

    public function delete(int $id): bool
    {
        /** @var Payment $payment */
        $payment = $this->repository->findById($id);
        $statusKey = $this->statusKey((int) $payment->payment_status_id);

        if (\in_array($statusKey, ['paid', 'refunded'], true)) {
            throw ValidationException::withMessages([
                'payment' => 'Paid or refunded payment records cannot be deleted.',
            ]);
        }

        return parent::delete($id);
    }

    private function bookingOptions(?Payment $payment = null)
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, Booking> $bookings */
        $bookings = Booking::query()
            ->with([
                'user:id,first_name,middle_name,last_name,email',
                'flight:id,flight_number',
                'currency:id,value',
            ])
            ->orderByDesc('id')
            ->get(['id', 'user_id', 'flight_id', 'currency_id', 'booking_reference', 'pnr', 'total_amount']);

        $paidTotals = Payment::query()
            ->whereHas('paymentStatus', fn (Builder $query) => $query
                ->where('key', 'paid')
                ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                    ->where('key', 'payment-status')))
            ->selectRaw('booking_id, SUM(amount) as paid_amount')
            ->groupBy('booking_id')
            ->pluck('paid_amount', 'booking_id');

        foreach ($bookings as $booking) {
            $paidCents = $this->amountInCents($paidTotals->get($booking->getKey(), '0.00'));

            if (
                $payment !== null
                && (int) $payment->booking_id === (int) $booking->getKey()
                && $this->statusKey((int) $payment->payment_status_id) === 'paid'
            ) {
                $paidCents -= $this->amountInCents($payment->amount);
            }

            $balanceCents = max(0, $this->amountInCents($booking->total_amount) - $paidCents);
            $booking->setAttribute('balance_due', $this->formatAmount($balanceCents));
        }

        return $bookings;
    }

    private function masterDataOptions(string $categoryKey, ?int $selectedId = null)
    {
        return MasterDataItem::query()
            ->whereHas('category', fn (Builder $query) => $query->where('key', $categoryKey))
            ->where(function (Builder $query) use ($selectedId): void {
                $query->where('is_active', true);

                if ($selectedId !== null) {
                    $query->orWhere('id', $selectedId);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);
    }

    private function paymentMethodOptions(?int $selectedId = null)
    {
        return $this->masterDataOptions('payment-method', $selectedId)
            ->each(function (MasterDataItem $method): void {
                if ($method->key === 'stripe-card') {
                    $method->setAttribute('label', 'Stripe');
                }
            });
    }

    private function validateReferences(
        array $data,
        Booking $booking,
        ?Payment $current = null
    ): string {
        $categories = [
            'payment_method_id' => 'payment-method',
            'payment_status_id' => 'payment-status',
            'currency_id' => 'currency',
        ];

        foreach ($categories as $field => $categoryKey) {
            $selectedId = (int) $data[$field];
            $currentId = $current ? (int) $current->{$field} : null;
            $isValidItem = MasterDataItem::query()
                ->whereKey($selectedId)
                ->whereHas('category', fn (Builder $query) => $query->where('key', $categoryKey))
                ->where(function (Builder $query) use ($selectedId, $currentId): void {
                    $query->where('is_active', true);

                    if ($currentId === $selectedId) {
                        $query->orWhere('id', $selectedId);
                    }
                })
                ->exists();

            if (! $isValidItem) {
                throw ValidationException::withMessages([
                    $field => "The selected item must be an active {$categoryKey} item.",
                ]);
            }
        }

        if ((int) $booking->currency_id !== (int) $data['currency_id']) {
            throw ValidationException::withMessages([
                'currency_id' => 'The payment currency must match the booking currency.',
            ]);
        }

        return $this->statusKey((int) $data['payment_status_id']);
    }

    private function statusKey(int $statusId): string
    {
        $status = MasterDataItem::query()
            ->whereKey($statusId)
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'payment-status'))
            ->first();

        if (! $status) {
            throw ValidationException::withMessages([
                'payment_status_id' => 'The selected item must be a payment status.',
            ]);
        }

        return (string) $status->getAttribute('key');
    }

    private function validateAmount(Booking $booking, string $amount, ?Payment $except = null): void
    {
        if ($this->amountInCents($amount) > $this->amountInCents($this->amountDueForBooking($booking, $except))) {
            throw ValidationException::withMessages([
                'amount' => 'The payment amount cannot exceed the remaining booking balance.',
            ]);
        }
    }

    private function validateSettledPaymentUpdate(Payment $current, array $data, string $statusKey): void
    {
        $immutableFields = [
            'booking_id',
            'payment_method_id',
            'currency_id',
            'transaction_reference',
            'gateway_name',
            'gateway_transaction_id',
            'amount',
        ];

        foreach ($immutableFields as $field) {
            if ($field === 'amount') {
                if ($this->amountInCents((string) $data[$field]) !== $this->amountInCents((string) $current->{$field})) {
                    throw ValidationException::withMessages([
                        $field => 'The details of a paid transaction cannot be changed.',
                    ]);
                }

                continue;
            }

            if ((string) ($data[$field] ?? '') !== (string) ($current->{$field} ?? '')) {
                throw ValidationException::withMessages([
                    $field => 'The details of a paid transaction cannot be changed.',
                ]);
            }
        }

        if ($statusKey !== 'paid') {
            throw ValidationException::withMessages([
                'payment_status_id' => 'A paid payment can only remain paid. Refund completion is provider-managed.',
            ]);
        }
    }

    private function applyPaidAt(array $data, string $statusKey, ?Payment $current = null): array
    {
        if ($statusKey === 'paid') {
            $data['paid_at'] = $current?->paid_at ?? $data['paid_at'] ?? now();
        } elseif ($statusKey === 'refunded' && $current?->paid_at !== null) {
            $data['paid_at'] = $current->paid_at;
        } else {
            $data['paid_at'] = null;
        }

        return $data;
    }

    private function paymentUpdateData(Payment $payment): array
    {
        return [
            'booking_id' => $payment->booking_id,
            'payment_method_id' => $payment->payment_method_id,
            'payment_status_id' => $payment->payment_status_id,
            'currency_id' => $payment->currency_id,
            'transaction_reference' => $payment->transaction_reference,
            'gateway_name' => $payment->gateway_name,
            'gateway_transaction_id' => $payment->gateway_transaction_id,
            'failure_reason' => $payment->failure_reason,
            'amount' => (string) $payment->amount,
            'paid_at' => $payment->paid_at,
        ];
    }

    private function statusKeyForUi(string $status): string
    {
        return match ($status) {
            'Completed', 'completed' => 'completed',
            'Verified', 'Paid', 'paid' => 'paid',
            'Rejected', 'Cancelled' => 'cancelled',
            'Pending' => 'pending',
            'Failed' => 'failed',
            'Refunded' => 'refunded',
            'Processing' => 'processing',
            default => $status,
        };
    }

    private function sessionMetadata(Session $session, string $key): ?string
    {
        $value = data_get($session->metadata, $key);

        return $value === null ? null : (string) $value;
    }

    private function paymentIntentId(Session $session): string
    {
        $paymentIntent = $session->payment_intent;

        if (is_string($paymentIntent) && $paymentIntent !== '') {
            return $paymentIntent;
        }

        if (is_object($paymentIntent) && isset($paymentIntent->id)) {
            return (string) $paymentIntent->id;
        }

        throw ValidationException::withMessages([
            'payment' => 'The Stripe payment intent is missing.',
        ]);
    }

    private function markBookingConfirmed(Booking $booking): void
    {
        $confirmedStatus = MasterDataItem::query()
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'booking-status'))
            ->where('key', 'confirmed')
            ->where('is_active', true)
            ->first();

        if (! $confirmedStatus) {
            throw ValidationException::withMessages([
                'booking' => 'The confirmed booking status is unavailable.',
            ]);
        }

        $booking->status_id = $confirmedStatus->getKey();
        $booking->cancelled_at = null;
        $booking->save();
    }

    private function amountInCents(int|float|string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $amount, 2), 2, '');

        return (int) $whole * 100 + (int) substr(str_pad($fraction, 2, '0'), 0, 2);
    }

    private function formatAmount(int $amountInCents): string
    {
        return \sprintf(
            '%d.%02d',
            intdiv($amountInCents, 100),
            $amountInCents % 100
        );
    }
}
