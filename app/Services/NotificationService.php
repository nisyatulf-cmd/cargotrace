<?php

namespace App\Services;

use App\Mail\ShipmentAlertMail;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Dispatches in-app notifications and optional email alerts to shipment customers and operational staff.
 */
class NotificationService
{
    public function notifyUser(
        User|int $user,
        string $type,
        string $title,
        string $message,
        ?Shipment $shipment = null,
        bool $sendEmail = true
    ): Notification {
        $recipient = $user instanceof User ? $user : User::query()->find($user);
        $userId = $recipient ? $recipient->id : (int) $user;

        $notification = Notification::query()->create([
            'user_id' => $userId,
            'shipment_id' => $shipment?->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);

        if ($sendEmail && $recipient && ! empty($recipient->email)) {
            try {
                Mail::to($recipient->email)->send(new ShipmentAlertMail($title, $message, $shipment));
            } catch (Throwable $e) {
                Log::warning('Email notification skipped: ' . $e->getMessage());
            }
        }

        return $notification;
    }

    public function notifyShipmentCustomer(
        Shipment $shipment,
        string $type,
        string $title,
        string $message
    ): Notification {
        return $this->notifyUser(
            $shipment->customer_id,
            $type,
            $title,
            $message,
            $shipment
        );
    }

    public function notifyOperators(
        string $type,
        string $title,
        string $message,
        ?Shipment $shipment = null
    ): void {
        $staffUsers = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_OPERATOR])
            ->where('is_active', true)
            ->get();

        foreach ($staffUsers as $staff) {
            $this->notifyUser($staff, $type, $title, $message, $shipment, false);
        }
    }
}
