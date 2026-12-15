<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Refunds;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerRefundController extends Controller
{
    public function listRefunds(Request $request, Refunds $refunds): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return view('payment.refunds.index', [
            'refunds' => $refunds->forCustomer((int) $user->getKey()),
        ]);
    }

    public function refundDetails(Request $request, int $refundId, Refunds $refunds): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $refund = $refunds->findForCustomer($refundId, (int) $user->getKey());
        abort_unless($refund !== null, 404);

        return view('payment.refunds.show', [
            'refund' => $refund,
        ]);
    }
}
