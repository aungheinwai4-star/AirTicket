<?php

namespace App\Services;

use App\Contracts\CountryInterface;
use App\Models\Country;
use Illuminate\Database\Eloquent\Collection;

class Countries extends Common
{
    private const CUSTOMER_CALLING_CODES = [
        'BN' => '+673',
        'KH' => '+855',
        'ID' => '+62',
        'LA' => '+856',
        'MY' => '+60',
        'MM' => '+95',
        'PH' => '+63',
        'SG' => '+65',
        'TH' => '+66',
        'TL' => '+670',
        'VN' => '+84',
    ];

    public function __construct(private CountryInterface $countries)
    {
        parent::__construct($countries);
    }

    public function customerOptions(): Collection
    {
        return $this->countries->customerOptions()->each(function (Country $country): void {
            $iso2 = (string) $country->getAttribute('iso2');
            $country->setAttribute(
                'calling_code',
                self::CUSTOMER_CALLING_CODES[$iso2] ?? null
            );
        });
    }
}
