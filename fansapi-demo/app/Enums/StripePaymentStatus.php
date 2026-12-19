<?php

namespace App\Enums;

enum StripePaymentStatus: string
{
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Expired = 'expired';
    case Refunded = 'refunded';

    /**
     * Allowed state transitions map: current status => list of allowed next statuses.
     *
     * @return array<string, list<self>>
     */
    private static function transitions(): array
    {
        return [
            self::Pending->value => [self::Succeeded, self::Failed, self::Expired],
            self::Failed->value => [self::Succeeded],
            self::Succeeded->value => [self::Refunded],
            self::Expired->value => [],
            self::Refunded->value => [],
        ];
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, self::transitions()[$this->value] ?? [], true);
    }

    /**
     * Return all statuses that are allowed to transition into the given target status.
     *
     * @return list<self>
     */
    public static function allowedFrom(self $target): array
    {
        $allowed = [];

        foreach (self::cases() as $status) {
            if ($status->canTransitionTo($target)) {
                $allowed[] = $status;
            }
        }

        return $allowed;
    }
}
