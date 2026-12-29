<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelasController extends Controller
{
    public function index(Request $request): View
    {
        $tahunAjaranList = TahunAjaran::orderByDesc('is_active')->orderByDesc('nama_tahun')->get();
        $selectedTahunId = $request->query('tahun_ajaran_id');
        $search = trim((string) $request->query('q', ''));

        $kelas = Kelas::with('tahunAjaran')
            ->withCount('siswa')
            ->when($selectedTahunId, fn ($q) => $q->where('tahun_ajaran_id', $selectedTahunId))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('nama_kelas', 'like', "%{$search}%")
                    ->orWhere('jurusan', 'like', "%{$search}%");
            }))
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('nama_kelas')
            ->paginate(12)
            ->withQueryString();

        return view('master.kelas.index', compact('kelas', 'tahunAjaranList', 'selectedTahunId', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajaran,id'],
            'nama_kelas' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kelas', 'nama_kelas')->where(
                    fn ($q) => $q->where('tahun_ajaran_id', $request->input('tahun_ajaran_id'))
                ),
            ],
            'jurusan' => ['nullable', 'string', 'max:100'],
        ], [
            'tahun_ajaran_id.required' => 'Tahun ajaran wajib dipilih.',
            'nama_kelas.required' => 'Nama kelas wajib diisi.',
            'nama_kelas.unique' => 'Nama kelas sudah ada pada tahun ajaran yang dipilih.',
        ]);

        Kelas::create([
            'tahun_ajaran_id' => $validated['tahun_ajaran_id'],
            'nama_kelas' => trim($validated['nama_kelas']),
            'jurusan' => $validated['jurusan'] ? trim($validated['jurusan']) : null,
        ]);

        return redirect()
            ->route('kelas.index')
            ->with('success', "Kelas {$validated['nama_kelas']} berhasil ditambahkan.");
    }

    public function update(Request $request, Kelas $kela): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajaran,id'],
            'nama_kelas' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kelas', 'nama_kelas')
                    ->where(fn ($q) => $q->where('tahun_ajaran_id', $request->input('tahun_ajaran_id')))
                    ->ignore($kela->id),
            ],
            'jurusan' => ['nullable', 'string', 'max:100'],
        ], [
            'tahun_ajaran_id.required' => 'Tahun ajaran wajib dipilih.',
            'nama_kelas.required' => 'Nama kelas wajib diisi.',
            'nama_kelas.unique' => 'Nama kelas sudah ada pada tahun ajaran yang dipilih.',
        ]);

        $kela->update([
            'tahun_ajaran_id' => $validated['tahun_ajaran_id'],
            'nama_kelas' => trim($validated['nama_kelas']),
            'jurusan' => $validated['jurusan'] ? trim($validated['jurusan']) : null,
        ]);

        return redirect()
            ->route('kelas.index')
            ->with('success', "Kelas {$validated['nama_kelas']} berhasil diperbarui.");
    }

    public function destroy(Kelas $kela): RedirectResponse
    {
        if ($kela->siswa()->withTrashed()->exists()) {
            return redirect()
                ->route('kelas.index')
                ->with('error', "Kelas {$kela->nama_kelas} tidak dapat dihapus karena masih memiliki data siswa.");
        }

        $nama = $kela->nama_kelas;
        $kela->delete();

        return redirect()
            ->route('kelas.index')
            ->with('success', "Kelas {$nama} berhasil dihapus.");
    }
}
