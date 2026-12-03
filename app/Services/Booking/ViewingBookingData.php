<?php

namespace App\Services\Booking;

use App\Support\Format\ViDate;
use Carbon\CarbonImmutable;

/** Port of CreateViewingRequest (validated by the form requests before it reaches the service). */
class ViewingBookingData
{
    public function __construct(
        public readonly string $visitorName,
        public readonly string $visitorPhone,
        public readonly ?string $roomLabel = null,
        public readonly ?string $note = null,
        public readonly ?string $expectedMoveIn = null,
        public readonly ?int $occupants = null,
        public readonly ?int $vehicles = null,
        public readonly ?bool $pets = null,
        public readonly ?CarbonImmutable $requestedAt = null,
    ) {
    }

    /** @param array<string, mixed> $input validated input, snake_case keys */
    public static function fromArray(array $input): self
    {
        return new self(
            visitorName: (string) $input['visitor_name'],
            visitorPhone: (string) $input['visitor_phone'],
            roomLabel: self::stringOrNull($input['room_label'] ?? null),
            note: self::stringOrNull($input['note'] ?? null),
            expectedMoveIn: self::stringOrNull($input['expected_move_in'] ?? null),
            occupants: isset($input['occupants']) ? (int) $input['occupants'] : null,
            vehicles: isset($input['vehicles']) ? (int) $input['vehicles'] : null,
            pets: isset($input['pets']) ? filter_var($input['pets'], FILTER_VALIDATE_BOOLEAN) : null,
            // A time without an offset is what a visitor in Vietnam typed; read it in that zone, not as UTC.
            requestedAt: isset($input['requested_at']) && $input['requested_at'] !== ''
                ? CarbonImmutable::parse($input['requested_at'], ViDate::ZONE)->utc()
                : null,
        );
    }

    /** @return array<string, mixed> serializable form, kept in the session between the two booking steps */
    public function toArray(): array
    {
        return [
            'visitor_name' => $this->visitorName,
            'visitor_phone' => $this->visitorPhone,
            'room_label' => $this->roomLabel,
            'note' => $this->note,
            'expected_move_in' => $this->expectedMoveIn,
            'occupants' => $this->occupants,
            'vehicles' => $this->vehicles,
            'pets' => $this->pets,
            'requested_at' => $this->requestedAt?->toIso8601ZuluString('microsecond'),
        ];
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
