<?php

namespace App\Http\Controllers;

use App\Mail\VerifyStatusPageSubscriptionMail;
use App\Models\StatusPage;
use App\Models\StatusPageSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class StatusPageSubscriptionController extends Controller
{
    public function subscribe(Request $request, string $slug): RedirectResponse
    {
        $statusPage = StatusPage::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->where('visibility', 'public')
            ->firstOrFail();

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = strtolower(trim($validated['email']));

        $subscriber = StatusPageSubscriber::query()->firstOrCreate(
            [
                'status_page_id' => $statusPage->id,
                'email' => $email,
            ],
            [
                'verified_at' => null,
                'unsubscribed_at' => null,
                'locale' => app()->getLocale(),
            ],
        );

        if ($subscriber->isActive()) {
            return back()->with('success', __('Bu e-posta adresi zaten bildirimlere abone.'));
        }

        $subscriber->forceFill([
            'token' => Str::random(64),
            'verified_at' => null,
            'unsubscribed_at' => null,
            'locale' => app()->getLocale(),
        ])->save();

        Mail::to($subscriber->email)->queue(
            (new VerifyStatusPageSubscriptionMail($subscriber))->locale($subscriber->locale),
        );

        return back()->with('success', __('Onay bağlantısı e-posta adresine gönderildi.'));
    }

    public function verify(string $token): RedirectResponse
    {
        $subscriber = StatusPageSubscriber::query()
            ->with('statusPage')
            ->where('token', $token)
            ->firstOrFail();

        $subscriber->forceFill([
            'verified_at' => now(),
            'unsubscribed_at' => null,
        ])->save();

        return redirect()
            ->route('status.show', $subscriber->statusPage->slug)
            ->with('success', __('Aboneliğin onaylandı. Kesinti ve bakım bildirimlerini alacaksın.'));
    }

    public function unsubscribe(string $token): RedirectResponse
    {
        $subscriber = StatusPageSubscriber::query()
            ->with('statusPage')
            ->where('token', $token)
            ->firstOrFail();

        $subscriber->forceFill(['unsubscribed_at' => now()])->save();

        return redirect()
            ->route('status.show', $subscriber->statusPage->slug)
            ->with('success', __('Bildirim aboneliğin iptal edildi.'));
    }
}
