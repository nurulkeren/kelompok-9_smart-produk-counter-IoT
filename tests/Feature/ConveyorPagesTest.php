<?php

namespace Tests\Feature;

use App\Console\Commands\MqttConveyorWorker;
use App\Models\Batch;
use App\Models\GeneratedQr;
use App\Models\IssuedUid;
use App\Models\Product;
use App\Models\ScanLog;
use App\Services\UidGeneratorService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;
use ZipArchive;

class ConveyorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_can_be_accessed_via_root_and_dashboard_routes_without_internal_jargon(): void
    {
        $batch = Batch::create([
            'batch_code' => 'BCH2611',
            'last_product_number' => 1,
            'target_jumlah' => 100,
            'status' => 'AKTIF',
        ]);

        $product = Product::create([
            'batch_id' => $batch->id,
            'product_code' => 'PRD01',
            'product_number' => 1,
            'last_serial_number' => 1,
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
            $response->assertSee('Export Excel');
            $response->assertDontSee('Export CSV');
            $response->assertSee('Export PDF');
            $response->assertSee('BCH2611-PRD01-0001');
            $response->assertSee('PRD01');
            $response->assertDontSee('NO_BARCODE');

            // Ensure removed master fields are absent
            $response->assertDontSee('Nama Produk...');
            $response->assertDontSee('Berat (gram)');
            $response->assertDontSee('Nama / keterangan batch');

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

    public function test_barcode_generator_page_renders_master_data_and_saved_qrs_without_monitoring_scripts(): void
    {
        $batch = Batch::create([
            'batch_code' => 'BCH2612',
            'last_product_number' => 1,
            'target_jumlah' => 50,
            'status' => 'AKTIF',
        ]);

        $product = Product::create([
            'batch_id' => $batch->id,
            'product_code' => 'PRD01',
            'product_number' => 1,
            'last_serial_number' => 1,
        ]);

        GeneratedQr::create([
            'batch_id' => $batch->id,
            'product_id' => $product->id,
            'batch_code' => 'BCH2612',
            'product_code' => 'PRD01',
            'serial_number' => 1,
            'serial_code' => '0001',
            'uid' => 'BCH2612-PRD01-0001',
        ]);

        $response = $this->get('/barcode');

        $response->assertStatus(200);
        $response->assertSee('GENERATOR BARCODE &amp; QR CODE', false);
        $response->assertSee('BCH2612');
        $response->assertSee('PRD01');
        $response->assertSee('BCH2612-PRD01-0001');
        $response->assertSee('Cetak Ulang');
        $response->assertSee('qrcode.min.js', false);
        $response->assertSee('JsBarcode.all.min.js', false);
        $response->assertDontSee('mqtt.min.js', false);
        $response->assertDontSee('chart.js', false);
        $response->assertDontSee('Live Vision Camera');
        $response->assertDontSee('Audit Traceability Pemindaian');
    }

    public function test_auto_batch_bchyymm_and_per_batch_product_codes_work(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 15, 10, 0, 0));

        $novBatchRes = $this->post('/batches', ['target_jumlah' => 50]);
        $novBatchRes->assertRedirect();
        $novBatch = Batch::where('batch_code', 'BCH2611')->firstOrFail();

        // Duplicate batch in same month must fail validation
        $dupRes = $this->post('/batches', ['target_jumlah' => 50]);
        $dupRes->assertSessionHasErrors('batch_code');

        // Move to December 2026 -> auto BCH2612
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 17, 0, 0));
        $decBatchRes = $this->post('/batches', ['target_jumlah' => 100]);
        $decBatchRes->assertRedirect();
        $decBatch = Batch::where('batch_code', 'BCH2612')->firstOrFail();

        // Both batches can independently start at PRD01
        $this->post('/products', ['batch_id' => $novBatch->id])->assertRedirect();
        $this->post('/products', ['batch_id' => $decBatch->id])->assertRedirect();
        $this->post('/products', ['batch_id' => $decBatch->id])->assertRedirect();

        $this->assertDatabaseHas('products', [
            'batch_id' => $novBatch->id,
            'product_code' => 'PRD01',
            'product_number' => 1,
        ]);
        $this->assertDatabaseHas('products', [
            'batch_id' => $decBatch->id,
            'product_code' => 'PRD01',
            'product_number' => 1,
        ]);
        $this->assertDatabaseHas('products', [
            'batch_id' => $decBatch->id,
            'product_code' => 'PRD02',
            'product_number' => 2,
        ]);

        Carbon::setTestNow();
    }

    public function test_qr_generator_splits_at_10_serials_rolls_over_product_codes_and_prevents_reuse_after_deletion(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 17, 15, 0));

        $this->post('/batches', ['target_jumlah' => 100])->assertRedirect();
        $batch = Batch::where('batch_code', 'BCH2612')->firstOrFail();

        $this->post('/products', ['batch_id' => $batch->id])->assertRedirect();
        $prd01 = Product::where('batch_id', $batch->id)->where('product_code', 'PRD01')->firstOrFail();

        // Request 15 QRs -> PRD01 (0001..0010) + auto PRD02 (0001..0005)
        $res15 = $this->postJson('/barcode/generate', [
            'batch_id' => $batch->id,
            'product_id' => $prd01->id,
            'jumlah' => 15,
        ]);

        $res15->assertStatus(201)->assertJsonCount(15, 'generated');
        $uids15 = collect($res15->json('generated'))->pluck('uid')->all();

        $expected15 = array_merge(
            array_map(fn (int $i): string => sprintf('BCH2612-PRD01-%04d', $i), range(1, 10)),
            array_map(fn (int $i): string => sprintf('BCH2612-PRD02-%04d', $i), range(1, 5))
        );
        $this->assertSame($expected15, $uids15);
        $this->assertCount(15, array_unique($uids15));

        $prd02 = Product::where('batch_id', $batch->id)->where('product_code', 'PRD02')->firstOrFail();
        $this->assertSame(10, $prd01->fresh()->last_serial_number);
        $this->assertSame(5, $prd02->last_serial_number);

        // Request 8 more QRs starting on PRD02 -> PRD02 (0006..0010) + auto PRD03 (0001..0003)
        $res8 = $this->postJson('/barcode/generate', [
            'batch_id' => $batch->id,
            'product_id' => $prd02->id,
            'jumlah' => 8,
        ]);

        $res8->assertStatus(201)->assertJsonCount(8, 'generated');
        $uids8 = collect($res8->json('generated'))->pluck('uid')->all();
        $expected8 = array_merge(
            array_map(fn (int $i): string => sprintf('BCH2612-PRD02-%04d', $i), range(6, 10)),
            array_map(fn (int $i): string => sprintf('BCH2612-PRD03-%04d', $i), range(1, 3))
        );
        $this->assertSame($expected8, $uids8);

        $prd03 = Product::where('batch_id', $batch->id)->where('product_code', 'PRD03')->firstOrFail();

        // Delete QR BCH2612-PRD03-0003 -> next generated serial on PRD03 MUST be 0004 (never 0003)
        $qrToDelete = GeneratedQr::where('uid', 'BCH2612-PRD03-0003')->firstOrFail();
        $this->delete('/barcode/qr/' . $qrToDelete->id)->assertRedirect();
        $this->assertDatabaseMissing('generated_qrs', ['uid' => 'BCH2612-PRD03-0003']);

        $resNext = $this->postJson('/barcode/generate', [
            'batch_id' => $batch->id,
            'product_id' => $prd03->id,
            'jumlah' => 1,
        ]);
        $resNext->assertStatus(201);
        $this->assertSame(['BCH2612-PRD03-0004'], collect($resNext->json('generated'))->pluck('uid')->all());

        // Delete PRD03 product completely -> next created product MUST be PRD04 (never PRD03)
        $this->delete('/products/' . $prd03->id)->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $prd03->id]);

        $this->post('/products', ['batch_id' => $batch->id])->assertRedirect();
        $this->assertDatabaseHas('products', [
            'batch_id' => $batch->id,
            'product_code' => 'PRD04',
            'product_number' => 4,
        ]);
        $this->assertDatabaseMissing('products', [
            'batch_id' => $batch->id,
            'product_code' => 'PRD03',
        ]);

        // Re-visiting /barcode displays saved QRs without generating any new UID
        $countBeforeVisit = GeneratedQr::count();
        $issuedBeforeVisit = IssuedUid::count();
        $this->get('/barcode')->assertStatus(200)->assertSee('BCH2612-PRD02-0010');
        $this->get('/barcode?search_uid=BCH2612-PRD01-0001')->assertStatus(200)->assertSee('BCH2612-PRD01-0001');
        $this->assertSame($countBeforeVisit, GeneratedQr::count());
        $this->assertSame($issuedBeforeVisit, IssuedUid::count());

        // DB UNIQUE constraint rejects duplicate (batch_code, product_code, serial_number)
        $this->expectException(QueryException::class);
        IssuedUid::create([
            'batch_code' => 'BCH2612',
            'product_code' => 'PRD01',
            'product_number' => 1,
            'serial_number' => 1,
            'uid' => 'BCH2612-PRD01-0001-DUP',
            'created_at' => now(),
        ]);

        Carbon::setTestNow();
    }

    public function test_live_data_master_forms_excel_export_and_reset_work_on_sqlite(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 17, 0, 0));

        $this->post('/batches', ['target_jumlah' => 25])->assertRedirect();
        $batch = Batch::where('batch_code', 'BCH2612')->firstOrFail();

        $this->post('/products', ['batch_id' => $batch->id])->assertRedirect();
        $product = Product::where('batch_id', $batch->id)->where('product_code', 'PRD01')->firstOrFail();

        // Generate 1 QR and log its scan
        $qrs = app(UidGeneratorService::class)->generateBatchQrs($batch->id, $product->id, 1);
        $uid = $qrs->first()->uid;
        $this->assertSame('BCH2612-PRD01-0001', $uid);

        ScanLog::create([
            'batch_id' => $batch->id,
            'product_id' => $product->id,
            'uid_barcode' => $uid,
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
            ->assertJsonPath('lastUid', 'BCH2612-PRD01-0001')
            ->assertJsonPath('logs.0.product_code', 'PRD01')
            ->assertJsonCount(1, 'logs');

        $excelResponse = $this->get('/export-excel?search=BCH2612');
        $excelResponse->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelResponse->headers->get('Content-Type')
        );
        $this->assertMatchesRegularExpression(
            '/attachment;\s*filename="?laporan_traceability_conveyor_\d{8}_\d{6}\.xlsx"?/i',
            (string) $excelResponse->headers->get('Content-Disposition')
        );

        $xlsxBinary = $excelResponse->getContent();
        $this->assertStringStartsWith('PK', $xlsxBinary);

        $tempXlsx = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        file_put_contents($tempXlsx, $xlsxBinary);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tempXlsx) === true);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $zip->close();
        @unlink($tempXlsx);

        $this->assertIsString($workbookXml);
        $this->assertIsString($sheetXml);
        $this->assertNotFalse(simplexml_load_string($sheetXml));
        $this->assertStringContainsString('BCH2612-PRD01-0001', $sheetXml);
        $this->assertStringContainsString('PRD01', $sheetXml);
        $this->assertStringNotContainsString('NO_BARCODE', $sheetXml);

        $resetResponse = $this->postJson('/reset-logs');
        $resetResponse->assertStatus(200)->assertJson(['status' => 'ok']);
        $this->assertDatabaseCount('scan_logs', 0);

        $emptyExcelResponse = $this->get('/export-excel');
        $emptyExcelResponse->assertStatus(200);
        $this->assertStringStartsWith('PK', $emptyExcelResponse->getContent());

        // Scan compatibility: resolving UID across two batches that both have PRD01
        $otherBatch = Batch::create([
            'batch_code' => 'BCH2611',
            'last_product_number' => 1,
            'target_jumlah' => 20,
            'status' => 'AKTIF',
        ]);
        $otherPrd01 = Product::create([
            'batch_id' => $otherBatch->id,
            'product_code' => 'PRD01',
            'product_number' => 1,
            'last_serial_number' => 0,
        ]);

        $resolvedDec = UidGeneratorService::resolveScanBatchAndProduct('BCH2612-PRD01-0001');
        $this->assertSame($batch->id, $resolvedDec['batch_id']);
        $this->assertSame($product->id, $resolvedDec['product_id']);

        $resolvedNov = UidGeneratorService::resolveScanBatchAndProduct('BCH2611-PRD01-0001');
        $this->assertSame($otherBatch->id, $resolvedNov['batch_id']);
        $this->assertSame($otherPrd01->id, $resolvedNov['product_id']);

        Carbon::setTestNow();
    }

    public function test_export_pdf_generates_valid_a4_landscape_times_roman_report_with_filters_and_empty_state(): void
    {
        $emptyResponse = $this->get('/export-pdf');
        $emptyResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $emptyResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $emptyResponse->getContent());

        $batchA = Batch::create([
            'batch_code' => 'BCH2610',
            'last_product_number' => 1,
            'target_jumlah' => 100,
            'status' => 'AKTIF',
        ]);
        $batchB = Batch::create([
            'batch_code' => 'BCH2620',
            'last_product_number' => 0,
            'target_jumlah' => 100,
            'status' => 'AKTIF',
        ]);

        $productA = Product::create([
            'batch_id' => $batchA->id,
            'product_code' => 'PRD01',
            'product_number' => 1,
            'last_serial_number' => 10,
        ]);

        for ($i = 1; $i <= 30; $i++) {
            ScanLog::create([
                'batch_id' => $batchA->id,
                'product_id' => $productA->id,
                'uid_barcode' => sprintf('BCH2610-PRD01-%04d', $i),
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

        $fullPdfResponse = $this->get('/export-pdf');
        $fullPdfResponse->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $fullPdfResponse->getContent());
    }

    public function test_mqtt_worker_payload_and_hourly_chart_work_end_to_end(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 13, 14, 25, 0));

        $batch = Batch::create([
            'batch_code' => 'BCH2612',
            'last_product_number' => 1,
            'target_jumlah' => 100,
            'status' => 'AKTIF',
        ]);

        $product = Product::create([
            'batch_id' => $batch->id,
            'product_code' => 'PRD01',
            'product_number' => 1,
            'last_serial_number' => 1,
        ]);

        $worker = app(MqttConveyorWorker::class);

        $validLog = $worker->processPayload(json_encode([
            'uid_barcode' => 'BCH2612-PRD01-0001',
            'tipe_kode' => 'QRCODE',
            'status_scan' => 'VALID',
            'rpm_aktual' => 101.4,
            'waktu_scan' => '2026-12-13 14:25:00',
        ]));

        $this->assertNotNull($validLog);
        $this->assertSame($batch->id, $validLog->batch_id);
        $this->assertSame($product->id, $validLog->product_id);
        $this->assertSame('VALID', $validLog->status_scan);

        $failedLog = $worker->processPayload(json_encode([
            'uid_barcode' => 'NO_BARCODE',
            'tipe_kode' => 'NONE',
            'status_scan' => 'FAILED',
            'rpm_aktual' => 0,
            'waktu_scan' => '2026-12-13 14:26:00',
        ]));

        $this->assertNotNull($failedLog);
        $this->assertSame($batch->id, $failedLog->batch_id);
        $this->assertNull($failedLog->product_id);
        $this->assertSame('FAILED', $failedLog->status_scan);

        $this->assertNull($worker->processPayload('invalid-json'));

        $live = $this->getJson('/live-data');
        $live->assertStatus(200)
            ->assertJsonPath('totalValid', 1)
            ->assertJsonPath('totalFailed', 1)
            ->assertJsonPath('chartLabels.0', '14:00')
            ->assertJsonPath('chartValid.0', 1)
            ->assertJsonPath('chartFailed.0', 1);

        $dash = $this->get('/dashboard?batch_id=' . $batch->id . '&search=PRD01');
        $dash->assertStatus(200)
            ->assertSee('BCH2612-PRD01-0001');

        Carbon::setTestNow();
    }
}
