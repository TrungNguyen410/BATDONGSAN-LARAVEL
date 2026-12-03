<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PropertyPolicy
{
    /**
     * Edit, change status, delete, manage media. A listing owned by someone else answers 404, not 403,
     * exactly like PropertyService.findOwnedProperty (no ownership probing).
     */
    public function manage(User $user, Property $property): Response
    {
        return $property->broker_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound('Không tìm thấy bất động sản');
    }
}
