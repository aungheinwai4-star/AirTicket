<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface CountryInterface extends BaseInterface
{
    public function customerOptions(): Collection;
}
