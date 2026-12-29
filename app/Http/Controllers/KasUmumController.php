<?php

namespace App\Http\Controllers;

use App\Models\KasUmum;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KasUmumController extends Controller
{
    public const KATEGORI_MASUK = [
        'Dana BOS',
        'Dana BOP',
        'Bantuan Pemerintah',
        'Sumbangan / Komite',
        'Usaha Sekolah',
        'Lainnya',
    ];

    public const KATEGORI_KELUAR = [
        'Gaji & Honor',
        'Operasional Sekolah',
        'Listrik, Air & Internet',
        'ATK & Fotokopi',
        'Pemeliharaan & Sarpras',
        'Kegiatan Siswa',
        'Lainnya',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $tipe = $request->query('tipe');
        $kategori = trim((string) $request->query('kategori', ''));
        $tanggalDari = $request->query('tanggal_dari');
        $tanggalSampai = $request->query('tanggal_sampai');

        $baseQuery = KasUmum::with('user')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode_transaksi', 'like', "%{$search}%")
                        ->orWhere('kategori', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%");
                });
            })
            ->when(in_array($tipe, ['masuk', 'keluar'], true), fn ($q) => $q->where('tipe', $tipe))
            ->when($kategori !== '', fn ($q) => $q->where('kategori', $kategori))
            ->when($tanggalDari, fn ($q) => $q->whereDate('tanggal', '>=', $tanggalDari))
            ->when($tanggalSampai, fn ($q) => $q->whereDate('tanggal', '<=', $tanggalSampai));

        $totalMasuk = (float) (clone $baseQuery)->where('tipe', 'masuk')->sum('nominal');
        $totalKeluar = (float) (clone $baseQuery)->where('tipe', 'keluar')->sum('nominal');

        $summary = [
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'selisih' => $totalMasuk - $totalKeluar,
            'jumlah_transaksi' => (clone $baseQuery)->count(),
        ];

        $transaksi = (clone $baseQuery)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $kategoriList = KasUmum::query()
            ->select('kategori')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori')
            ->merge(self::KATEGORI_MASUK)
            ->merge(self::KATEGORI_KELUAR)
            ->unique()
            ->sort()
            ->values();

        $kategoriMasukOptions = self::KATEGORI_MASUK;
        $kategoriKeluarOptions = self::KATEGORI_KELUAR;

        return view('keuangan.kas-umum.index', compact(
            'transaksi',
            'summary',
            'search',
            'tipe',
            'kategori',
            'tanggalDari',
            'tanggalSampai',
            'kategoriList',
            'kategoriMasukOptions',
            'kategoriKeluarOptions',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tipe' => ['required', Rule::in(['masuk', 'keluar'])],
            'kategori' => ['required', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'bukti_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'tipe.required' => 'Jenis transaksi wajib dipilih.',
            'kategori.required' => 'Kategori transaksi wajib diisi.',
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.gt' => 'Nominal harus lebih dari Rp 0.',
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'bukti_file.mimes' => 'File bukti harus berupa gambar (JPG, PNG, WEBP) atau PDF.',
            'bukti_file.max' => 'Ukuran file bukti maksimal 5 MB.',
        ]);

        $tanggal = Carbon::parse($validated['tanggal']);
        $buktiPath = null;

        if ($request->hasFile('bukti_file')) {
            $buktiPath = $request->file('bukti_file')->store(
                'kas-umum/' . $tanggal->format('Y/m'),
                'local',
            );
        }

        try {
            $kas = DB::transaction(function () use ($validated, $tanggal, $buktiPath, $request) {
                $kode = $this->generateKode($validated['tipe'], $tanggal);

                return KasUmum::create([
                    'kode_transaksi' => $kode,
                    'user_id' => $request->user()->id,
                    'tipe' => $validated['tipe'],
                    'kategori' => trim($validated['kategori']),
                    'nominal' => round((float) $validated['nominal'], 2),
                    'tanggal' => $tanggal->toDateString(),
                    'bukti_file' => $buktiPath,
                    'keterangan' => filled($validated['keterangan'] ?? null) ? trim($validated['keterangan']) : null,
                ]);
            });
        } catch (\Throwable $e) {
            if ($buktiPath && Storage::disk('local')->exists($buktiPath)) {
                Storage::disk('local')->delete($buktiPath);
            }
            throw $e;
        }

        $labelTipe = $kas->tipe === 'masuk' ? 'Kas Masuk' : 'Kas Keluar';

        activity('kas_umum')
            ->causedBy($request->user())
            ->performedOn($kas)
            ->event('created')
            ->withProperties([
                'kode_transaksi' => $kas->kode_transaksi,
                'tipe' => $kas->tipe,
                'kategori' => $kas->kategori,
                'nominal' => (float) $kas->nominal,
                'tanggal' => $kas->tanggal->toDateString(),
                'ada_bukti' => (bool) $kas->bukti_file,
            ])
            ->log("Menambahkan {$labelTipe} ({$kas->kode_transaksi}) kategori {$kas->kategori} sebesar Rp " . number_format((float) $kas->nominal, 0, ',', '.') . '.');

        return redirect()
            ->route('kas-umum.index')
            ->with('success', "{$labelTipe} ({$kas->kode_transaksi}) berhasil dicatat.");
    }

    public function update(Request $request, KasUmum $kasUmum): RedirectResponse
    {
        $validated = $request->validate([
            'kategori' => ['required', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'bukti_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'hapus_bukti' => ['nullable', 'boolean'],
        ], [
            'kategori.required' => 'Kategori transaksi wajib diisi.',
            'nominal.required' => 'Nominal wajib diisi.',
            'nominal.gt' => 'Nominal harus lebih dari Rp 0.',
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'bukti_file.mimes' => 'File bukti harus berupa gambar (JPG, PNG, WEBP) atau PDF.',
            'bukti_file.max' => 'Ukuran file bukti maksimal 5 MB.',
        ]);

        $tanggal = Carbon::parse($validated['tanggal']);
        $buktiPath = $kasUmum->bukti_file;
        $oldFileToDelete = null;

        if ($request->hasFile('bukti_file')) {
            $oldFileToDelete = $buktiPath;
            $buktiPath = $request->file('bukti_file')->store(
                'kas-umum/' . $tanggal->format('Y/m'),
                'local',
            );
        } elseif ($request->boolean('hapus_bukti') && $buktiPath) {
            $oldFileToDelete = $buktiPath;
            $buktiPath = null;
        }

        $oldData = [
            'kategori' => $kasUmum->kategori,
            'nominal' => (float) $kasUmum->nominal,
            'tanggal' => $kasUmum->tanggal->toDateString(),
            'keterangan' => $kasUmum->keterangan,
            'ada_bukti' => (bool) $kasUmum->bukti_file,
        ];

        $kasUmum->update([
            'kategori' => trim($validated['kategori']),
            'nominal' => round((float) $validated['nominal'], 2),
            'tanggal' => $tanggal->toDateString(),
            'bukti_file' => $buktiPath,
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim($validated['keterangan']) : null,
        ]);

        if ($oldFileToDelete && Storage::disk('local')->exists($oldFileToDelete)) {
            Storage::disk('local')->delete($oldFileToDelete);
        }

        activity('kas_umum')
            ->causedBy($request->user())
            ->performedOn($kasUmum)
            ->event('updated')
            ->withProperties([
                'kode_transaksi' => $kasUmum->kode_transaksi,
                'old' => $oldData,
                'new' => [
                    'kategori' => $kasUmum->kategori,
                    'nominal' => (float) $kasUmum->nominal,
                    'tanggal' => $kasUmum->tanggal->toDateString(),
                    'keterangan' => $kasUmum->keterangan,
                    'ada_bukti' => (bool) $kasUmum->bukti_file,
                ],
            ])
            ->log("Memperbarui transaksi Kas Umum {$kasUmum->kode_transaksi}.");

        return redirect()
            ->back()
            ->with('success', "Transaksi {$kasUmum->kode_transaksi} berhasil diperbarui.");
    }

    public function destroy(Request $request, KasUmum $kasUmum): RedirectResponse
    {
        $kode = $kasUmum->kode_transaksi;
        $snapshot = [
            'kode_transaksi' => $kode,
            'tipe' => $kasUmum->tipe,
            'kategori' => $kasUmum->kategori,
            'nominal' => (float) $kasUmum->nominal,
            'tanggal' => $kasUmum->tanggal->toDateString(),
        ];
        $kasUmum->delete();

        activity('kas_umum')
            ->causedBy($request->user())
            ->performedOn($kasUmum)
            ->event('deleted')
            ->withProperties($snapshot)
            ->log("Menghapus transaksi Kas Umum {$kode} (soft delete).");

        return redirect()
            ->back()
            ->with('success', "Transaksi {$kode} berhasil dihapus (soft delete untuk jejak audit).");
    }

    /**
     * Tampilkan atau unduh file bukti nota/transfer dengan proteksi login & RBAC.
     */
    public function bukti(Request $request, KasUmum $kasUmum): StreamedResponse
    {
        abort_if(! $kasUmum->bukti_file, 404, 'Transaksi ini tidak memiliki file bukti.');

        $disk = Storage::disk('local')->exists($kasUmum->bukti_file)
            ? 'local'
            : (Storage::disk('public')->exists($kasUmum->bukti_file) ? 'public' : null);

        abort_if($disk === null, 404, 'File bukti tidak ditemukan di penyimpanan server.');

        $ext = pathinfo($kasUmum->bukti_file, PATHINFO_EXTENSION);
        $downloadName = str_replace('/', '-', $kasUmum->kode_transaksi) . ($ext ? ".{$ext}" : '');

        $headers = ['X-Content-Type-Options' => 'nosniff'];

        if ($request->boolean('download')) {
            return Storage::disk($disk)->download($kasUmum->bukti_file, $downloadName, $headers);
        }

        return Storage::disk($disk)->response($kasUmum->bukti_file, $downloadName, $headers);
    }

    private function generateKode(string $tipe, Carbon $tanggal): string
    {
        $settingKey = $tipe === 'masuk' ? 'prefix_kas_masuk' : 'prefix_kas_keluar';
        $defaultPrefix = $tipe === 'masuk' ? 'KM' : 'KK';
        $rawPrefix = (string) Setting::getValue($settingKey, $defaultPrefix);
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rawPrefix) ?: $defaultPrefix);

        $base = "{$prefix}/{$tanggal->format('Y')}/{$tanggal->format('m')}/";

        $existing = KasUmum::withTrashed()
            ->where('kode_transaksi', 'like', $base . '%')
            ->lockForUpdate()
            ->pluck('kode_transaksi');

        $maxSeq = 0;
        foreach ($existing as $code) {
            if (str_starts_with($code, $base)) {
                $suffix = substr($code, strlen($base));
                if (ctype_digit($suffix)) {
                    $maxSeq = max($maxSeq, (int) $suffix);
                }
            }
        }

        return $base . str_pad((string) ($maxSeq + 1), 4, '0', STR_PAD_LEFT);
    }
}
