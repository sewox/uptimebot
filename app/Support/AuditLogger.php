<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Throwable;

final class AuditLogger
{
    public static function record(string $action, ?Model $subject = null, ?string $description = null): void
    {
        try {
            $request = app(Request::class);

            AuditLog::query()->create([
                'user_id' => auth()->id(),
                'action' => $action,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'description' => $description,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent() ? mb_substr($request->userAgent(), 0, 255) : null,
            ]);
        } catch (Throwable) {
            // Audit logging must never break the underlying action.
        }
    }
}
