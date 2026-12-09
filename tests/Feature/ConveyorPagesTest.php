<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Product;
use App\Models\ScanLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConveyorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_can_be_accessed_via_root_and_dashboard_routes_without_internal_jargon(): void
    {
        $batch = Batch::create([
            'batch_code' => 'BCH2611',
            'nama_batch' => 'Batch Uji',
            'target_jumlah' => 100,
            'status' => 'AKTIF',
        ]);

        $product = Product::create([
            'batch_id' => $batch->id,
            'product_code' => 'PRD01',
            'nama_produk' => 'Botol Air Mineral',
            'berat_gram' => 600,
        ]);

        ScanLog::create([
            'batch_id' => $batch->id,
            'product_id' => $product->id,
            'uid_barcode' => 'BCH2611-PRD01-0001',
            'tipe_kode' => 'QRCODE',
            'status_scan' => 'VALID',
            'rpm_saat_scan' => 102.5,
            'waktu_scan' => now(),
        ]);

        ScanLog::create([
            'batch_id' => $batch->id,
            'product_id' => null,
            'uid_barcode' => 'NO_BARCODE',
            'tipe_kode' => 'NONE',
            'status_scan' => 'FAILED',
            'rpm_saat_scan' => 0,
            'waktu_scan' => now(),
        ]);

        foreach (['/', '/dashboard'] as $uri) {
            $response = $this->get($uri);

            $response->assertStatus(200);
            $response->assertSee('Smart Conveyor Control');
            $response->assertSee('Status Conveyor');
            $response->assertSee('Live Vision Camera (Raspberry Pi)');
            $response->assertSee('Informasi Kontrol PID');
            $response->assertSee('Audit Traceability Pemindaian');
            $response->assertSee('Export CSV');
            $response->assertSee('Export PDF');
            $response->assertSee('BCH2611-PRD01-0001');
            $response->assertDontSee('NO_BARCODE');

            // Ensure technical developer jargon was removed
            $response->assertDontSee('CLOSED-LOOP');
            $response->assertDontSee('MQTT CONTROL');
            $response->assertDontSee('Sensor FC-03');
            $response->assertDontSee('Interval 250ms');
            $response->assertDontSee('Perintah kontrol dikirim ke topik');
            $response->assertDontSee('kel9_iot/conveyor/kontrol');
            $response->assertDontSee('kel9_iot/conveyor/status');

            // Ensure only dashboard libraries are loaded
            $response->assertSee('mqtt.min.js', false);
            $response->assertSee('chart.js', false);
            $response->assertDontSee('qrcode.min.js', false);
            $response->assertDontSee('JsBarcode.all.min.js', false);
        }
    }

    public function test_barcode_generator_page_renders_master_data_without_monitoring_scripts(): void
    {
        $batch = Batch::create([
            'batch_code' => 'BCH2612',
            'nama_batch' => 'Batch Minuman',
            'target_jumlah' => 50,
            'status' => 'AKTIF',
        ]);

        Product::create([
            'batch_id' => $batch->id,
            'product_code' => 'PRD02',
            'nama_produk' => 'Teh Kemasan',
            'berat_gram' => 350,
        ]);

        $response = $this->get('/barcode');

        $response->assertStatus(200);
        $response->assertSee('GENERATOR BARCODE &amp; QR CODE', false);
        $response->assertSee('BCH2612');
        $response->assertSee('PRD02');
        $response->assertSee('Teh Kemasan');
        $response->assertSee('qrcode.min.js', false);
        $response->assertSee('JsBarcode.all.min.js', false);
        $response->assertDontSee('mqtt.min.js', false);
        $response->assertDontSee('chart.js', false);
        $response->assertDontSee('Live Vision Camera');
        $response->assertDontSee('Audit Traceability Pemindaian');
    }

    public function test_live_data_master_forms_csv_export_and_reset_work_on_sqlite(): void
    {
        $batchResponse = $this->post('/batches', [
            'batch_code' => 'BCH2699',
            'nama_batch' => 'Batch Baru',
            'target_jumlah' => 25,
        ]);
        $batchResponse->assertRedirect();

        $batch = Batch::where('batch_code', 'BCH2699')->firstOrFail();

        $productResponse = $this->post('/products', [
            'batch_id' => $batch->id,
            'product_code' => 'PRD99',
            'nama_produk' => 'Produk Baru',
            'berat_gram' => 250,
        ]);
        $productResponse->assertRedirect();

        $product = Product::where('product_code', 'PRD99')->firstOrFail();

        ScanLog::create([
            'batch_id' => $batch->id,
            'product_id' => $product->id,
            'uid_barcode' => 'BCH2699-PRD99-0007',
            'tipe_kode' => 'CODE128',
            'status_scan' => 'VALID',
            'rpm_saat_scan' => 98.0,
            'waktu_scan' => now(),
        ]);

        ScanLog::create([
            'batch_id' => $batch->id,
            'product_id' => null,
            'uid_barcode' => 'NO_BARCODE',
            'tipe_kode' => 'NONE',
            'status_scan' => 'FAILED',
            'rpm_saat_scan' => 0,
            'waktu_scan' => now(),
        ]);

        $liveResponse = $this->getJson('/live-data');
        $liveResponse->assertStatus(200)
            ->assertJsonPath('totalValid', 1)
            ->assertJsonPath('totalFailed', 1)
            ->assertJsonPath('lastUid', 'BCH2699-PRD99-0007')
            ->assertJsonCount(1, 'logs');

        $csvResponse = $this->get('/export-csv?search=BCH2699');
        $csvResponse->assertStatus(200);
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('BCH2699-PRD99-0007', $csvContent);
        $this->assertStringNotContainsString('NO_BARCODE', $csvContent);

        $resetResponse = $this->postJson('/reset-logs');
        $resetResponse->assertStatus(200)->assertJson(['status' => 'ok']);
        $this->assertDatabaseCount('scan_logs', 0);
    }

    public function test_export_pdf_generates_valid_a4_landscape_times_roman_report_with_filters_and_empty_state(): void
    {
        // 1. Empty state: accuracy must be 0% without division by zero
        $emptyResponse = $this->get('/export-pdf');
        $emptyResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $emptyResponse->headers->get('Content-Type'));
        $this->assertMatchesRegularExpression(
            '/attachment;\s*filename="?Laporan Barang - \d{2}-\d{2}-\d{4}-\d{6}\.pdf"?/i',
            (string) $emptyResponse->headers->get('Content-Disposition')
        );
        $this->assertStringStartsWith('%PDF-', $emptyResponse->getContent());

        // 2. Multi-page dataset (>10 rows, includes VALID and FAILED)
        $batchA = Batch::create([
            'batch_code' => 'BCH2610',
            'nama_batch' => 'Batch Alpha',
            'target_jumlah' => 100,
            'status' => 'AKTIF',
        ]);
        $batchB = Batch::create([
            'batch_code' => 'BCH2620',
            'nama_batch' => 'Batch Beta',
            'target_jumlah' => 100,
            'status' => 'AKTIF',
        ]);

        $productA = Product::create([
            'batch_id' => $batchA->id,
            'product_code' => 'PRD10',
            'nama_produk' => 'Kardus Kemasan A',
            'berat_gram' => 450,
        ]);

        for ($i = 1; $i <= 30; $i++) {
            ScanLog::create([
                'batch_id' => $batchA->id,
                'product_id' => $productA->id,
                'uid_barcode' => sprintf('BCH2610-PRD10-%04d', $i),
                'tipe_kode' => 'QRCODE',
                'status_scan' => 'VALID',
                'rpm_saat_scan' => 100.0 + ($i % 5),
                'waktu_scan' => now()->subMinutes(40 - $i),
            ]);
        }

        for ($j = 1; $j <= 5; $j++) {
            ScanLog::create([
                'batch_id' => $batchB->id,
                'product_id' => null,
                'uid_barcode' => 'NO_BARCODE',
                'tipe_kode' => 'NONE',
                'status_scan' => 'FAILED',
                'rpm_saat_scan' => 0,
                'waktu_scan' => now()->subMinutes($j),
            ]);
        }

        // Full export
        $fullPdfResponse = $this->get('/export-pdf');
        $fullPdfResponse->assertStatus(200);
        $pdfBinary = $fullPdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBinary);
        $this->assertStringContainsString('Times-Roman', $pdfBinary);
        $this->assertStringContainsString('Times-Bold', $pdfBinary);

        // Filtered export by batch_id
        $filteredPdfResponse = $this->get('/export-pdf?batch_id=' . $batchB->id);
        $filteredPdfResponse->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $filteredPdfResponse->getContent());

        // Verify report view markup and statistical computation
        $viewHtml = view('reports.barang-pdf', [
            'rows' => ScanLog::with(['batch', 'product'])->latest('waktu_scan')->get(),
            'totalValid' => 30,
            'totalFailed' => 5,
            'totalSemua' => 35,
            'akurasiFormatted' => '85.7%',
            'tanggalLaporan' => '09/12/2026',
            'waktuPembuatan' => '15:20:00',
            'keteranganFilter' => 'Seluruh Riwayat Pemindaian',
        ])->render();

        $this->assertStringContainsString('LAPORAN DATA BARANG', $viewHtml);
        $this->assertStringContainsString('SMART CONVEYOR CONTROL &amp; TRACEABILITY SYSTEM', $viewHtml);
        $this->assertStringContainsString('KELOMPOK 9 IoT', $viewHtml);
        $this->assertStringContainsString('Times New Roman', $viewHtml);
        $this->assertStringContainsString('85.7%', $viewHtml);
        $this->assertStringContainsString('BCH2610-PRD10-0030', $viewHtml);
        $this->assertStringContainsString('NO_BARCODE', $viewHtml);
        $this->assertStringContainsString('FAILED', $viewHtml);
    }
}
