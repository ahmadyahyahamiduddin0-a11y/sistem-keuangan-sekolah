<?php

namespace App\Http\Controllers;

use App\Models\PosPembayaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PosPembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $tipe = $request->query('tipe');
        $search = trim((string) $request->query('q', ''));

        $posPembayaran = PosPembayaran::withCount('tagihanSiswa')
            ->when(in_array($tipe, ['bulanan', 'bebas'], true), fn ($q) => $q->where('tipe', $tipe))
            ->when($search !== '', fn ($q) => $q->where('nama_pos', 'like', "%{$search}%"))
            ->orderBy('tipe')
            ->orderBy('nama_pos')
            ->paginate(12)
            ->withQueryString();

        return view('master.pos-pembayaran.index', compact('posPembayaran', 'tipe', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_pos' => ['required', 'string', 'max:150'],
            'tipe' => ['required', Rule::in(['bulanan', 'bebas'])],
            'nominal_default' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ], [
            'nama_pos.required' => 'Nama pos pembayaran wajib diisi.',
            'tipe.required' => 'Tipe pembayaran wajib dipilih.',
            'nominal_default.required' => 'Nominal default wajib diisi.',
            'nominal_default.numeric' => 'Nominal default harus berupa angka.',
            'nominal_default.min' => 'Nominal default tidak boleh negatif.',
        ]);

        PosPembayaran::create([
            'nama_pos' => trim($validated['nama_pos']),
            'tipe' => $validated['tipe'],
            'nominal_default' => $validated['nominal_default'],
        ]);

        return redirect()
            ->route('pos-pembayaran.index')
            ->with('success', "Pos pembayaran {$validated['nama_pos']} berhasil ditambahkan.");
    }

    public function update(Request $request, PosPembayaran $posPembayaran): RedirectResponse
    {
        $validated = $request->validate([
            'nama_pos' => ['required', 'string', 'max:150'],
            'tipe' => ['required', Rule::in(['bulanan', 'bebas'])],
            'nominal_default' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ], [
            'nama_pos.required' => 'Nama pos pembayaran wajib diisi.',
            'tipe.required' => 'Tipe pembayaran wajib dipilih.',
            'nominal_default.required' => 'Nominal default wajib diisi.',
            'nominal_default.numeric' => 'Nominal default harus berupa angka.',
        ]);

        $posPembayaran->update([
            'nama_pos' => trim($validated['nama_pos']),
            'tipe' => $validated['tipe'],
            'nominal_default' => $validated['nominal_default'],
        ]);

        return redirect()
            ->route('pos-pembayaran.index')
            ->with('success', "Pos pembayaran {$validated['nama_pos']} berhasil diperbarui.");
    }

    public function destroy(PosPembayaran $posPembayaran): RedirectResponse
    {
        if ($posPembayaran->tagihanSiswa()->exists()) {
            return redirect()
                ->route('pos-pembayaran.index')
                ->with('error', "Pos pembayaran {$posPembayaran->nama_pos} tidak dapat dihapus karena sudah digunakan pada tagihan siswa.");
        }

        $nama = $posPembayaran->nama_pos;
        $posPembayaran->delete();

        return redirect()
            ->route('pos-pembayaran.index')
            ->with('success', "Pos pembayaran {$nama} berhasil dihapus.");
    }
}
