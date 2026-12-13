<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeamMemberRequest;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
                'is_admin' => $user->isAdmin(),
                'role' => $user->role ?? ($user->is_admin ? 'admin' : 'member'),
                'is_self' => $user->id === $request->user()->id,
                'created_at' => $user->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Team/Index', [
            'users' => $users,
            'adminCount' => User::query()->where('role', 'admin')->count(),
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
            'role' => $data['role'],
            'email_verified_at' => now(),
        ])->save();

        AuditLogger::record('team.user_created', $user, $user->email);

        return back()->with('success', __('Kullanıcı oluşturuldu.'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if (! $request->has('role') && $request->has('is_admin')) {
            $request->merge(['role' => $request->boolean('is_admin') ? 'admin' : 'member']);
        }

        $data = $request->validate([
            'role' => ['required', Rule::in(['admin', 'member', 'viewer'])],
        ]);

        if ($user->isAdmin() && $data['role'] !== 'admin' && $this->adminCount() <= 1) {
            return back()->with('error', __('Son yöneticinin yetkisi kaldırılamaz.'));
        }

        $user->forceFill(['role' => $data['role']])->save();

        AuditLogger::record('team.user_updated', $user, $user->role);

        return back()->with('success', __('Kullanıcı yetkisi güncellendi.'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', __('Kendi hesabınızı silemezsiniz.'));
        }

        if ($user->isAdmin() && $this->adminCount() <= 1) {
            return back()->with('error', __('Son yönetici silinemez.'));
        }

        AuditLogger::record('team.user_deleted', $user, $user->email);

        $user->delete();

        return back()->with('success', __('Kullanıcı silindi.'));
    }

    private function adminCount(): int
    {
        return User::query()->where('role', 'admin')->count();
    }
}
