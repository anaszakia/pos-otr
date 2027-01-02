<?php

namespace App\Http\Controllers;

use App\Enums\JastipSessionStatus;
use App\Models\JastipSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JastipSessionController extends Controller
{
    public function index(): Response
    {
        JastipSession::syncExpiredStatuses();

        return Inertia::render('jastip-sessions/Index', [
            'sessions' => JastipSession::paginateForManagement(),
        ]);
    }

    public function show(JastipSession $jastipSession): Response
    {
        JastipSession::syncExpiredStatuses();
        $jastipSession->refresh();
        $jastipSession->load(['menus' => fn ($query) => $query->orderBy('name')]);

        return Inertia::render('jastip-sessions/Show', [
            'session' => $jastipSession,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'scheduled_at' => ['required', 'date'],
            'order_start_at' => ['nullable', 'date', 'before_or_equal:order_deadline_at'],
            'order_deadline_at' => ['required', 'date', 'before_or_equal:scheduled_at'],
            'description' => ['nullable', 'string'],
            'pickup_location' => ['nullable', 'string', 'max:255'],
        ]);

        $session = JastipSession::create([
            ...$validated,
            'status' => JastipSessionStatus::Draft,
        ]);

        JastipSession::syncExpiredStatuses();
        $session->refresh();

        return redirect()
            ->route('jastip-sessions.show', $session)
            ->with('success', 'Sesi jastip berhasil dibuat');
    }

    public function update(Request $request, JastipSession $jastipSession): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'scheduled_at' => ['required', 'date'],
            'order_start_at' => ['nullable', 'date', 'before_or_equal:order_deadline_at'],
            'order_deadline_at' => ['required', 'date', 'before_or_equal:scheduled_at'],
            'description' => ['nullable', 'string'],
            'pickup_location' => ['nullable', 'string', 'max:255'],
        ]);

        $jastipSession->update($validated);
        JastipSession::syncExpiredStatuses();

        return back()->with('success', 'Sesi jastip berhasil diperbarui');
    }

    public function open(JastipSession $jastipSession): RedirectResponse
    {
        if ($jastipSession->menus()->count() === 0) {
            return back()->withErrors(['status' => 'Tambahkan minimal satu menu sebelum membuka sesi']);
        }

        $jastipSession->update(['status' => JastipSessionStatus::Open]);

        return back()->with('success', 'Sesi jastip berhasil dibuka');
    }

    public function close(JastipSession $jastipSession): RedirectResponse
    {
        $jastipSession->update(['status' => JastipSessionStatus::Closed]);

        return back()->with('success', 'Sesi jastip berhasil ditutup');
    }

    public function destroy(JastipSession $jastipSession): RedirectResponse
    {
        if ($jastipSession->orders()->exists()) {
            return back()->withErrors(['session' => 'Sesi yang sudah memiliki pesanan tidak dapat dihapus']);
        }

        $jastipSession->delete();

        return redirect()
            ->route('jastip-sessions.index')
            ->with('success', 'Sesi jastip berhasil dihapus');
    }
}
