<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\CancellationPolicies;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CancellationPolicyManagementController extends Controller
{
    public function __construct(private CancellationPolicies $policies) {}

    public function index(): View
    {
        return view('dashboard.cancellation-policies.index', [
            'policies' => $this->policies->all(),
        ]);
    }

    public function create(): View
    {
        return view('dashboard.cancellation-policies.form', [
            'policy' => null,
            'options' => $this->policies->options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->policies->create($this->validated($request));

        return redirect()->route('role.cancellation-policies.index')
            ->with('status', 'Cancellation policy created.');
    }

    public function edit(Request $request): View
    {
        $policy = (int) $request->route('policy');
        $record = $this->policies->find($policy);
        abort_unless($record !== null, 404);

        return view('dashboard.cancellation-policies.form', [
            'policy' => $record,
            'options' => $this->policies->options(),
        ]);
    }

    public function updatePolicy(Request $request): RedirectResponse
    {
        $policy = (int) $request->route('policy');
        $this->policies->update($policy, $this->validated($request));

        return redirect()->route('role.cancellation-policies.index')
            ->with('status', 'Cancellation policy updated.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'airline_id' => ['required', 'integer', Rule::exists('airlines', 'id')],
            'fare_id' => ['nullable', 'integer', Rule::exists('fares', 'id')],
            'seat_class_id' => ['nullable', 'integer', Rule::exists('master_data_items', 'id')],
            'currency_id' => ['nullable', 'integer', Rule::exists('master_data_items', 'id')],
            'minimum_hours_before_departure' => ['required', 'integer', 'min:0'],
            'refundable_base_fare' => ['sometimes', 'boolean'],
            'refundable_taxes' => ['sometimes', 'boolean'],
            'refundable_service_fees' => ['sometimes', 'boolean'],
            'refundable_seat_fees' => ['sometimes', 'boolean'],
            'refundable_add_ons' => ['sometimes', 'boolean'],
            'airline_initiated_full_refund' => ['sometimes', 'boolean'],
            'fee_type' => ['required', Rule::in(['fixed', 'percentage'])],
            'fee_amount' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        foreach ([
            'refundable_base_fare',
            'refundable_taxes',
            'refundable_service_fees',
            'refundable_seat_fees',
            'refundable_add_ons',
            'airline_initiated_full_refund',
            'is_active',
        ] as $field) {
            $data[$field] = $request->boolean($field);
        }

        return $data;
    }
}
