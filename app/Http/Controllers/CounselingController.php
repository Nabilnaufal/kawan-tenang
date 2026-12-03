<?php

namespace App\Http\Controllers;

use App\Models\CounselingSession;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CounselingController extends Controller
{
    public function index(Request $request): View
    {
        $sessions = CounselingSession::query()
            ->where(fn ($query) => $query->where('user_id', $request->user()->id)->orWhere('counselor_id', $request->user()->id))
            ->with(['user', 'counselor'])
            ->withCount('messages')
            ->latest()
            ->get();

        $counselors = User::query()
            ->where('role', User::ROLE_KONSELOR)
            ->where('is_active', true)
            ->where('is_available', true)
            ->orderBy('name')
            ->get();

        return view('konseling.index', compact('sessions', 'counselors'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'counselor_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', User::ROLE_KONSELOR)
                    ->where('is_active', true)
                    ->where('is_available', true)),
            ],
            'topic' => ['required', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $session = $request->user()->counselingSessions()->create([
            ...$data,
            'status' => CounselingSession::STATUS_AKTIF,
        ]);

        return redirect()->route('konseling.show', $session)->with('status', 'Pengajuan sesi berhasil dikirim.');
    }

    public function show(Request $request, CounselingSession $session): View
    {
        $this->ensureParticipant($request, $session);
        $session->load(['user', 'counselor', 'messages.sender']);

        if ($session->messages->isNotEmpty()) {
            $session->messages()->whereNull('read_at')->where('sender_id', '!=', $request->user()->id)->update(['read_at' => now()]);
        }

        $role = $request->routeIs('konselor.*') ? 'konselor' : 'pengguna';
        $back = $role === 'konselor' ? route('konselor.sesi') : route('konseling.index');

        return view('konseling.show', compact('session', 'role', 'back'));
    }

    public function messages(Request $request, CounselingSession $session): JsonResponse
    {
        $this->ensureParticipant($request, $session);

        $session->messages()
            ->whereNull('read_at')
            ->where('sender_id', '!=', $request->user()->id)
            ->update(['read_at' => now()]);

        return $this->payload($request, $session);
    }

    public function message(Request $request, CounselingSession $session): RedirectResponse|JsonResponse
    {
        $this->ensureParticipant($request, $session);

        abort_if($session->isSelesai(), 422, 'Sesi ini sudah selesai.');

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $session->messages()->create(['sender_id' => $request->user()->id, 'body' => $data['body']]);

        return $request->wantsJson() ? $this->payload($request, $session) : back();
    }

    public function close(Request $request, CounselingSession $session): RedirectResponse
    {
        $this->ensureParticipant($request, $session);
        $session->update(['status' => CounselingSession::STATUS_SELESAI, 'closed_at' => now()]);

        return back()->with('status', 'Sesi konseling ditandai selesai.');
    }

    private function payload(Request $request, CounselingSession $session): JsonResponse
    {
        $session->load(['messages.sender']);

        $name = $request->user()->id === $session->counselor_id
            ? ($session->user?->anonymous_name ?? 'Anonim')
            : ($session->counselor?->name ?? 'Konselor');

        return response()->json([
            'html' => view('konseling._messages', compact('session', 'name'))->render(),
            'count' => $session->messages->count(),
        ]);
    }

    private function ensureParticipant(Request $request, CounselingSession $session): void
    {
        abort_unless($session->user_id === $request->user()->id || $session->counselor_id === $request->user()->id, 403);
    }
}
