<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentManagementController
{
    private const PAYMENTS_KEY = 'admin_demo_payments';
    private const HISTORY_KEY = 'admin_demo_payment_history';
    private const STATUSES = ['Verified', 'Pending', 'Failed', 'Refunded', 'Rejected'];
    private const METHODS = ['Visa', 'KBZ Pay', 'Credit Card', 'WavePay', 'MPU', 'PayPal'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'method' => ['nullable', Rule::in(self::METHODS)],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $payments = $this->applyListFilters(collect($this->payments($request)), $filters);

        return view('dashboard.payments.index', [
            'payments' => $this->paginatePayments($payments->values(), $request),
            'filters' => $filters,
            'methods' => self::METHODS,
            'statuses' => self::STATUSES,
        ]);
    }

    public function search(Request $request): View
    {
        $filters = $request->validate([
            'payment_id' => ['nullable', 'string', 'max:30'],
            'customer' => ['nullable', 'string', 'max:100'],
            'method' => ['nullable', Rule::in(self::METHODS)],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $payments = collect($this->payments($request));

        foreach (['payment_id' => 'payment_id', 'customer' => 'customer'] as $filter => $field) {
            $value = mb_strtolower(trim((string) ($filters[$filter] ?? '')), 'UTF-8');
            if ($value !== '') {
                $payments = $payments->filter(fn (array $payment): bool => str_contains(
                    mb_strtolower($payment[$field], 'UTF-8'),
                    $value
                ));
            }
        }
        $payments = $this->applyListFilters($payments, $filters);

        return view('dashboard.payments.search', [
            'payments' => $this->paginatePayments($payments->values(), $request),
            'filters' => $filters,
            'methods' => self::METHODS,
            'statuses' => self::STATUSES,
            'searched' => $request->query->count() > 0,
        ]);
    }

    public function show(Request $request): View
    {
        return view('dashboard.payments.show', [
            'payment' => $this->findPayment($request, (string) $request->route('payment')),
        ]);
    }

    public function verify(Request $request): View
    {
        $paymentId = strtoupper(trim((string) $request->query('payment_id', '')));
        $payments = $this->payments($request);

        return view('dashboard.payments.verify', [
            'payment' => $paymentId === '' ? null : ($payments[$paymentId] ?? null),
            'paymentId' => $paymentId,
        ]);
    }

    public function updateVerification(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'payment_id' => ['required', 'string', 'max:30'],
            'decision' => ['required', Rule::in(['Verified', 'Rejected'])],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        $paymentId = strtoupper(trim($validated['payment_id']));
        $payments = $this->payments($request);

        if (!isset($payments[$paymentId])) {
            return back()->withInput()->withErrors([
                'payment_id' => 'No payment was found for that payment ID.',
            ]);
        }

        $previousStatus = $payments[$paymentId]['status'];
        $payments[$paymentId]['status'] = $validated['decision'];
        $request->session()->put(self::PAYMENTS_KEY, $payments);
        $this->recordHistory(
            $request,
            $paymentId,
            $previousStatus,
            $validated['decision'],
            trim((string) ($validated['remarks'] ?? ''))
        );

        return redirect()->route('role.payments.show', ['payment' => $paymentId])
            ->with('status', 'Payment verification updated.');
    }

    public function status(Request $request): View
    {
        return view('dashboard.payments.status', [
            'payments' => $this->payments($request),
            'statuses' => self::STATUSES,
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'statuses' => ['required', 'array'],
            'statuses.*' => ['required', Rule::in(self::STATUSES)],
        ]);
        $payments = $this->payments($request);

        foreach ($validated['statuses'] as $paymentId => $status) {
            abort_unless(isset($payments[$paymentId]), 404);
            $previousStatus = $payments[$paymentId]['status'];
            if ($previousStatus !== $status) {
                $payments[$paymentId]['status'] = $status;
                $this->recordHistory($request, $paymentId, $previousStatus, $status, '');
            }
        }

        $request->session()->put(self::PAYMENTS_KEY, $payments);

        return redirect()->route('role.payments.status')
            ->with('status', 'Payment statuses saved successfully.');
    }

    public function history(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $payments = $this->applyListFilters(collect($this->payments($request)), $filters);

        return view('dashboard.payments.history', [
            'payments' => $this->paginatePayments($payments->values(), $request),
            'filters' => $filters,
            'statuses' => self::STATUSES,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'method' => ['nullable', Rule::in(self::METHODS)],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $payments = $this->applyListFilters(collect($this->payments($request)), $filters);

        return response()->streamDownload(function () use ($payments): void {
            $output = \fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Unable to export the payment report.');
            }

            \fputcsv($output, ['Payment ID', 'Customer', 'Amount', 'Payment Method', 'Status', 'Date', 'Booking Number']);
            foreach ($payments as $payment) {
                \fputcsv($output, [
                    $payment['payment_id'],
                    $payment['customer'],
                    number_format($payment['amount'], 2, '.', ''),
                    $payment['method'],
                    $payment['status'],
                    $payment['date'].' '.$payment['time'],
                    $payment['booking_no'],
                ]);
            }
            \fclose($output);
        }, 'payment-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function applyListFilters(Collection $payments, array $filters): Collection
    {
        if (!empty($filters['method'])) {
            $payments = $payments->where('method', $filters['method']);
        }
        if (!empty($filters['status'])) {
            $payments = $payments->where('status', $filters['status']);
        }
        if (!empty($filters['date_from'])) {
            $payments = $payments->filter(fn (array $payment): bool => $payment['date'] >= $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $payments = $payments->filter(fn (array $payment): bool => $payment['date'] <= $filters['date_to']);
        }

        return $payments;
    }

    private function paginatePayments(Collection $payments, Request $request): LengthAwarePaginator
    {
        $perPage = 5;
        $page = max(1, (int) $request->query('page', 1));

        return new LengthAwarePaginator(
            $payments->forPage($page, $perPage)->values(),
            $payments->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    private function findPayment(Request $request, string $paymentId): array
    {
        $payment = $this->payments($request)[strtoupper(trim($paymentId))] ?? null;
        abort_if($payment === null, 404);

        return $payment;
    }

    private function payments(Request $request): array
    {
        return $request->session()->get(self::PAYMENTS_KEY, [
            'PAY001245' => [
                'payment_id' => 'PAY001245', 'customer' => 'Aung Hein Wai',
                'email' => 'aungheinwai@gmail.com', 'phone' => '+959 123 456 789',
                'amount' => 620.00, 'method' => 'Visa', 'method_details' => 'Visa •••• 4242',
                'status' => 'Verified', 'date' => '2026-11-17', 'time' => '10:30 AM',
                'booking_no' => 'BK2026117001', 'flight' => 'SQ772', 'route' => 'Yangon → Singapore',
            ],
            'PAY001244' => [
                'payment_id' => 'PAY001244', 'customer' => 'May Thazin',
                'email' => 'may.thazin@example.com', 'phone' => '+959 421 555 018',
                'amount' => 450.00, 'method' => 'KBZ Pay', 'method_details' => 'KBZ Pay',
                'status' => 'Pending', 'date' => '2026-11-17', 'time' => '09:45 AM',
                'booking_no' => 'BK2026117002', 'flight' => 'EK348', 'route' => 'Yangon → Dubai',
            ],
            'PAY001243' => [
                'payment_id' => 'PAY001243', 'customer' => 'Ko Zaw Min',
                'email' => 'zawmin@example.com', 'phone' => '+959 777 123 456',
                'amount' => 780.00, 'method' => 'Credit Card', 'method_details' => 'Visa •••• 1924',
                'status' => 'Verified', 'date' => '2026-11-16', 'time' => '02:10 PM',
                'booking_no' => 'BK2026117003', 'flight' => 'QR721', 'route' => 'Yangon → Doha',
            ],
            'PAY001242' => [
                'payment_id' => 'PAY001242', 'customer' => 'Thandar Htwe',
                'email' => 'thandar@example.com', 'phone' => '+959 250 987 321',
                'amount' => 520.00, 'method' => 'WavePay', 'method_details' => 'WavePay',
                'status' => 'Pending', 'date' => '2026-11-16', 'time' => '10:15 AM',
                'booking_no' => 'BK2026117004', 'flight' => 'NH203', 'route' => 'Yangon → Tokyo',
            ],
            'PAY001241' => [
                'payment_id' => 'PAY001241', 'customer' => 'Min Khant',
                'email' => 'minkhant@example.com', 'phone' => '+959 421 777 902',
                'amount' => 390.00, 'method' => 'MPU', 'method_details' => 'MPU',
                'status' => 'Failed', 'date' => '2026-11-15', 'time' => '05:40 PM',
                'booking_no' => 'BK2026117005', 'flight' => 'BA215', 'route' => 'Yangon → London',
            ],
            'PAY001240' => [
                'payment_id' => 'PAY001240', 'customer' => 'Su Myat',
                'email' => 'su.myat@example.com', 'phone' => '+959 421 334 218',
                'amount' => 650.00, 'method' => 'Visa', 'method_details' => 'Visa •••• 5301',
                'status' => 'Failed', 'date' => '2026-11-15', 'time' => '03:25 PM',
                'booking_no' => 'BK2026117006', 'flight' => 'SQ619', 'route' => 'Yangon → Singapore',
            ],
            'PAY001239' => [
                'payment_id' => 'PAY001239', 'customer' => 'Aye Chan',
                'email' => 'aye.chan@example.com', 'phone' => '+959 421 223 814',
                'amount' => 720.00, 'method' => 'Credit Card', 'method_details' => 'Mastercard •••• 3810',
                'status' => 'Refunded', 'date' => '2026-11-14', 'time' => '11:20 AM',
                'booking_no' => 'BK2026117007', 'flight' => 'TG302', 'route' => 'Yangon → Bangkok',
            ],
        ]);
    }

    private function recordHistory(
        Request $request,
        string $paymentId,
        string $previousStatus,
        string $status,
        string $remarks
    ): void {
        $history = $request->session()->get(self::HISTORY_KEY, []);
        array_unshift($history, [
            'payment_id' => $paymentId,
            'previous_status' => $previousStatus,
            'status' => $status,
            'remarks' => $remarks,
            'user' => $request->user()->first_name ?: $request->user()->name,
            'date' => now()->toDateTimeString(),
        ]);
        $request->session()->put(self::HISTORY_KEY, \array_slice($history, 0, 100));
    }
}
