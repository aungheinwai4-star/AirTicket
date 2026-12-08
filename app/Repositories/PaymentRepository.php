<?php

namespace App\Repositories;

use App\Contracts\PaymentInterface;

class PaymentRepository extends BaseRepository implements PaymentInterface
{
    public function __construct()
    {
        parent::__construct('Payment');
    }
}
