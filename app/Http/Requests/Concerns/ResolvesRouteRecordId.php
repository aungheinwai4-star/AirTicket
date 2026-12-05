<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Database\Eloquent\Model;

trait ResolvesRouteRecordId
{
    protected function routeRecordId(string ...$parameters): int|string|null
    {
        foreach ($parameters as $parameter) {
            $record = $this->route($parameter);

            if ($record instanceof Model) {
                return $record->getKey();
            }

            if (is_int($record)) {
                return $record;
            }

            if (is_string($record) && ctype_digit($record)) {
                return (int) $record;
            }
        }

        return null;
    }
}
