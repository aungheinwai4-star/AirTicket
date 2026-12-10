<?php

namespace App\Http\Controllers\Web;

use App\Models\Payment;
use App\Services\paypals;
use App\Services\stripes;
use App\Services\CustomerAddOnSelection;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Barryvdh\DomPDF\Facade\Pdf;

class PaymentController
{
    public function showPaymentForm(Request $request, CustomerAddOnSelection $customerAddOns): View
    {
        $bookingId = (int) $request->query('booking_id', $request->session()->get('customer_booking_id', 0));
        $user = $request->user();
        $booking = $user instanceof User && $bookingId > 0
            ? $customerAddOns->checkoutDataForCustomer($user, $bookingId)
            : null;
        if ($booking) $request->session()->put('customer_booking_id', $bookingId);

        return view('payment.select_gateway', [
            'booking' => $booking,
        ]);
    }

    public function confirmDemoBooking(Request $request, CustomerAddOnSelection $customerAddOns): RedirectResponse
    {
        $data = $request->validate([
            'terms' => ['accepted'],
            'booking_id' => ['required', 'integer', 'min:1'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $booking = $customerAddOns->checkoutDataForCustomer($user, (int) $data['booking_id']);

        $confirmation = $request->session()->get('flight_checkout_confirmation');
        if (
            !\is_array($confirmation)
            || (int) ($confirmation['bookingKey'] ?? 0) !== $booking['id']
            || ($confirmation['total'] ?? null) !== ($booking['total'] ?? null)
        ) {
            $confirmation = [
                'bookingKey' => $booking['id'],
                'total' => $booking['total'] ?? null,
                'reference' => 'AN'.Str::upper(Str::random(8)),
                'confirmedAt' => now()->toAtomString(),
            ];
            $request->session()->put('flight_checkout_confirmation', $confirmation);
        }
        $request->session()->put('customer_booking_id', $booking['id']);

        return redirect()->route('payment.confirmation', ['booking_id' => $booking['id']]);
    }

    public function showDemoConfirmation(Request $request, CustomerAddOnSelection $customerAddOns): View|RedirectResponse
    {
        $confirmation = $request->session()->get('flight_checkout_confirmation');
        $bookingId = (int) $request->query('booking_id', $confirmation['bookingKey'] ?? 0);
        $user = $request->user();

        if (
            ! $user instanceof User || $bookingId < 1
            || !\is_array($confirmation)
            || (int) ($confirmation['bookingKey'] ?? 0) !== $bookingId
        ) {
            return redirect()->route('payment.select');
        }
        $booking = $customerAddOns->checkoutDataForCustomer($user, $bookingId);
        if ((float) ($confirmation['total'] ?? -1) !== $booking['total']) return redirect()->route('payment.select', ['booking_id' => $bookingId]);

        return view('payment.confirmation', [
            'booking' => $booking,
            'confirmation' => $confirmation,
        ]);
    }

    public function downloadDemoETicket(Request $request, CustomerAddOnSelection $customerAddOns): Response|RedirectResponse
    {
        $confirmation = $request->session()->get('flight_checkout_confirmation');
        $bookingId = (int) $request->query('booking_id', $confirmation['bookingKey'] ?? 0);
        $user = $request->user();

        if (
            ! $user instanceof User || $bookingId < 1
            || !\is_array($confirmation)
            || (int) ($confirmation['bookingKey'] ?? 0) !== $bookingId
        ) {
            return redirect()->route('payment.select');
        }
        $booking = $customerAddOns->checkoutDataForCustomer($user, $bookingId);
        if ((float) ($confirmation['total'] ?? -1) !== $booking['total']) return redirect()->route('payment.select', ['booking_id' => $bookingId]);

        return Pdf::loadView('payment.eticket', [
            'booking' => $booking,
            'confirmation' => $confirmation,
        ])->setPaper('a4')->download('demo-e-ticket-'.$confirmation['reference'].'.pdf');
    }

    public function processPayment(Request $request, CustomerAddOnSelection $customerAddOns)
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $bookingId = (int) $request->input('booking_id', $request->session()->get('customer_booking_id', 0));
        if ($bookingId < 1) return redirect()->route('payment.select')->withErrors(['message' => 'No booking was found to pay for.']);
        $booking = $customerAddOns->checkoutDataForCustomer($user, $bookingId);
        $gateway = $request->input('gateway');
        $paymentDetails = [];

        if ($gateway == 'paypal') {
            $paymentService = new paypals();

            // Charge via PayPal (example)
            $amount = $booking['total'];
            $paymentDetails = $paymentService->charge($amount, $paymentDetails);

            if (isset($paymentDetails['error'])) {
                return redirect()->route('payment.select')->withErrors(['message' => $paymentDetails['error']]);
            }

            // Redirect to PayPal approval URL
            return redirect()->away($paymentDetails['approval_url']);
        }

        if ($gateway == 'stripe') {
            $paymentService = new stripes();

            // Get the payment method ID from Stripe's form
            $paymentDetails = [
                'payment_method_id' => $request->input('payment_method_id'), // Replace with actual payment method ID
                'return_url' => 'http://localhost:8000/payment-success'
            ];
            $amount = $booking['total'];
            // Charge via Stripe (example)
            $paymentDetails = $paymentService->charge($amount, $paymentDetails);
            if (isset($paymentDetails['error'])) {
                return redirect()->route('payment.select')->withErrors(['message' => $paymentDetails['error']]);
            }

            // Handle successful payment (you can redirect to a success page)
            return redirect()->route('payment.success');
        }

        return redirect()->route('payment.select')->withErrors(['message' => 'Invalid payment method selected']);
    }

    // Method to handle successful PayPal payment
    public function paymentSuccess(Request $request)
    {
        // Get payment details from the query parameters
        $paymentId = $request->get('paymentId');
        $payerId = $request->get('PayerID');

        // Ensure both paymentId and payerId are present
        if (empty($paymentId) || empty($payerId)) {
            return redirect()->route('payment.select')->withErrors(['message' => 'Payment failed or canceled.']);
        }

        // You could call the PayPal service here, but since charge() already creates and executes,
        // we just show a success message.
        // Example: assuming 'charge' was successful earlier, you just want to confirm it.
        // Store payment details in the database (you can modify this as needed)
        Payment::create([
            'payment_method' => 'paypal',
            'transaction_id' => $paymentId,
            'amount' => 1000, // Assuming 'amount' is returned by the service
            'currency' => 'USD', // You can make this dynamic if needed
            'status' => 'completed',
            'user_id' => Auth::user()->id, // Assuming the user is authenticated
        ]);

        return view('payment.success');
    }
    // Method to handle PayPal cancel
    public function paymentCancel(Request $request)
    {
        // This will be called if the user cancels the payment
        return view('payment.cancel');
    }
}
