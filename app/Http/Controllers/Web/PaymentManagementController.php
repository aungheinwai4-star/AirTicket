<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentManagementController extends Controller
{
    private const HISTORY_KEY = 'admin_payment_history';
    private const STATUSES = ['Completed', 'Pending', 'Failed', 'Refunded', 'Rejected'];
    private const STATUS_FILTER_VALUES = [
        'Completed', 'Verified', 'Pending', 'Failed', 'Refunded', 'Rejected',
        'completed', 'paid', 'pending', 'failed', 'refunded', 'cancelled', 'processing',
    ];

    public function __construct(private Payments $payments)
    {
        parent::__construct($this->payments);
    }

    protected function getBladePath(?string $override = null): string
    {
        $routeName = $override ?? request()->route()?->getName();
        $action = $routeName ? substr($routeName, strrpos($routeName, '.') + 1) : 'index';

        return match ($action) {
            'create', 'store', 'edit', 'update' => 'dashboard.payments.form',
            'show' => 'dashboard.payments.show',
            'search' => 'dashboard.payments.search',
            'history' => 'dashboard.payments.history',
            'verify', 'verify.update' => 'dashboard.payments.verify',
            'status', 'status.update' => 'dashboard.payments.status',
            default => 'dashboard.payments.index',
        };
    }

    public function index(): View
    {
        $request = request();
        $this->authorize('viewAny', Payment::class);
        $filters = $this->validateListFilters($request);
        $this->normalizeFilters($filters);

        return view('dashboard.payments.index', [
            'payments' => $this->records($this->payments->allByRole()),
            'filters' => $filters,
            'methods' => $this->payments->getPaymentMethods(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function search(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);
        $filters = $request->validate([
            'payment_id' => ['nullable', 'string', 'max:100'],
            'customer' => ['nullable', 'string', 'max:100'],
            'method' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::in(self::STATUS_FILTER_VALUES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $this->normalizeFilters($filters);

        return view('dashboard.payments.search', [
            'payments' => $this->records($this->payments->allByRole()),
            'filters' => $filters,
            'methods' => $this->payments->getPaymentMethods(),
            'statuses' => self::STATUSES,
            'searched' => $request->query->count() > 0,
        ]);
    }

    public function createPage(): View
    {
        $model = $this->payments->getModelInstance();
        $this->authorize('create', $model::class);

        return view($this->getBladePath(), $this->payments->getFormData());
    }

    public function store(Request $request)
    {
        $this->authorize('create', Payment::class);

        return parent::store($request);
    }

    public function editPage($id = null): View
    {
        $id = request()->route('id') ?? $id;
        abort_if($id === null, 404);

        $payment = $this->payments->findById((int) $id);
        $this->authorize('update', $payment);

        return view($this->getBladePath(), array_merge(
            ['data' => $payment],
            $this->payments->getFormData($payment)
        ));
    }

    public function show($payment): View
    {
        $payment = $this->payments->findForAdmin((string) request()->route('payment', $payment));
        $this->authorize('view', $payment);

        return view('dashboard.payments.show', [
            'payment' => $this->payments->adminRecord($payment),
        ]);
    }

    public function verify(Request $request): View
    {
        $paymentId = strtoupper(trim((string) $request->query('payment_id', '')));
        $payment = null;

        if ($paymentId !== '') {
            try {
                $payment = $this->payments->adminRecord($this->payments->findForAdmin($paymentId));
            } catch (ModelNotFoundException) {
                $payment = null;
            }
        }

        return view('dashboard.payments.verify', [
            'payment' => $payment,
            'paymentId' => $paymentId,
        ]);
    }

    public function updateVerification(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'payment_id' => ['required', 'string', 'max:100'],
            'decision' => ['required', Rule::in(['Completed', 'Verified', 'Rejected'])],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        $paymentId = strtoupper(trim($validated['payment_id']));

        try {
            $previous = $this->payments->adminRecord($this->payments->findForAdmin($paymentId));
            $payment = $this->payments->updateStatusByReference($paymentId, $validated['decision']);
        } catch (ModelNotFoundException) {
            return back()->withInput()->withErrors([
                'payment_id' => 'No payment was found for that payment ID.',
            ]);
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        $record = $this->payments->adminRecord($payment);
        $this->recordHistory(
            $request,
            $record['payment_id'],
            $previous['status'],
            $validated['decision'],
            trim((string) ($validated['remarks'] ?? ''))
        );

        return redirect()->route('role.payments.show', ['payment' => $record['payment_id']])
            ->with('status', 'Payment verification updated.');
    }

    public function status(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);

        return view('dashboard.payments.status', [
            'payments' => $this->records($this->payments->allByRole()),
            'statuses' => self::STATUSES,
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'statuses' => ['required', 'array'],
            'statuses.*' => ['required', Rule::in(self::STATUSES)],
        ]);

        try {
            foreach ($validated['statuses'] as $paymentId => $status) {
                $previous = $this->payments->adminRecord($this->payments->findForAdmin((string) $paymentId));
                $payment = $this->payments->updateStatusByReference((string) $paymentId, $status);
                $record = $this->payments->adminRecord($payment);
                $this->recordHistory($request, $record['payment_id'], $previous['status'], $status, '');
            }
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        return redirect()->route('role.payments.status')
            ->with('status', 'Payment statuses saved successfully.');
    }

    public function history(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(self::STATUS_FILTER_VALUES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $history = collect($request->session()->get(self::HISTORY_KEY, []));
        $history = $this->filterHistory($history, $filters)->values();

        return view('dashboard.payments.history', [
            'history' => $history,
            'filters' => $filters,
            'statuses' => self::STATUSES,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validateListFilters($request);
        $this->normalizeFilters($filters);
        $payments = $this->payments->allByRole()->getCollection();

        return response()->streamDownload(function () use ($payments): void {
            $output = \fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Unable to export the payment report.');
            }

            \fputcsv($output, ['Payment ID', 'Customer', 'Amount', 'Payment Method', 'Status', 'Date', 'Booking Number']);
            foreach ($payments as $payment) {
                $record = $this->payments->adminRecord($payment);
                \fputcsv($output, [
                    $record['payment_id'],
                    $record['customer'],
                    number_format($record['amount'], 2, '.', ''),
                    $record['method'],
                    $record['status'],
                    $record['date'].' '.$record['time'],
                    $record['booking_no'],
                ]);
            }
            \fclose($output);
        }, 'payment-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validateListFilters(Request $request): array
    {
        return $request->validate([
            'method' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::in(self::STATUS_FILTER_VALUES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
    }

    private function normalizeFilters(array $filters): array
    {
        $normalized = $filters;

        if (! empty($normalized['status'])) {
            $normalized['status'] = match ($normalized['status']) {
                'Completed' => 'completed',
                'Verified' => 'paid',
                'Rejected' => 'cancelled',
                'Pending' => 'pending',
                'Failed' => 'failed',
                'Refunded' => 'refunded',
                default => $normalized['status'],
            };
        }

        request()->merge($normalized);

        return $normalized;
    }

    private function filterHistory($history, array $filters)
    {
        if (! empty($filters['status'])) {
            $status = $this->statusFilterKey($filters['status']);
            $history = $history->filter(fn (array $record): bool =>
                $this->statusFilterKey($record['status']) === $status
                || ($status === 'completed' && $this->statusFilterKey($record['status']) === 'paid')
            );
        }

        if (! empty($filters['date_from'])) {
            $history = $history->filter(fn (array $record): bool =>
                substr((string) $record['date'], 0, 10) >= $filters['date_from']
            );
        }

        if (! empty($filters['date_to'])) {
            $history = $history->filter(fn (array $record): bool =>
                substr((string) $record['date'], 0, 10) <= $filters['date_to']
            );
        }

        return $history;
    }

    private function statusFilterKey(string $status): string
    {
        return match ($status) {
            'Completed', 'completed' => 'completed',
            'Verified', 'paid' => 'paid',
            'Pending', 'pending' => 'pending',
            'Failed', 'failed' => 'failed',
            'Refunded', 'refunded' => 'refunded',
            'Rejected', 'cancelled' => 'cancelled',
            'Processing', 'processing' => 'processing',
            default => strtolower($status),
        };
    }

    private function records(LengthAwarePaginator $payments): LengthAwarePaginator
    {
        return $payments->setCollection(
            $payments->getCollection()->map(fn (Payment $payment) => $this->payments->adminRecord($payment))
        );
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
