<?php

namespace App\Policies;

use App\Models\ShipmentException;
use App\Models\User;

class ShipmentExceptionPolicy
{
    public function view(User $user, ShipmentException $exception): bool
    {
        if ($user->isStaff()) {
            return true;
        }

        return (int) $exception->shipment->customer_id === (int) $user->id;
    }

    public function update(User $user, ShipmentException $exception): bool
    {
        return $user->isStaff();
    }
}
