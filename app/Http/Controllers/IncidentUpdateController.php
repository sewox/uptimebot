<?php

namespace App\Http\Controllers;

use App\Http\Requests\IncidentUpdateRequest;
use App\Models\Incident;
use App\Monitoring\StatusPageNotifier;
use Illuminate\Http\RedirectResponse;

class IncidentUpdateController extends Controller
{
    public function store(
        IncidentUpdateRequest $request,
        Incident $incident,
        StatusPageNotifier $notifier,
    ): RedirectResponse {
        $data = $request->validated();

        $update = $incident->updates()->create([
            'user_id' => $request->user()?->id,
            'status' => $data['status'],
            'body' => $data['body'],
            'is_public' => $data['is_public'],
        ]);

        if ($update->is_public) {
            $notifier->incidentUpdate($incident->fresh(['monitor.project']), $update);
        }

        return back()->with('success', $update->is_public
            ? __('Kesinti güncellemesi yayınlandı ve abonelere gönderildi.')
            : __('İç güncelleme kaydedildi.'));
    }
}
