<?php

namespace App\Jobs;

use App\Models\WaLog;
use App\Services\WhatsappService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsappNotification implements ShouldQueue
{
    use Queueable;

    /**
     * Jumlah percobaan ulang otomatis jika terjadi error tak terduga.
     */
    public int $tries = 2;

    /**
     * Jeda antar percobaan ulang (detik).
     */
    public int $backoff = 10;

    /**
     * Timeout eksekusi job (detik).
     */
    public int $timeout = 30;

    public function __construct(
        public int $waLogId,
    ) {}

    public function handle(WhatsappService $whatsappService): void
    {
        $log = WaLog::find($this->waLogId);

        if (! $log) {
            return;
        }

        $result = $whatsappService->send($log->no_tujuan, $log->isi_pesan);

        $log->update([
            'status' => $result['status'],
            'response_api' => $result['response_json'],
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        $log = WaLog::find($this->waLogId);

        if (! $log) {
            return;
        }

        $log->update([
            'status' => 'gagal',
            'response_api' => json_encode([
                'status' => false,
                'reason' => $exception->getMessage(),
                'exception' => class_basename($exception),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }
}
