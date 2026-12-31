<?php

namespace App\Http\Controllers;

use App\Models\PaymentSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PaymentSettingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('payment-settings/Index', [
            'paymentSettings' => PaymentSetting::allOrdered(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['bank', 'qris'])],
            'account_number' => ['nullable', 'string', 'max:100', 'required_if:type,bank'],
            'account_holder' => ['nullable', 'string', 'max:255', 'required_if:type,bank'],
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'required_if:type,qris'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $publicDisk = config('filesystems.public_upload_disk', 'public');
        $qrisPath = $request->hasFile('qris_image')
            ? $request->file('qris_image')->store('qris', $publicDisk)
            : null;

        PaymentSetting::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'account_number' => $validated['type'] === 'bank' ? $validated['account_number'] : null,
            'account_holder' => $validated['type'] === 'bank' ? $validated['account_holder'] : null,
            'qris_image_path' => $qrisPath,
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return back()->with('success', 'Opsi pembayaran berhasil ditambahkan.');
    }

    public function update(Request $request, PaymentSetting $paymentSetting): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['bank', 'qris'])],
            'account_number' => ['nullable', 'string', 'max:100', 'required_if:type,bank'],
            'account_holder' => ['nullable', 'string', 'max:255', 'required_if:type,bank'],
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $qrisPath = $paymentSetting->qris_image_path;

        if ($request->hasFile('qris_image')) {
            $publicDisk = config('filesystems.public_upload_disk', 'public');
            if ($qrisPath) {
                Storage::disk($publicDisk)->delete($qrisPath);
            }
            $qrisPath = $request->file('qris_image')->store('qris', $publicDisk);
        }

        $paymentSetting->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'account_number' => $validated['type'] === 'bank' ? $validated['account_number'] : null,
            'account_holder' => $validated['type'] === 'bank' ? $validated['account_holder'] : null,
            'qris_image_path' => $validated['type'] === 'qris' ? $qrisPath : null,
            'is_active' => (bool) ($validated['is_active'] ?? $paymentSetting->is_active),
            'sort_order' => (int) ($validated['sort_order'] ?? $paymentSetting->sort_order),
        ]);

        return back()->with('success', 'Opsi pembayaran berhasil diperbarui.');
    }

    public function destroy(PaymentSetting $paymentSetting): RedirectResponse
    {
        if ($paymentSetting->qris_image_path) {
            Storage::disk(config('filesystems.public_upload_disk', 'public'))->delete($paymentSetting->qris_image_path);
        }

        $paymentSetting->delete();

        return back()->with('success', 'Opsi pembayaran berhasil dihapus.');
    }
}
