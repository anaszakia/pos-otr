<?php

namespace App\Http\Controllers;

use App\Enums\JastipSessionStatus;
use App\Models\JastipSession;
use App\Models\SessionMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SessionMenuController extends Controller
{
    public function store(Request $request, JastipSession $jastipSession): RedirectResponse
    {
        if ($jastipSession->status === JastipSessionStatus::Closed) {
            return back()->withErrors(['session' => 'Tidak dapat menambahkan menu pada sesi yang sudah ditutup']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'price' => ['required', 'integer', 'min:0'],
            'is_stock_limited' => ['boolean'],
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'required_if:is_stock_limited,true'],
            'is_available' => ['boolean'],
        ]);

        $isStockLimited = (bool) ($validated['is_stock_limited'] ?? false);
        $publicDisk = config('filesystems.public_upload_disk', 'public');
        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('session-menus', $publicDisk)
            : null;

        $jastipSession->menus()->create([
            'name' => $validated['name'],
            'image_path' => $imagePath,
            'price' => $validated['price'],
            'is_stock_limited' => $isStockLimited,
            'stock_quantity' => $isStockLimited ? $validated['stock_quantity'] : null,
            'is_available' => (bool) ($validated['is_available'] ?? true),
        ]);

        return back()->with('success', 'Menu sesi berhasil ditambahkan');
    }

    public function update(Request $request, JastipSession $jastipSession, SessionMenu $sessionMenu): RedirectResponse
    {
        if ($jastipSession->status === JastipSessionStatus::Closed) {
            return back()->withErrors(['session' => 'Tidak dapat mengubah menu pada sesi yang sudah ditutup']);
        }

        abort_unless($sessionMenu->jastip_session_id === $jastipSession->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'price' => ['required', 'integer', 'min:0'],
            'is_stock_limited' => ['boolean'],
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'required_if:is_stock_limited,true'],
            'is_available' => ['boolean'],
        ]);

        $isStockLimited = (bool) ($validated['is_stock_limited'] ?? false);
        $imagePath = $sessionMenu->image_path;

        if ($request->hasFile('image')) {
            $publicDisk = config('filesystems.public_upload_disk', 'public');
            if ($imagePath) {
                Storage::disk($publicDisk)->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('session-menus', $publicDisk);
        }

        $sessionMenu->update([
            'name' => $validated['name'],
            'image_path' => $imagePath,
            'price' => $validated['price'],
            'is_stock_limited' => $isStockLimited,
            'stock_quantity' => $isStockLimited ? $validated['stock_quantity'] : null,
            'is_available' => (bool) ($validated['is_available'] ?? $sessionMenu->is_available),
        ]);

        return back()->with('success', 'Menu sesi berhasil diperbarui');
    }

    public function destroy(JastipSession $jastipSession, SessionMenu $sessionMenu): RedirectResponse
    {
        if ($jastipSession->status === JastipSessionStatus::Closed) {
            return back()->withErrors(['session' => 'Tidak dapat menghapus menu pada sesi yang sudah ditutup']);
        }

        abort_unless($sessionMenu->jastip_session_id === $jastipSession->id, 404);

        $sessionMenu->delete();

        return back()->with('success', 'Menu sesi berhasil dihapus');
    }
}
