<?php

namespace App\Contracts;

use App\Models\Refund;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface RefundInterface extends BaseInterface
{
    public function forCustomer(int $userId): LengthAwarePaginator;

    public function findForCustomer(int $refundId, int $userId): ?Refund;

    public function forCancellation(int $cancellationId): Collection;

    public function pendingReviewStatusId(): ?int;

    public function statusId(string $status): ?int;

    public function forAdmin(array $filters = []): LengthAwarePaginator;

    public function findForAdmin(int $refundId): ?Refund;
}
