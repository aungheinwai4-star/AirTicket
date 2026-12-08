<?php

namespace App\Services;

use App\Contracts\PaymentInterface;
use App\Models\Booking;
use App\Models\MasterDataItem;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Payments extends Common
{
    public function __construct(PaymentInterface $payments)
    {
        parent::__construct($payments);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->repository->query()->with([
            'booking:id,user_id,flight_id,booking_reference,pnr,total_amount',
            'booking.user:id,first_name,middle_name,last_name,email',
            'booking.flight:id,flight_number',
            'paymentMethod:id,value,label',
            'paymentStatus:id,key,value,label',
            'currency:id,value,label',
        ]);

        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'payment_status_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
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

        foreach (['booking_id', 'payment_status_id'] as $filter) {
            if (! empty($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }

        return $query->orderByDesc('id')->paginate(15)->withQueryString();
    }

    public function getIndexData(): array
    {
        return [
            'bookings' => $this->bookingOptions(),
            'statuses' => $this->masterDataOptions('payment-status'),
        ];
    }

    public function getFormData(?Payment $payment = null): array
    {
        return [
            'bookings' => $this->bookingOptions($payment),
            'paymentMethods' => $this->masterDataOptions('payment-method', $payment?->payment_method_id),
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
                    'payment_status_id' => 'A payment must first be recorded as paid before it can be refunded.',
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

            if ($currentStatus === 'refunded') {
                throw ValidationException::withMessages([
                    'payment' => 'Refunded payment records cannot be changed.',
                ]);
            }

            if ($currentStatus === 'paid') {
                $this->validateSettledPaymentUpdate($current, $data, $statusKey);
            } elseif ($statusKey !== 'refunded') {
                $this->validateAmount($booking, (string) $data['amount'], $current);
            } else {
                throw ValidationException::withMessages([
                    'payment_status_id' => 'Only a paid payment can be marked as refunded.',
                ]);
            }

            $data = $this->applyPaidAt($data, $statusKey, $current);

            return parent::update($id, $data);
        });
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

        if (! \in_array($statusKey, ['paid', 'refunded'], true)) {
            throw ValidationException::withMessages([
                'payment_status_id' => 'A paid payment can only remain paid or be marked as refunded.',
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
