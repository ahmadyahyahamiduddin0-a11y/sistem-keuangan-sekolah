<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class SiswaImportService
{
    /**
     * Impor data siswa dari file CSV atau XLSX.
     * Format kolom: nis, nama_lengkap, nama_kelas, nama_wali, no_hp_wali, status (opsional: aktif/pindah/lulus)
     *
     * @return array{inserted: int, updated: int, skipped: int, errors: list<string>}
     */
    public function import(UploadedFile $file, ?int $defaultKelasId = null): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        if (! $path || ! is_file($path)) {
            throw new RuntimeException('File unggahan tidak dapat dibaca.');
        }

        $rows = match ($extension) {
            'csv', 'txt' => $this->readCsv($path),
            'xlsx' => $this->readXlsx($path),
            default => throw new RuntimeException('Format file tidak didukung. Gunakan file .csv atau .xlsx.'),
        };

        if (count($rows) < 2) {
            throw new RuntimeException('File kosong atau hanya berisi baris header.');
        }

        $header = array_map(fn ($value) => $this->normalizeHeader((string) $value), $rows[0]);
        $columnMap = $this->mapColumns($header);

        $tahunAktif = TahunAjaran::active()->first();
        $kelasLookup = $this->buildKelasLookup($tahunAktif?->id);

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::beginTransaction();

        try {
            foreach (array_slice($rows, 1) as $index => $row) {
                $lineNumber = $index + 2;

                if ($this->isEmptyRow($row)) {
                    continue;
                }

                $nis = trim((string) ($row[$columnMap['nis']] ?? ''));
                $namaLengkap = trim((string) ($row[$columnMap['nama_lengkap']] ?? ''));
                $namaKelas = isset($columnMap['kelas']) ? trim((string) ($row[$columnMap['kelas']] ?? '')) : '';
                $namaWali = isset($columnMap['nama_wali']) ? trim((string) ($row[$columnMap['nama_wali']] ?? '')) : '';
                $noHpWali = isset($columnMap['no_hp_wali']) ? $this->normalizePhone((string) ($row[$columnMap['no_hp_wali']] ?? '')) : '';
                $statusRaw = isset($columnMap['status']) ? strtolower(trim((string) ($row[$columnMap['status']] ?? 'aktif'))) : 'aktif';

                if ($nis === '' || $namaLengkap === '') {
                    $skipped++;
                    $errors[] = "Baris {$lineNumber}: NIS dan Nama Lengkap wajib diisi.";
                    continue;
                }

                $kelasId = $defaultKelasId;
                if ($namaKelas !== '') {
                    $key = strtolower(preg_replace('/\s+/', ' ', $namaKelas));
                    if (isset($kelasLookup[$key])) {
                        $kelasId = $kelasLookup[$key];
                    } else {
                        $skipped++;
                        $errors[] = "Baris {$lineNumber}: Kelas '{$namaKelas}' tidak ditemukan.";
                        continue;
                    }
                }

                if (! $kelasId) {
                    $skipped++;
                    $errors[] = "Baris {$lineNumber}: Kelas wajib diisi pada file atau pilih Kelas Default.";
                    continue;
                }

                $status = in_array($statusRaw, ['aktif', 'pindah', 'lulus'], true) ? $statusRaw : 'aktif';

                $existing = Siswa::withTrashed()->where('nis', $nis)->first();

                if ($existing) {
                    if ($existing->trashed()) {
                        $existing->restore();
                    }

                    $existing->update([
                        'kelas_id' => $kelasId,
                        'nama_lengkap' => $namaLengkap,
                        'nama_wali' => $namaWali !== '' ? $namaWali : $existing->nama_wali,
                        'no_hp_wali' => $noHpWali !== '' ? $noHpWali : $existing->no_hp_wali,
                        'status' => $status,
                    ]);
                    $updated++;
                } else {
                    Siswa::create([
                        'kelas_id' => $kelasId,
                        'nis' => $nis,
                        'nama_lengkap' => $namaLengkap,
                        'nama_wali' => $namaWali !== '' ? $namaWali : '-',
                        'no_hp_wali' => $noHpWali !== '' ? $noHpWali : '-',
                        'status' => $status,
                    ]);
                    $inserted++;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return [
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * @return list<list<string>>
     */
    private function readCsv(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('Gagal membaca file CSV.');
        }

        // Strip UTF-8 BOM
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        // Deteksi delimiter otomatis (Excel Indonesia sering menggunakan ';')
        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    /**
     * Membaca sheet pertama dari file Excel .xlsx menggunakan ZipArchive + SimpleXML.
     *
     * @return list<list<string>>
     */
    private function readXlsx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException(
                'Ekstensi PHP "zip" belum aktif sehingga file .xlsx belum dapat dibaca. ' .
                'Simpan file Excel sebagai CSV (UTF-8) atau aktifkan extension=zip pada php.ini.'
            );
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File .xlsx tidak valid atau rusak.');
        }

        try {
            $sharedStrings = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $sst = new SimpleXMLElement($sharedXml);
                foreach ($sst->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                throw new RuntimeException('Worksheet pertama tidak ditemukan pada file .xlsx.');
            }

            $sheet = new SimpleXMLElement($sheetXml);
            $rows = [];

            foreach ($sheet->sheetData->row as $rowNode) {
                $row = [];
                $maxCol = 0;

                foreach ($rowNode->c as $cell) {
                    $ref = (string) $cell['r'];
                    $colLetters = preg_replace('/\d+/', '', $ref);
                    $colIndex = $this->columnLettersToIndex($colLetters);
                    $maxCol = max($maxCol, $colIndex);

                    $type = (string) $cell['t'];
                    if ($type === 's') {
                        $value = $sharedStrings[(int) $cell->v] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = (string) ($cell->is->t ?? '');
                    } else {
                        $value = (string) ($cell->v ?? '');
                    }

                    $row[$colIndex] = $value;
                }

                $normalized = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $normalized[$i] = $row[$i] ?? '';
                }
                $rows[] = $normalized;
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $length = strlen($letters);

        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    private function normalizeHeader(string $header): string
    {
        $clean = strtolower(trim($header));
        $clean = preg_replace('/[^a-z0-9]+/', '_', $clean);

        return trim($clean, '_');
    }

    /**
     * @param list<string> $header
     * @return array<string, int>
     */
    private function mapColumns(array $header): array
    {
        $aliases = [
            'nis' => ['nis', 'nisn', 'nomor_induk'],
            'nama_lengkap' => ['nama_lengkap', 'nama', 'nama_siswa'],
            'kelas' => ['nama_kelas', 'kelas'],
            'nama_wali' => ['nama_wali', 'wali', 'nama_orang_tua', 'orang_tua'],
            'no_hp_wali' => ['no_hp_wali', 'no_hp', 'hp_wali', 'whatsapp', 'no_wa', 'telepon'],
            'status' => ['status'],
        ];

        $map = [];
        foreach ($aliases as $key => $candidates) {
            foreach ($header as $idx => $col) {
                if (in_array($col, $candidates, true)) {
                    $map[$key] = $idx;
                    break;
                }
            }
        }

        if (! isset($map['nis']) || ! isset($map['nama_lengkap'])) {
            throw new RuntimeException(
                'Header file tidak sesuai. Kolom wajib minimal: "nis" dan "nama_lengkap" ' .
                '(disarankan: nis, nama_lengkap, nama_kelas, nama_wali, no_hp_wali, status).'
            );
        }

        return $map;
    }

    /**
     * @return array<string, int>
     */
    private function buildKelasLookup(?int $activeTahunId): array
    {
        $lookup = [];
        // Prioritaskan kelas di tahun ajaran lain terlebih dulu, lalu override dengan tahun aktif
        $allKelas = Kelas::orderByRaw(
            $activeTahunId ? 'CASE WHEN tahun_ajaran_id = ? THEN 1 ELSE 0 END ASC' : '1',
            $activeTahunId ? [$activeTahunId] : []
        )->get();

        foreach ($allKelas as $kelas) {
            $key = strtolower(preg_replace('/\s+/', ' ', trim($kelas->nama_kelas)));
            $lookup[$key] = $kelas->id;
        }

        return $lookup;
    }

    private function normalizePhone(string $phone): string
    {
        return preg_replace('/[^0-9+]/', '', trim($phone));
    }

    /**
     * @param list<mixed> $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
