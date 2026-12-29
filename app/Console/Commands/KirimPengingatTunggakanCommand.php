<?php

namespace App\Console\Commands;

use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Services\WhatsappService;
use App\Support\FormatHelper;
use Illuminate\Console\Command;

class KirimPengingatTunggakanCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'wa:pengingat-tunggakan
        {--bulan= : Filter tunggakan bulan tertentu (1-12)}
        {--tahun= : Filter tunggakan tahun tertentu}
        {--delay=10 : Jeda pengiriman antar pesan dalam detik (default 10 detik)}
        {--dry-run : Simulasi tanpa memasukkan job ke queue}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengirim pengingat tunggakan SPP bulanan melalui antrean WhatsApp dengan jeda 10 detik per pesan.';

    public function handle(WhatsappService $whatsappService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $delayStep = max(0, (int) $this->option('delay'));
        $bulanFilter = $this->option('bulan') !== null && $this->option('bulan') !== ''
            ? (int) $this->option('bulan')
            : null;
        $tahunFilter = $this->option('tahun') !== null && $this->option('tahun') !== ''
            ? (int) $this->option('tahun')
            : null;

        if ($bulanFilter !== null && ($bulanFilter < 1 || $bulanFilter > 12)) {
            $this->error('Parameter --bulan harus bernilai antara 1 sampai 12.');

            return self::FAILURE;
        }

        if (! $dryRun) {
            if (! $whatsappService->isEnabled()) {
                $this->warn('WhatsApp Gateway sedang nonaktif (OFF). Aktifkan terlebih dahulu di menu Pengaturan WA Gateway.');

                return self::SUCCESS;
            }

            if (! $whatsappService->isNotifPengingatEnabled()) {
                $this->warn('Notifikasi pengingat tunggakan sedang dinonaktifkan (OFF) di pengaturan.');

                return self::SUCCESS;
            }
        }

        $tagihanQuery = TagihanSiswa::with(['siswa.kelas', 'posPembayaran'])
            ->whereIn('status', ['belum', 'cicil'])
            ->where(function ($q) {
                $q->whereNotNull('bulan')
                    ->orWhereHas('posPembayaran', fn ($pos) => $pos->where('tipe', 'bulanan'));
            })
            ->whereHas('siswa', function ($q) {
                $q->where('status', 'aktif')
                    ->whereNotNull('no_hp_wali')
                    ->where('no_hp_wali', '!=', '');
            })
            ->when($bulanFilter !== null, fn ($q) => $q->where('bulan', $bulanFilter))
            ->when($tahunFilter !== null, fn ($q) => $q->where('tahun', $tahunFilter))
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->get();

        if ($tagihanQuery->isEmpty()) {
            $this->info('Tidak ditemukan tagihan SPP bulanan yang menunggak untuk siswa aktif dengan nomor WA wali.');

            return self::SUCCESS;
        }

        $groupedBySiswa = $tagihanQuery->groupBy('siswa_id');
        $dispatchedCount = 0;

        foreach ($groupedBySiswa as $items) {
            /** @var Siswa|null $siswa */
            $siswa = $items->first()?->siswa;
            if (! $siswa) {
                continue;
            }

            $noTujuan = $whatsappService->normalizePhone($siswa->no_hp_wali);
            if ($noTujuan === '' || strlen($noTujuan) < 9) {
                $this->line("Lewati {$siswa->nama_lengkap} (nomor HP wali tidak valid: {$siswa->no_hp_wali})");
                continue;
            }

            $delaySeconds = $dispatchedCount * $delayStep;
            $message = $whatsappService->buildPengingatMessage($siswa, $items);

            if ($dryRun) {
                $totalSisa = FormatHelper::rupiah($items->sum(fn (TagihanSiswa $t) => $t->sisa_tagihan));
                $this->line("[DRY-RUN] +{$delaySeconds}s -> {$siswa->nama_lengkap} ({$noTujuan}) | {$items->count()} bulan | {$totalSisa}");
            } else {
                $whatsappService->queueNotification(
                    siswaId: $siswa->id,
                    noTujuan: $noTujuan,
                    jenisPesan: 'pengingat',
                    isiPesan: $message,
                    dikirimOleh: null,
                    delaySeconds: $delaySeconds,
                );
            }

            $dispatchedCount++;
        }

        if ($dryRun) {
            $this->info("Simulasi selesai: {$dispatchedCount} pesan pengingat akan dijadwalkan dengan jeda {$delayStep} detik per pesan.");
        } else {
            $this->info("Berhasil memasukkan {$dispatchedCount} pesan pengingat tunggakan SPP ke antrean (jeda {$delayStep} detik per pesan).");
        }

        return self::SUCCESS;
    }
}
