<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\SiswaImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SiswaController extends Controller
{
    public function index(Request $request): View
    {
        $kelasList = Kelas::with('tahunAjaran')
            ->orderByDesc('tahun_ajaran_id')
            ->orderBy('nama_kelas')
            ->get();

        $search = trim((string) $request->query('q', ''));
        $kelasId = $request->query('kelas_id');
        $status = $request->query('status');

        $siswa = Siswa::with(['kelas.tahunAjaran'])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('nis', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nama_wali', 'like', "%{$search}%")
                    ->orWhere('no_hp_wali', 'like', "%{$search}%");
            }))
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when(in_array($status, ['aktif', 'pindah', 'lulus'], true), fn ($q) => $q->where('status', $status))
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        return view('master.siswa.index', compact('siswa', 'kelasList', 'search', 'kelasId', 'status'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
            'nis' => ['required', 'string', 'max:50', 'unique:siswa,nis'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nama_wali' => ['required', 'string', 'max:150'],
            'no_hp_wali' => ['required', 'string', 'max:30'],
            'status' => ['required', Rule::in(['aktif', 'pindah', 'lulus'])],
        ], [
            'kelas_id.required' => 'Kelas wajib dipilih.',
            'nis.required' => 'NIS wajib diisi.',
            'nis.unique' => 'NIS sudah terdaftar.',
            'nama_lengkap.required' => 'Nama lengkap siswa wajib diisi.',
            'nama_wali.required' => 'Nama wali wajib diisi.',
            'no_hp_wali.required' => 'Nomor HP wali wajib diisi.',
        ]);

        Siswa::create([
            'kelas_id' => $validated['kelas_id'],
            'nis' => trim($validated['nis']),
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'nama_wali' => trim($validated['nama_wali']),
            'no_hp_wali' => preg_replace('/[^0-9+]/', '', trim($validated['no_hp_wali'])),
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('siswa.index')
            ->with('success', "Data siswa {$validated['nama_lengkap']} berhasil ditambahkan.");
    }

    public function update(Request $request, Siswa $siswa): RedirectResponse
    {
        $validated = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
            'nis' => ['required', 'string', 'max:50', Rule::unique('siswa', 'nis')->ignore($siswa->id)],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nama_wali' => ['required', 'string', 'max:150'],
            'no_hp_wali' => ['required', 'string', 'max:30'],
            'status' => ['required', Rule::in(['aktif', 'pindah', 'lulus'])],
        ], [
            'kelas_id.required' => 'Kelas wajib dipilih.',
            'nis.required' => 'NIS wajib diisi.',
            'nis.unique' => 'NIS sudah terdaftar oleh siswa lain.',
            'nama_lengkap.required' => 'Nama lengkap siswa wajib diisi.',
            'nama_wali.required' => 'Nama wali wajib diisi.',
            'no_hp_wali.required' => 'Nomor HP wali wajib diisi.',
        ]);

        $siswa->update([
            'kelas_id' => $validated['kelas_id'],
            'nis' => trim($validated['nis']),
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'nama_wali' => trim($validated['nama_wali']),
            'no_hp_wali' => preg_replace('/[^0-9+]/', '', trim($validated['no_hp_wali'])),
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('siswa.index')
            ->with('success', "Data siswa {$validated['nama_lengkap']} berhasil diperbarui.");
    }

    public function destroy(Siswa $siswa): RedirectResponse
    {
        $nama = $siswa->nama_lengkap;
        $siswa->delete();

        return redirect()
            ->route('siswa.index')
            ->with('success', "Data siswa {$nama} berhasil dihapus (soft delete).");
    }

    public function import(Request $request, SiswaImportService $importer): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'],
            'default_kelas_id' => ['nullable', 'exists:kelas,id'],
        ], [
            'file.required' => 'Pilih file CSV atau Excel (.xlsx) terlebih dahulu.',
            'file.mimes' => 'Format file harus .csv atau .xlsx.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $result = $importer->import(
                $request->file('file'),
                $request->filled('default_kelas_id') ? (int) $request->input('default_kelas_id') : null,
            );
        } catch (\Throwable $e) {
            return redirect()
                ->route('siswa.index')
                ->with('error', 'Impor gagal: ' . $e->getMessage());
        }

        $summary = "Impor selesai: {$result['inserted']} ditambahkan, {$result['updated']} diperbarui, {$result['skipped']} dilewati.";

        if ($result['skipped'] > 0) {
            return redirect()
                ->route('siswa.index')
                ->with('warning', $summary)
                ->with('import_errors', array_slice($result['errors'], 0, 10));
        }

        return redirect()
            ->route('siswa.index')
            ->with('success', $summary);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template_impor_siswa.csv"',
        ];

        $sampleKelas = Kelas::orderBy('nama_kelas')->value('nama_kelas') ?? 'X RPL 1';

        return response()->stream(function () use ($sampleKelas) {
            $output = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel langsung membaca karakter & kolom dengan rapi
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['nis', 'nama_lengkap', 'nama_kelas', 'nama_wali', 'no_hp_wali', 'status'], ';');
            fputcsv($output, ['2026001', 'Ahmad Fauzi', $sampleKelas, 'Bapak Fauzi', '081234567890', 'aktif'], ';');
            fputcsv($output, ['2026002', 'Siti Rahmawati', $sampleKelas, 'Ibu Rahma', '081298765432', 'aktif'], ';');
            fclose($output);
        }, 200, $headers);
    }
}
