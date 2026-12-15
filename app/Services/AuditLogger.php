<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public static function log(string $action, ?Model $subject = null, array $old = [], array $new = [], ?int $restaurantId = null): AuditLog
    {
        // auth:<guard> middleware switches the default guard, so Auth::user() is the actor of this request.
        $user = Auth::user();
        $user = $user instanceof User ? $user : null;

        return AuditLog::create([
            'user_id' => $user?->id,
            'restaurant_id' => $restaurantId ?? ($subject && isset($subject->restaurant_id) ? $subject->restaurant_id : null),
            'action' => $action,
            'auditable_type' => $subject ? $subject->getMorphClass() : null,
            'auditable_id' => $subject?->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 255),
        ]);
    }
}
