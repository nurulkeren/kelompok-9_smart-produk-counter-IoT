<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\GeneratedQr;
use App\Models\Product;
use App\Models\ScanLog;
use App\Services\UidGeneratorService;
use App\Services\XlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request, UidGeneratorService $uidService): View
    {
        $query = ScanLog::with(['batch', 'product'])
            ->where('status_scan', 'VALID')
            ->latest('waktu_scan');

        $this->applyLogFilters($query, $request);

        $logs = $query->paginate(10)->withQueryString();

        $totalValid = ScanLog::where('status_scan', 'VALID')->count();
        $totalFailed = ScanLog::where('status_scan', 'FAILED')->count();
        $totalSemua = $totalValid + $totalFailed;
        $akurasi = $totalSemua > 0 ? round(($totalValid / $totalSemua) * 100, 1) : 100;
        $lastUid = ScanLog::where('status_scan', 'VALID')->latest('waktu_scan')->value('uid_barcode') ?? '-';

        $chartRows = $this->getDailyChartRows();

        $batches = Batch::with(['products' => fn ($q) => $q->orderBy('product_number')->orderBy('id')])
            ->latest()
            ->get();
        $products = Product::with('batch')->orderBy('batch_id', 'desc')->orderBy('product_number')->get();

        $currentBatchCode = UidGeneratorService::currentBatchCode();
        $currentBatchExists = $batches->contains('batch_code', $currentBatchCode);
        $nextProductCodes = $batches->mapWithKeys(fn (Batch $b): array => [
            $b->id => $uidService->previewNextProductCode($b),
        ]);

        return view('dashboard', compact(
            'logs',
            'totalValid',
            'totalFailed',
            'akurasi',
            'lastUid',
            'chartRows',
            'batches',
            'products',
            'currentBatchCode',
            'currentBatchExists',
            'nextProductCodes'
        ));
    }

    public function barcodeGenerator(Request $request): View
    {
        $batches = Batch::with(['products' => fn ($q) => $q->orderBy('product_number')->orderBy('id')])
            ->withCount('products')
            ->latest()
            ->get();

        $products = Product::with('batch')
            ->orderBy('batch_id', 'desc')
            ->orderBy('product_number')
            ->orderBy('id')
            ->get();

        $qrQuery = GeneratedQr::query()->latest('id');
        if ($request->filled('batch_id')) {
            $qrQuery->where('batch_id', $request->batch_id);
        }
        if ($request->filled('product_code')) {
            $qrQuery->where('product_code', $request->product_code);
        }
        if ($request->filled('search_uid')) {
            $qrQuery->where('uid', 'like', '%' . trim((string) $request->search_uid) . '%');
        }
        $savedQrs = $qrQuery->paginate(12)->withQueryString();

        $recentValidLogs = ScanLog::with(['batch', 'product'])
            ->where('status_scan', 'VALID')
            ->latest('waktu_scan')
            ->limit(5)
            ->get();

        return view('barcode.index', compact('batches', 'products', 'savedQrs', 'recentValidLogs'));
    }

    public function liveData(): JsonResponse
    {
        $totalValid = ScanLog::where('status_scan', 'VALID')->count();
        $totalFailed = ScanLog::where('status_scan', 'FAILED')->count();
        $latestValid = ScanLog::where('status_scan', 'VALID')->latest('waktu_scan')->first();

        $logs = ScanLog::with(['batch', 'product'])
            ->where('status_scan', 'VALID')
            ->latest('waktu_scan')
            ->limit(10)
            ->get()
            ->map(fn (ScanLog $log): array => [
                'waktu' => $log->waktu_scan?->format('d M Y, H:i:s'),
                'uid_barcode' => $log->uid_barcode,
                'batch_code' => $log->batch->batch_code ?? '-',
                'product_code' => $log->product->product_code ?? '-',
                'tipe_kode' => $log->tipe_kode,
                'rpm' => number_format($log->rpm_saat_scan, 1),
            ]);

        $chartRows = $this->getDailyChartRows();

        return response()->json([
            'totalValid' => $totalValid,
            'totalFailed' => $totalFailed,
            'lastUid' => $latestValid->uid_barcode ?? '-',
            'logs' => $logs,
            'chartLabels' => $chartRows->pluck('jam'),
            'chartValid' => $chartRows->pluck('valid_count')->map(fn ($value): int => (int) $value),
            'chartFailed' => $chartRows->pluck('failed_count')->map(fn ($value): int => (int) $value),
        ]);
    }

    public function resetLogs(): JsonResponse
    {
        ScanLog::query()->delete();

        return response()->json(['status' => 'ok']);
    }

    public function storeBatch(Request $request, UidGeneratorService $uidService): RedirectResponse
    {
        $data = $request->validate([
            'target_jumlah' => 'nullable|integer|min:1',
        ]);

        $batch = $uidService->createCurrentMonthBatch((int) ($data['target_jumlah'] ?? 100));

        return back()->with('success', "Batch produksi {$batch->batch_code} berhasil dibuat secara otomatis.");
    }

    public function storeProduct(Request $request, UidGeneratorService $uidService): RedirectResponse
    {
        $data = $request->validate([
            'batch_id' => 'required|exists:batches,id',
        ]);

        $product = $uidService->createNextProductForBatch((int) $data['batch_id']);
        $product->load('batch');

        return back()->with('success', "Kode produk {$product->product_code} berhasil dibuat untuk batch {$product->batch->batch_code}.");
    }

    public function destroyProduct(Product $product): RedirectResponse
    {
        $code = $product->product_code;
        $product->delete();

        return back()->with('success', "Produk {$code} dihapus. Kode tersebut tetap dikunci dan tidak akan digunakan kembali.");
    }

    public function generateQr(Request $request, UidGeneratorService $uidService): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'product_id' => 'nullable|exists:products,id',
            'jumlah' => 'required|integer|min:1|max:200',
        ]);

        $created = $uidService->generateBatchQrs(
            (int) $data['batch_id'],
            isset($data['product_id']) ? (int) $data['product_id'] : null,
            (int) $data['jumlah']
        );

        $batchProducts = Product::where('batch_id', (int) $data['batch_id'])
            ->orderBy('product_number')
            ->orderBy('id')
            ->get()
            ->map(fn (Product $p): array => [
                'id' => $p->id,
                'product_code' => $p->product_code,
                'product_number' => (int) $p->product_number,
                'last_serial_number' => (int) $p->last_serial_number,
                'remaining' => $p->remainingQuota(),
            ])
            ->values();

        $generatedItems = $created->map(fn (GeneratedQr $qr): array => [
            'id' => $qr->id,
            'uid' => $qr->uid,
            'batch_id' => $qr->batch_id,
            'product_id' => $qr->product_id,
            'batch_code' => $qr->batch_code,
            'product_code' => $qr->product_code,
            'serial_number' => (int) $qr->serial_number,
            'serial_code' => $qr->serial_code,
            'created_at' => $qr->created_at?->format('d M Y, H:i:s'),
        ])->values();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Berhasil membuat {$created->count()} UID QR & Barcode.",
                'generated' => $generatedItems,
                'batchProducts' => $batchProducts,
            ], 201);
        }

        return back()
            ->with('success', "Berhasil membuat {$created->count()} UID QR & Barcode.")
            ->with('generated_uids', $generatedItems->all());
    }

    public function destroyQr(GeneratedQr $generatedQr): RedirectResponse
    {
        $uid = $generatedQr->uid;
        $generatedQr->delete();

        return back()->with('success', "Label {$uid} dihapus dari daftar cetak. Nomor seri tetap dikunci permanen.");
    }

    public function exportExcel(Request $request, XlsxExporter $exporter): Response
    {
        $query = ScanLog::with(['batch', 'product'])
            ->where('status_scan', 'VALID')
            ->latest('waktu_scan');

        $this->applyLogFilters($query, $request);

        $rows = $query->get();
        $now = now();
        $filename = 'laporan_traceability_conveyor_' . $now->format('Ymd_His') . '.xlsx';

        $tableRows = $rows->values()->map(fn (ScanLog $row, int $index): array => [
            $index + 1,
            $row->waktu_scan?->format('Y-m-d H:i:s') ?? '-',
            $row->uid_barcode,
            $row->batch->batch_code ?? '-',
            $row->product->product_code ?? '-',
            $row->tipe_kode,
            round((float) $row->rpm_saat_scan, 1),
            $row->status_scan,
        ])->all();

        $binary = $exporter->build(
            'LAPORAN AUDIT TRACEABILITY CONVEYOR',
            [
                ['label' => 'Tanggal Ekspor', 'value' => $now->format('d/m/Y H:i:s')],
                ['label' => 'Filter', 'value' => $this->describeFilters($request, 'Seluruh Riwayat Valid')],
                ['label' => 'Total Data Valid', 'value' => (string) count($tableRows)],
            ],
            ['No', 'Waktu Scan', 'UID Barcode', 'Kode Batch', 'Kode Produk', 'Tipe Kode', 'RPM Aktual', 'Status'],
            $tableRows,
            'Traceability'
        );

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $query = ScanLog::with(['batch', 'product'])->latest('waktu_scan');

        $exportAll = $request->boolean('all');

        if (!$exportAll) {
            $this->applyLogFilters($query, $request);
        }

        $rows = $query->get();
        $totalValid = $rows->where('status_scan', 'VALID')->count();
        $totalFailed = $rows->where('status_scan', 'FAILED')->count();
        $totalSemua = $rows->count();
        $akurasi = $totalSemua > 0 ? round(($totalValid / $totalSemua) * 100, 1) : 0;
        $akurasiFormatted = $totalSemua > 0
            ? rtrim(rtrim(number_format($akurasi, 1), '0'), '.') . '%'
            : '0%';

        $now = now();
        $keteranganFilter = $exportAll
            ? 'Seluruh Riwayat Pemindaian'
            : $this->describeFilters($request, 'Seluruh Riwayat Pemindaian');

        $pdf = Pdf::loadView('reports.barang-pdf', [
            'rows' => $rows,
            'totalValid' => $totalValid,
            'totalFailed' => $totalFailed,
            'totalSemua' => $totalSemua,
            'akurasiFormatted' => $akurasiFormatted,
            'tanggalLaporan' => $now->format('d/m/Y'),
            'waktuPembuatan' => $now->format('H:i:s'),
            'keteranganFilter' => $keteranganFilter,
        ])
            ->setOption('defaultFont', 'times-roman')
            ->setPaper('a4', 'landscape');

        $pdf->render();

        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $footerFont = $dompdf->getFontMetrics()->getFont('times-roman', 'normal');
        $footerNote = 'Laporan ini dibuat secara otomatis melalui Smart Conveyor Control & Traceability System.';

        $canvas->page_script(function (int $pageNumber, int $pageCount, $canvasInstance, $fontMetrics) use ($footerFont, $footerNote): void {
            $width = $canvasInstance->get_width();
            $height = $canvasInstance->get_height();
            $marginX = 39.69;
            $yLine = $height - 34;
            $yText = $height - 23;

            $canvasInstance->line($marginX, $yLine, $width - $marginX, $yLine, [0.55, 0.55, 0.55], 0.6);
            $canvasInstance->text($marginX, $yText, $footerNote, $footerFont, 9, [0.2, 0.2, 0.2]);

            $pageLabel = "Halaman {$pageNumber} dari {$pageCount}";
            $pageLabelWidth = $fontMetrics->getTextWidth($pageLabel, $footerFont, 9);
            $canvasInstance->text($width - $marginX - $pageLabelWidth, $yText, $pageLabel, $footerFont, 9, [0.2, 0.2, 0.2]);
        });

        $filename = 'Laporan Barang - ' . $now->format('d-m-Y-His') . '.pdf';

        return $pdf->download($filename);
    }

    private function applyLogFilters(Builder $query, Request $request): void
    {
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery->where('uid_barcode', 'like', "%{$search}%")
                    ->orWhereHas('product', fn (Builder $productQuery): Builder => $productQuery->where('product_code', 'like', "%{$search}%"))
                    ->orWhereHas('batch', fn (Builder $batchQuery): Builder => $batchQuery->where('batch_code', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('batch_id')) {
            $query->where('batch_id', $request->batch_id);
        }
    }

    private function describeFilters(Request $request, string $default): string
    {
        $filterParts = [];

        if ($request->filled('batch_id')) {
            $batchCode = Batch::whereKey($request->batch_id)->value('batch_code');
            if ($batchCode) {
                $filterParts[] = 'Batch: ' . $batchCode;
            }
        }

        if ($request->filled('search')) {
            $filterParts[] = 'Pencarian: "' . trim((string) $request->search) . '"';
        }

        return count($filterParts) > 0 ? implode(' | ', $filterParts) : $default;
    }

    private function getDailyChartRows(): Collection
    {
        $hourExpression = DB::getDriverName() === 'sqlite'
            ? "strftime('%H:00', waktu_scan) as jam"
            : "DATE_FORMAT(waktu_scan, '%H:00') as jam";

        return ScanLog::select(
            DB::raw($hourExpression),
            DB::raw("SUM(CASE WHEN status_scan = 'VALID' THEN 1 ELSE 0 END) as valid_count"),
            DB::raw("SUM(CASE WHEN status_scan = 'FAILED' THEN 1 ELSE 0 END) as failed_count")
        )
            ->whereDate('waktu_scan', today())
            ->groupBy('jam')
            ->orderBy('jam')
            ->get()
            ->map(fn (ScanLog $row): array => [
                'jam' => (string) $row->jam,
                'valid_count' => (int) $row->valid_count,
                'failed_count' => (int) $row->failed_count,
            ]);
    }
}
