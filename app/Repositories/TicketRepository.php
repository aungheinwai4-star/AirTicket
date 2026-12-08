<?php

namespace App\Repositories;

use App\Contracts\TicketInterface;

class TicketRepository extends BaseRepository implements TicketInterface
{
    public function __construct()
    {
        parent::__construct('Ticket');
    }
}
