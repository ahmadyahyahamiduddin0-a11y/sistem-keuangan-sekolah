<?php

namespace App\Http\Controllers;

use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TahunAjaranController extends Controller
{
    public function index(): View
    {
        $tahunAjaran = TahunAjaran::withCount('kelas')
            ->orderByDesc('is_active')
            ->orderByDesc('nama_tahun')
            ->paginate(10);

        return view('master.tahun-ajaran.index', compact('tahunAjaran'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_tahun' => ['required', 'string', 'max:20', 'unique:tahun_ajaran,nama_tahun'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama_tahun.required' => 'Nama tahun ajaran wajib diisi.',
            'nama_tahun.unique' => 'Tahun ajaran tersebut sudah terdaftar.',
            'nama_tahun.max' => 'Nama tahun ajaran maksimal 20 karakter.',
        ]);

        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($validated, $isActive) {
            if ($isActive) {
                TahunAjaran::query()->update(['is_active' => false]);
            }

            TahunAjaran::create([
                'nama_tahun' => trim($validated['nama_tahun']),
                'is_active' => $isActive,
            ]);
        });

        return redirect()
            ->route('tahun-ajaran.index')
            ->with('success', "Tahun ajaran {$validated['nama_tahun']} berhasil ditambahkan.");
    }

    public function update(Request $request, TahunAjaran $tahunAjaran): RedirectResponse
    {
        $validated = $request->validate([
            'nama_tahun' => [
                'required',
                'string',
                'max:20',
                Rule::unique('tahun_ajaran', 'nama_tahun')->ignore($tahunAjaran->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama_tahun.required' => 'Nama tahun ajaran wajib diisi.',
            'nama_tahun.unique' => 'Tahun ajaran tersebut sudah terdaftar.',
        ]);

        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($tahunAjaran, $validated, $isActive) {
            if ($isActive) {
                TahunAjaran::where('id', '!=', $tahunAjaran->id)->update(['is_active' => false]);
            }

            $tahunAjaran->update([
                'nama_tahun' => trim($validated['nama_tahun']),
                'is_active' => $isActive || $tahunAjaran->is_active && ! $request->has('is_active'),
            ]);
        });

        return redirect()
            ->route('tahun-ajaran.index')
            ->with('success', "Tahun ajaran {$validated['nama_tahun']} berhasil diperbarui.");
    }

    public function activate(TahunAjaran $tahunAjaran): RedirectResponse
    {
        DB::transaction(function () use ($tahunAjaran) {
            TahunAjaran::query()->update(['is_active' => false]);
            $tahunAjaran->update(['is_active' => true]);
        });

        return redirect()
            ->route('tahun-ajaran.index')
            ->with('success', "Tahun ajaran {$tahunAjaran->nama_tahun} sekarang aktif.");
    }

    public function destroy(TahunAjaran $tahunAjaran): RedirectResponse
    {
        if ($tahunAjaran->is_active) {
            return redirect()
                ->route('tahun-ajaran.index')
                ->with('error', 'Tahun ajaran yang sedang aktif tidak dapat dihapus. Aktifkan tahun ajaran lain terlebih dahulu.');
        }

        if ($tahunAjaran->kelas()->exists()) {
            return redirect()
                ->route('tahun-ajaran.index')
                ->with('error', "Tahun ajaran {$tahunAjaran->nama_tahun} tidak dapat dihapus karena masih memiliki data kelas.");
        }

        $nama = $tahunAjaran->nama_tahun;
        $tahunAjaran->delete();

        return redirect()
            ->route('tahun-ajaran.index')
            ->with('success', "Tahun ajaran {$nama} berhasil dihapus.");
    }
}
