<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentsRequest;
use App\Models\Payment;
use App\Services\Payments;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentRecordController extends Controller
{
    public function __construct(private Payments $payments)
    {
        parent::__construct($this->payments);
    }

    public function listRecords(): View
    {
        $this->authorize('viewAny', Payment::class);

        return view('payment-records.index', array_merge(
            ['payments' => $this->payments->allByRole(current_role() ?? 'guest')],
            $this->payments->getIndexData()
        ));
    }

    public function createRecord(): View
    {
        $this->authorize('create', Payment::class);

        return view('payment-records.create', $this->payments->getFormData());
    }

    public function saveRecord(PaymentsRequest $request): RedirectResponse
    {
        $this->authorize('create', Payment::class);
        $payment = $this->payments->create($request->validated());

        return redirect()->route('role.payment-records.show', ['id' => $payment->getKey()])
            ->with('success', 'Payment record created successfully.');
    }

    public function viewRecord(int $id): View
    {
        $payment = $this->payments->findById($id);
        $this->authorize('view', $payment);

        return view('payment-records.show', ['payment' => $payment]);
    }

    public function editRecord(int $id): View
    {
        $payment = $this->payments->findById($id);
        $this->authorize('update', $payment);
        abort_if($payment->paymentStatus?->key === 'refunded', 403);

        return view('payment-records.edit', array_merge(
            ['payment' => $payment],
            $this->payments->getFormData($payment)
        ));
    }

    public function updateRecord(PaymentsRequest $request, int $id): RedirectResponse
    {
        $payment = $this->payments->findById($id);
        $this->authorize('update', $payment);
        $this->payments->update($id, $request->validated());

        return redirect()->route('role.payment-records.show', ['id' => $id])
            ->with('success', 'Payment record updated successfully.');
    }

    public function deleteRecord(int $id): RedirectResponse
    {
        $payment = $this->payments->findById($id);
        $this->authorize('delete', $payment);
        $this->payments->delete($id);

        return redirect()->route('role.payment-records.index')
            ->with('success', 'Payment record deleted successfully.');
    }
}
