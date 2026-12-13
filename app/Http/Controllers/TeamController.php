<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeamMemberRequest;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::query()
            ->orderByDesc('is_admin')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_admin' => $user->is_admin,
                'is_self' => $user->id === $request->user()->id,
                'created_at' => $user->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Team/Index', [
            'users' => $users,
            'adminCount' => User::query()->where('is_admin', true)->count(),
        ]);
    }

    public function store(TeamMemberRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        $user->forceFill([
            'is_admin' => $data['is_admin'],
            'email_verified_at' => now(),
        ])->save();

        AuditLogger::record('team.user_created', $user, $user->email);

        return back()->with('success', __('Kullanıcı oluşturuldu.'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'is_admin' => ['required', 'boolean'],
        ]);

        if ($user->is_admin && ! $data['is_admin'] && $this->adminCount() <= 1) {
            return back()->with('error', __('Son yöneticinin yetkisi kaldırılamaz.'));
        }

        $user->forceFill(['is_admin' => $data['is_admin']])->save();

        AuditLogger::record('team.user_updated', $user, $user->is_admin ? 'admin' : 'user');

        return back()->with('success', __('Kullanıcı yetkisi güncellendi.'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', __('Kendi hesabınızı silemezsiniz.'));
        }

        if ($user->is_admin && $this->adminCount() <= 1) {
            return back()->with('error', __('Son yönetici silinemez.'));
        }

        AuditLogger::record('team.user_deleted', $user, $user->email);

        $user->delete();

        return back()->with('success', __('Kullanıcı silindi.'));
    }

    private function adminCount(): int
    {
        return User::query()->where('is_admin', true)->count();
    }
}
