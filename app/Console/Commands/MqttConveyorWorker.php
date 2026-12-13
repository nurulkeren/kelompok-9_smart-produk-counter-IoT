<?php

namespace App\Console\Commands;

use App\Models\ScanLog;
use App\Services\UidGeneratorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
use Throwable;

class MqttConveyorWorker extends Command
{
    protected $signature = 'mqtt:worker';
    protected $description = 'Background worker untuk menangkap log scan MQTT ke database MySQL';

    public function handle()
    {
        $host = env('MQTT_HOST', 'kel9-iot.local');
        $port = (int) env('MQTT_PORT', 1883);
        $clientId = 'Laravel-Worker-' . uniqid();

        $mqtt = new MqttClient($host, $port, $clientId);
        $settings = (new ConnectionSettings)->setKeepAliveInterval(60);

        $this->info("[MQTT WORKER] Menghubungkan ke broker {$host}:{$port}...");
        $mqtt->connect($settings, true);
        $this->info("[MQTT WORKER] Terhubung! Menunggu data scan dari konveyor...");

        $mqtt->subscribe('kel9_iot/conveyor/data', function (string $topic, string $message) {
            $log = $this->processPayload($message);
            if ($log !== null) {
                $this->line("[" . now()->format('H:i:s') . "] Tersimpan: {$log->uid_barcode} ({$log->status_scan})");
            }
        }, 0);

        $mqtt->loop(true);
    }

    public function processPayload(string $message): ?ScanLog
    {
        $data = json_decode($message, true);
        if (!is_array($data) || !isset($data['uid_barcode'])) {
            return null;
        }

        $this->ensureDatabaseConnection();

        $uid = trim((string) $data['uid_barcode']);
        $statusScan = strtoupper(trim((string) ($data['status_scan'] ?? 'VALID')));
        $batchId = null;
        $productId = null;

        if ($statusScan === 'VALID') {
            $resolved = UidGeneratorService::resolveScanBatchAndProduct($uid);
            $batchId = $resolved['batch_id'];
            $productId = $resolved['product_id'];
        } else {
            $batchId = \App\Models\Batch::where('status', 'AKTIF')->latest()->value('id');
        }

        return ScanLog::create([
            'batch_id'      => $batchId,
            'product_id'    => $productId,
            'uid_barcode'   => $uid,
            'tipe_kode'     => $data['tipe_kode'] ?? 'QRCODE',
            'status_scan'   => in_array($statusScan, ['VALID', 'FAILED'], true) ? $statusScan : 'VALID',
            'rpm_saat_scan' => (float) ($data['rpm_aktual'] ?? 0),
            'waktu_scan'    => $data['waktu_scan'] ?? now(),
        ]);
    }

    private function ensureDatabaseConnection(): void
    {
        try {
            DB::connection()->select('SELECT 1');
        } catch (Throwable) {
            DB::reconnect();
        }
    }
}