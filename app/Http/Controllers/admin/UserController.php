<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $role = $request->query('role', 'semua');
        $search = trim((string) $request->query('q'));

        $users = $this->filtered($request)
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.pengguna', compact('users', 'role', 'search'));
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filtered($request)
            ->orderBy('id')
            ->cursor()
            ->map(fn (User $user) => [
                $user->name,
                $user->email,
                $user->nim,
                $user->prodi,
                $user->role,
                $user->anonymous_name,
                $user->is_active ? 'Aktif' : 'Nonaktif',
                $user->email_verified_at ? 'Ya' : 'Belum',
                $user->face_registered_at ? 'Ya' : 'Belum',
                $user->created_at?->format('Y-m-d H:i'),
            ]);

        return Csv::download(
            'pengguna-kawan-tenang-'.now()->format('Y-m-d').'.csv',
            ['Nama', 'Email', 'NIM', 'Prodi', 'Peran', 'Alias Anonim', 'Status Akun', 'Email Terverifikasi', 'Wajah Terdaftar', 'Dibuat'],
            $rows,
        );
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403, 'Tidak bisa menonaktifkan akun sendiri.');

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('status', $user->is_active ? 'Akun pengguna diaktifkan.' : 'Akun pengguna dinonaktifkan.');
    }

    private function filtered(Request $request): Builder
    {
        $role = $request->query('role', 'semua');
        $search = trim((string) $request->query('q'));

        return User::query()
            ->when(in_array($role, User::ROLES, true), fn ($query) => $query->where('role', $role))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')
                ->orWhere('nim', 'like', '%'.$search.'%')));
    }
}
