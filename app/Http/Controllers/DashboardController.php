<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Product;
use App\Models\ScanLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(Request $request): View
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

<<<<<<< HEAD
        $chartRows = $this->getDailyChartRows();
=======
        // Visualisasi grafik tetap memuat barang VALID dan tanpa barcode (FAILED)
        $chartRows = ScanLog::select(
                DB::raw("strftime('%H:00', waktu_scan) as jam"),
                DB::raw("SUM(CASE WHEN status_scan = 'VALID' THEN 1 ELSE 0 END) as valid_count"),
                DB::raw("SUM(CASE WHEN status_scan = 'FAILED' THEN 1 ELSE 0 END) as failed_count")
            )
            ->whereDate('waktu_scan', today())
            ->groupBy('jam')
            ->orderBy('jam')
            ->get();
>>>>>>> 38e702cc79b3353ae31ff171336fd4548520b2b4

        $batches = Batch::latest()->get();
        $products = Product::with('batch')->latest()->get();

        return view('dashboard', compact(
            'logs',
            'totalValid',
            'totalFailed',
            'akurasi',
            'lastUid',
            'chartRows',
            'batches',
            'products'
        ));
    }

    public function barcodeGenerator(): View
    {
        $batches = Batch::withCount('products')->latest()->get();
        $products = Product::with('batch')->latest()->get();
        $recentValidLogs = ScanLog::with(['batch', 'product'])
            ->where('status_scan', 'VALID')
            ->latest('waktu_scan')
            ->limit(5)
            ->get();

        return view('barcode.index', compact('batches', 'products', 'recentValidLogs'));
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
                'nama_produk' => $log->product->nama_produk ?? 'Umum / Non-Master',
                'tipe_kode' => $log->tipe_kode,
                'rpm' => number_format($log->rpm_saat_scan, 1),
            ]);

<<<<<<< HEAD
        $chartRows = $this->getDailyChartRows();
=======
            $chartRows = ScanLog::select(
                DB::raw("strftime('%H:00', waktu_scan) as jam"),
                DB::raw("SUM(CASE WHEN status_scan = 'VALID' THEN 1 ELSE 0 END) as valid_count"),
                DB::raw("SUM(CASE WHEN status_scan = 'FAILED' THEN 1 ELSE 0 END) as failed_count")
            )
            ->whereDate('waktu_scan', today())
            ->groupBy('jam')
            ->orderBy('jam')
            ->get();
>>>>>>> 38e702cc79b3353ae31ff171336fd4548520b2b4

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
        ScanLog::truncate();

        return response()->json(['status' => 'ok']);
    }

    public function storeBatch(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'batch_code' => 'required|string|max:30|unique:batches,batch_code',
            'nama_batch' => 'required|string|max:100',
            'target_jumlah' => 'required|integer|min:1',
        ]);

        Batch::create($data + ['status' => 'AKTIF']);

        return back()->with('success', 'Batch produksi baru berhasil ditambahkan.');
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'product_code' => 'required|string|max:30|unique:products,product_code',
            'nama_produk' => 'required|string|max:100',
            'berat_gram' => 'required|integer|min:0',
        ]);

        Product::create($data);

        return back()->with('success', 'Master produk berhasil ditambahkan.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = ScanLog::with(['batch', 'product'])
            ->where('status_scan', 'VALID')
            ->latest('waktu_scan');

        $this->applyLogFilters($query, $request);

        $rows = $query->get();
        $filename = 'laporan_traceability_conveyor_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($rows): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['No', 'Waktu Scan', 'UID Barcode', 'Kode Batch', 'Nama Produk', 'Tipe Kode', 'RPM Aktual', 'Status']);

            foreach ($rows as $index => $row) {
                fputcsv($file, [
                    $index + 1,
                    $row->waktu_scan?->format('Y-m-d H:i:s'),
                    $row->uid_barcode,
                    $row->batch->batch_code ?? '-',
                    $row->product->nama_produk ?? 'Umum / Non-Master',
                    $row->tipe_kode,
                    $row->rpm_saat_scan,
                    $row->status_scan,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPdf(Request $request): Response
    {
        $query = ScanLog::with(['batch', 'product'])->latest('waktu_scan');

        $exportAll = $request->boolean('all');
        $filterParts = [];

        if (!$exportAll) {
            $this->applyLogFilters($query, $request);

            if ($request->filled('batch_id')) {
                $batchCode = Batch::whereKey($request->batch_id)->value('batch_code');
                if ($batchCode) {
                    $filterParts[] = 'Batch: ' . $batchCode;
                }
            }

            if ($request->filled('search')) {
                $filterParts[] = 'Pencarian: "' . trim((string) $request->search) . '"';
            }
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
        $keteranganFilter = count($filterParts) > 0
            ? implode(' | ', $filterParts)
            : 'Seluruh Riwayat Pemindaian';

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
                    ->orWhereHas('product', fn (Builder $productQuery): Builder => $productQuery->where('nama_produk', 'like', "%{$search}%"))
                    ->orWhereHas('batch', fn (Builder $batchQuery): Builder => $batchQuery->where('batch_code', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('batch_id')) {
            $query->where('batch_id', $request->batch_id);
        }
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
            ->get();
    }
}
