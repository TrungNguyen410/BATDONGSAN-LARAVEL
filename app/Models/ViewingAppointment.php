<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ViewingAppointment extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'property_id',
        'room_label',
        'visitor_name',
        'visitor_phone',
        'note',
        'expected_move_in',
        'occupants',
        'vehicles',
        'pets',
        'requested_at',
        'status',
    ];

    protected $attributes = [
        'status' => 'PENDING',
    ];

    protected function casts(): array
    {
        return [
            'occupants' => 'integer',
            'vehicles' => 'integer',
            'pets' => 'boolean',
            'requested_at' => 'datetime',
            'status' => AppointmentStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
