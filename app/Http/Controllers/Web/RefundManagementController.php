<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Airline;
use App\Models\Payment;
use App\Models\User;
use App\Services\Refunds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RefundManagementController extends Controller
{
    public function __construct(private Refunds $refunds) {}

    public function index(): View
    {
        $this->authorize('viewAny', Payment::class);
        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in([
                'pending-review', 'pending', 'processing', 'completed', 'failed', 'cancelled', 'rejected',
            ])],
            'airline_id' => ['nullable', 'integer', 'exists:airlines,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        return view('dashboard.refunds.index', [
            'refunds' => $this->refunds->forAdmin($filters),
            'filters' => $filters,
            'airlines' => Airline::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function showRefund(Request $request): View
    {
        $refund = (int) $request->route('refund');
        $record = $this->refunds->findForAdmin($refund);
        abort_unless($record !== null, 404);
        $this->authorize('view', $record->payment);

        return view('dashboard.refunds.show', [
            'refund' => $record,
        ]);
    }

    public function process(Request $request): RedirectResponse
    {
        $refund = (int) $request->route('refund');
        $record = $this->refunds->findForAdmin($refund);
        abort_unless($record !== null, 404);
        $this->authorize('processRefund', $record->payment);
        $admin = $request->user();
        abort_unless($admin instanceof User, 403);

        try {
            $processed = $this->refunds->process($refund, $admin);
        } catch (ValidationException $exception) {
            return redirect()->route('role.refunds.show', ['refund' => $refund])
                ->withErrors($exception->errors());
        }

        if ($processed->status?->key === 'failed') {
            return redirect()->route('role.refunds.show', ['refund' => $refund])
                ->withErrors(['refund' => $processed->failure_reason ?: 'The payment provider reported that the refund failed.']);
        }

        $isKbzTestSimulation = $processed->payment?->gateway_name === 'kbz-test';
        $statusMessage = $isKbzTestSimulation
            ? 'KBZ Pay test refund simulation completed. No money was transferred.'
            : ($processed->status?->key === 'completed'
                ? 'Stripe confirmed the refund.'
                : 'The refund request was sent to Stripe and is awaiting provider confirmation.');

        return redirect()->route('role.refunds.show', ['refund' => $refund])
            ->with('status', $statusMessage);
    }
}
