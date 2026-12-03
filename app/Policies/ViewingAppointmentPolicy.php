<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;
use App\Models\ViewingAppointment;
use Illuminate\Auth\Access\Response;

class ViewingAppointmentPolicy
{
    /** Port of BookingService.updateStatusForBrokerOwner: not the owner => 404 "Không tìm thấy lịch hẹn". */
    public function updateAsBroker(User $user, ViewingAppointment $appointment): Response
    {
        $ownsProperty = Property::whereKey($appointment->property_id)
            ->where('broker_id', $user->id)
            ->exists();

        return $ownsProperty
            ? Response::allow()
            : Response::denyAsNotFound('Không tìm thấy lịch hẹn');
    }
}
