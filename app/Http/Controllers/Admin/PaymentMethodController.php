<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    // Tampilkan daftar metode pembayaran toko
    public function indeks(): View
    {
        $daftarMetode = PaymentMethod::orderBy('id')->get();

        return view('admin.metode-pembayaran.index', compact('daftarMetode'));
    }

    // Simpan metode pembayaran baru
    public function simpan(Request $request): RedirectResponse
    {
        $dataValid = $this->validasiMetode($request);
        $payload = $this->siapkanPayload($request, $dataValid);

        PaymentMethod::create($payload);

        return redirect()->route('admin.metode-pembayaran.index')
            ->with('sukses', 'Metode pembayaran baru berhasil ditambahkan.');
    }

    // Perbarui metode pembayaran yang sudah ada
    public function perbarui(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $dataValid = $this->validasiMetode($request);
        $payload = $this->siapkanPayload($request, $dataValid, $paymentMethod);

        $paymentMethod->update($payload);

        return redirect()->route('admin.metode-pembayaran.index')
            ->with('sukses', 'Metode pembayaran berhasil diperbarui.');
    }

    // Alihkan status aktif / nonaktif metode pembayaran
    public function toggleStatus(PaymentMethod $paymentMethod): RedirectResponse
    {
        $paymentMethod->update(['is_active' => ! $paymentMethod->is_active]);

        $statusTeks = $paymentMethod->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.metode-pembayaran.index')
            ->with('sukses', "Metode pembayaran {$paymentMethod->name} berhasil {$statusTeks}.");
    }

    // Hapus metode pembayaran beserta file gambar QRIS bila ada
    public function hapus(PaymentMethod $paymentMethod): RedirectResponse
    {
        if ($paymentMethod->qris_image) {
            Storage::disk('public')->delete($paymentMethod->qris_image);
        }

        $paymentMethod->delete();

        return redirect()->route('admin.metode-pembayaran.index')
            ->with('sukses', 'Metode pembayaran berhasil dihapus.');
    }

    private function validasiMetode(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['qris', 'ewallet', 'bank_transfer', 'cash'])],
            'account_number' => ['nullable', 'required_if:type,bank_transfer,ewallet', 'string', 'max:100'],
            'account_name' => ['nullable', 'string', 'max:150'],
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama metode pembayaran wajib diisi.',
            'type.required' => 'Tipe metode pembayaran wajib dipilih.',
            'account_number.required_if' => 'Nomor rekening atau nomor e-wallet wajib diisi untuk tipe transfer atau e-wallet.',
            'qris_image.image' => 'File QRIS harus berupa gambar (JPG, PNG, atau WEBP).',
            'qris_image.max' => 'Ukuran gambar QRIS maksimal 2 MB.',
        ]);
    }

    private function siapkanPayload(Request $request, array $dataValid, ?PaymentMethod $existing = null): array
    {
        $tipe = $dataValid['type'];
        $pathQris = $existing?->qris_image;

        if ($tipe === 'qris') {
            if ($request->hasFile('qris_image')) {
                if ($pathQris) {
                    Storage::disk('public')->delete($pathQris);
                }
                $pathQris = $request->file('qris_image')->store('qris', 'public');
            }
        } elseif ($pathQris) {
            Storage::disk('public')->delete($pathQris);
            $pathQris = null;
        }

        return [
            'name' => $dataValid['name'],
            'type' => $tipe,
            'account_number' => in_array($tipe, ['bank_transfer', 'ewallet'], true) ? ($dataValid['account_number'] ?? null) : null,
            'account_name' => $tipe === 'cash' ? ($dataValid['account_name'] ?? 'Kasir RimbaCamp') : ($dataValid['account_name'] ?? null),
            'qris_image' => $pathQris,
            'instructions' => $dataValid['instructions'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
