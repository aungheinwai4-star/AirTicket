<?php

namespace App\Services;

use App\Contracts\CountryInterface;
use Illuminate\Database\Eloquent\Collection;

class Countries extends Common
{
    public function __construct(private CountryInterface $countries)
    {
        parent::__construct($countries);
    }

    public function customerOptions(): Collection
    {
        return $this->countries->customerOptions();
    }
}
