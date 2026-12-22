<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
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
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    public function paymentMethods(): View
    {
        $this->authorize('viewAny', Payment::class);
        $category = $this->paymentMethodCategory();
        $methods = MasterDataItem::query()
            ->where('master_data_category_id', $category->getKey())
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('value')
            ->paginate(15);

        return view('dashboard.payments.methods.index', [
            'methods' => $methods,
            'category' => $category,
        ]);
    }

    public function createPaymentMethod(): View
    {
        $this->authorize('viewAny', Payment::class);

        return view('dashboard.payments.methods.form', [
            'category' => $this->paymentMethodCategory(),
            'method' => null,
        ]);
    }

    public function paymentMethodImage(string $method): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $method = $this->findPaymentMethod($method);

        abort_if(! $method->image_path, 404);
        abort_unless(Storage::disk('public')->exists($method->image_path), 404);

        return response()->file(
            Storage::disk('public')->path($method->image_path),
            [
                'Content-Type' => Storage::disk('public')->mimeType($method->image_path) ?: 'application/octet-stream',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]
        );
    }

    public function storePaymentMethod(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Payment::class);
        $category = $this->paymentMethodCategory();
        $validated = $this->validatePaymentMethod($request, $category);
        $validated['master_data_category_id'] = $category->getKey();
        $validated['is_active'] = $request->boolean('is_active');
        $methodName = trim($validated['label']);
        $baseKey = Str::slug($methodName);
        $baseKey = $baseKey !== '' ? Str::limit($baseKey, 80, '') : 'payment-method';
        $key = $baseKey;
        $counter = 2;
        while (MasterDataItem::query()
            ->where('master_data_category_id', $category->getKey())
            ->where('key', $key)
            ->exists()) {
            $key = Str::limit($baseKey, 76, '').'-'.$counter;
            $counter++;
        }
        $validated['key'] = $key;
        $validated['value'] = $methodName;
        $validated['label'] = $methodName;
        $validated['description'] = null;
        $validated['sort_order'] = 0;

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')
                ->store('payment-methods', 'public');
        }

        MasterDataItem::query()->create($validated);

        return redirect()->route('payment-methods.index')
            ->with('status', 'Payment method created successfully.');
    }

    public function editPaymentMethod(string $method): View
    {
        $this->authorize('viewAny', Payment::class);
        $method = $this->findPaymentMethod($method);
        abort_unless(
            (int) $method->master_data_category_id === (int) $this->paymentMethodCategory()->getKey(),
            404
        );

        return view('dashboard.payments.methods.form', [
            'category' => $this->paymentMethodCategory(),
            'method' => $method,
        ]);
    }

    public function updatePaymentMethod(Request $request, string $method): RedirectResponse
    {
        $this->authorize('viewAny', Payment::class);
        $category = $this->paymentMethodCategory();
        $method = $this->findPaymentMethod($method);
        abort_unless((int) $method->master_data_category_id === (int) $category->getKey(), 404);

        $validated = $this->validatePaymentMethod($request, $category, $method);
        $validated['is_active'] = $request->boolean('is_active');
        $methodName = trim($validated['label']);
        $validated['value'] = $methodName;
        $validated['label'] = $methodName;

        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')
                ->store('payment-methods', 'public');
            if ($method->image_path) {
                Storage::disk('public')->delete($method->image_path);
            }
            $validated['image_path'] = $newImagePath;
        }

        $method->update($validated);

        return redirect()->route('payment-methods.index')
            ->with('status', 'Payment method updated successfully.');
    }

    public function destroyPaymentMethod(string $method): RedirectResponse
    {
        $this->authorize('viewAny', Payment::class);
        $method = $this->findPaymentMethod($method);
        abort_unless(
            (int) $method->master_data_category_id === (int) $this->paymentMethodCategory()->getKey(),
            404
        );

        if (Payment::query()->where('payment_method_id', $method->getKey())->exists()) {
            return back()->withErrors([
                'method' => 'This payment method is linked to payment records and cannot be deleted.',
            ]);
        }

        try {
            if ($method->image_path) {
                Storage::disk('public')->delete($method->image_path);
            }
            $method->delete();
        } catch (QueryException) {
            return back()->withErrors([
                'method' => 'This payment method cannot be deleted because it is linked to other records.',
            ]);
        }

        return redirect()->route('payment-methods.index')
            ->with('status', 'Payment method deleted successfully.');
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

    private function paymentMethodCategory(): MasterDataCategory
    {
        $category = MasterDataCategory::query()
            ->where('key', 'payment-method')
            ->first();

        abort_if($category === null, 500, 'The payment-method master data category is missing.');

        return $category;
    }

    private function findPaymentMethod(string $method): MasterDataItem
    {
        $id = ctype_digit($method) ? (int) $method : 0;
        abort_if($id < 1, 404);

        /** @var MasterDataItem $paymentMethod */
        $paymentMethod = MasterDataItem::query()->findOrFail($id);

        return $paymentMethod;
    }

    private function validatePaymentMethod(
        Request $request,
        MasterDataCategory $category,
        ?MasterDataItem $method = null
    ): array {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'account_holder_name' => ['nullable', 'string', 'max:255'],
            'image' => [
                $method === null ? 'nullable' : 'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
            ],
        ]);

        $validated['account_number'] = filled($validated['account_number'] ?? null)
            ? trim($validated['account_number'])
            : null;
        $validated['account_holder_name'] = filled($validated['account_holder_name'] ?? null)
            ? trim($validated['account_holder_name'])
            : null;
        $validated['label'] = trim($validated['label']);
        unset($validated['image']);
        $validated['sort_order'] = 0;

        return $validated;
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
