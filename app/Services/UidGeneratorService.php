<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\GeneratedQr;
use App\Models\IssuedUid;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class UidGeneratorService
{
    public static function currentBatchCode(): string
    {
        return 'BCH' . now()->format('ym');
    }

    public static function formatProductCode(int $productNumber): string
    {
        return 'PRD' . str_pad((string) $productNumber, 2, '0', STR_PAD_LEFT);
    }

    public static function formatSerialCode(int $serialNumber): string
    {
        return str_pad((string) $serialNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Resolve batch_id and product_id from a scanned UID (KODE_BATCH-KODE_PRODUK-NOMOR_SERI).
     *
     * @return array{batch_id: int|null, product_id: int|null}
     */
    public static function resolveScanBatchAndProduct(string $uid): array
    {
        $parts = explode('-', trim($uid));
        $batchId = null;
        $productId = null;

        if (count($parts) >= 2) {
            $batchCode = strtoupper(trim($parts[0]));
            $productCode = strtoupper(trim($parts[1]));

            $batch = Batch::where('batch_code', $batchCode)->first();
            $product = $batch
                ? Product::where('batch_id', $batch->id)->where('product_code', $productCode)->first()
                : Product::where('product_code', $productCode)->first();

            $batchId = $batch?->id;
            $productId = $product?->id;
        }

        if (!$batchId) {
            $batchId = Batch::where('status', 'AKTIF')->latest()->value('id');
        }

        return [
            'batch_id' => $batchId,
            'product_id' => $productId,
        ];
    }

    public function previewNextProductCode(Batch $batch): string
    {
        return self::formatProductCode($this->resolveHighestProductNumber($batch) + 1);
    }

    public function createCurrentMonthBatch(int $targetJumlah = 100): Batch
    {
        $batchCode = self::currentBatchCode();

        return DB::transaction(function () use ($batchCode, $targetJumlah): Batch {
            if (Batch::where('batch_code', $batchCode)->exists()) {
                throw ValidationException::withMessages([
                    'batch_code' => "Batch {$batchCode} untuk periode bulan ini sudah terdaftar.",
                ]);
            }

            return Batch::create([
                'batch_code' => $batchCode,
                'last_product_number' => 0,
                'target_jumlah' => $targetJumlah,
                'status' => 'AKTIF',
            ]);
        }, 5);
    }

    public function createNextProductForBatch(int $batchId): Product
    {
        return DB::transaction(function () use ($batchId): Product {
            $batch = Batch::whereKey($batchId)->lockForUpdate()->firstOrFail();

            return $this->allocateNextProduct($batch);
        }, 5);
    }

    /**
     * Generate sequential QR/UID records across product codes (max 10 serials per product).
     *
     * @return Collection<int, GeneratedQr>
     */
    public function generateBatchQrs(int $batchId, ?int $productId, int $quantity): Collection
    {
        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'jumlah' => 'Jumlah barang harus minimal 1.',
            ]);
        }

        return DB::transaction(function () use ($batchId, $productId, $quantity): Collection {
            $batch = Batch::whereKey($batchId)->lockForUpdate()->firstOrFail();

            $existingProducts = Product::where('batch_id', $batch->id)
                ->orderBy('product_number')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $candidateProducts = $this->buildCandidateQueue($batch, $existingProducts, $productId);
            $created = collect();
            $remaining = $quantity;

            while ($remaining > 0) {
                /** @var Product|null $product */
                $product = $candidateProducts->shift();
                if ($product === null) {
                    $product = $this->allocateNextProduct($batch);
                }

                $currentSerial = $this->resolveCurrentSerial($batch, $product);
                $available = max(0, Product::MAX_SERIAL_PER_PRODUCT - $currentSerial);

                if ($available === 0) {
                    continue;
                }

                $take = min($remaining, $available);

                for ($offset = 1; $offset <= $take; $offset++) {
                    $serialNumber = $currentSerial + $offset;
                    $serialCode = self::formatSerialCode($serialNumber);
                    $uid = "{$batch->batch_code}-{$product->product_code}-{$serialCode}";

                    if (
                        IssuedUid::where('uid', $uid)->exists()
                        || GeneratedQr::where('uid', $uid)->exists()
                    ) {
                        throw new RuntimeException("Duplikasi UID terdeteksi saat pembuatan {$uid}.");
                    }

                    IssuedUid::create([
                        'batch_code' => $batch->batch_code,
                        'product_code' => $product->product_code,
                        'product_number' => (int) $product->product_number,
                        'serial_number' => $serialNumber,
                        'uid' => $uid,
                        'created_at' => now(),
                    ]);

                    $qr = GeneratedQr::create([
                        'batch_id' => $batch->id,
                        'product_id' => $product->id,
                        'batch_code' => $batch->batch_code,
                        'product_code' => $product->product_code,
                        'serial_number' => $serialNumber,
                        'serial_code' => $serialCode,
                        'uid' => $uid,
                    ]);

                    $created->push($qr);
                }

                $product->last_serial_number = $currentSerial + $take;
                $product->save();

                $remaining -= $take;
            }

            return $created;
        }, 5);
    }

    /**
     * @param  Collection<int, Product>  $existingProducts
     * @return Collection<int, Product>
     */
    private function buildCandidateQueue(Batch $batch, Collection $existingProducts, ?int $productId): Collection
    {
        if ($productId === null) {
            return $existingProducts->values();
        }

        $selected = $existingProducts->firstWhere('id', $productId);
        if (!$selected) {
            throw ValidationException::withMessages([
                'product_id' => 'Kode produk yang dipilih tidak ditemukan pada batch ' . $batch->batch_code . '.',
            ]);
        }

        return $existingProducts
            ->filter(function (Product $item) use ($selected): bool {
                if ($item->id === $selected->id) {
                    return true;
                }

                return (int) $item->product_number > (int) $selected->product_number;
            })
            ->values();
    }

    private function allocateNextProduct(Batch $batch): Product
    {
        $nextNumber = $this->resolveHighestProductNumber($batch) + 1;
        $productCode = self::formatProductCode($nextNumber);

        while (
            Product::where('batch_id', $batch->id)->where('product_code', $productCode)->exists()
            || IssuedUid::where('batch_code', $batch->batch_code)->where('product_code', $productCode)->exists()
        ) {
            $nextNumber++;
            $productCode = self::formatProductCode($nextNumber);
        }

        $batch->last_product_number = max((int) $batch->last_product_number, $nextNumber);
        $batch->save();

        return Product::create([
            'batch_id' => $batch->id,
            'product_code' => $productCode,
            'product_number' => $nextNumber,
            'last_serial_number' => 0,
        ]);
    }

    private function resolveHighestProductNumber(Batch $batch): int
    {
        $maxProductNum = (int) Product::where('batch_id', $batch->id)->max('product_number');
        $maxIssuedNum = (int) IssuedUid::where('batch_code', $batch->batch_code)->max('product_number');

        return max((int) $batch->last_product_number, $maxProductNum, $maxIssuedNum);
    }

    private function resolveCurrentSerial(Batch $batch, Product $product): int
    {
        $maxQrSerial = (int) GeneratedQr::where('product_id', $product->id)->max('serial_number');
        $maxIssuedSerial = (int) IssuedUid::where('batch_code', $batch->batch_code)
            ->where('product_code', $product->product_code)
            ->max('serial_number');

        return max((int) $product->last_serial_number, $maxQrSerial, $maxIssuedSerial);
    }
}
