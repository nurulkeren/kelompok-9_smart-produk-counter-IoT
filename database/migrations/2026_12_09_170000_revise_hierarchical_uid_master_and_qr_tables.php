<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->unsignedInteger('last_product_number')->default(0)->after('batch_code');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('product_number')->default(0)->after('product_code');
            $table->unsignedInteger('last_serial_number')->default(0)->after('product_number');
        });

        // Backfill existing batches & products without deleting any existing data
        $batches = DB::table('batches')->orderBy('id')->get();
        foreach ($batches as $batch) {
            $products = DB::table('products')
                ->where('batch_id', $batch->id)
                ->orderBy('id')
                ->get();

            $usedNumbers = [];
            $maxNumber = 0;

            foreach ($products as $product) {
                $num = 0;
                if (preg_match('/^PRD0*(\d+)$/i', (string) $product->product_code, $matches)) {
                    $num = (int) $matches[1];
                }
                if ($num <= 0 || in_array($num, $usedNumbers, true)) {
                    $num = $maxNumber + 1;
                }
                $usedNumbers[] = $num;
                $maxNumber = max($maxNumber, $num);

                DB::table('products')
                    ->where('id', $product->id)
                    ->update(['product_number' => $num]);
            }

            DB::table('batches')
                ->where('id', $batch->id)
                ->update(['last_product_number' => $maxNumber]);
        }

        // Replace global unique on product_code with per-batch unique constraints
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['product_code']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unique(['batch_id', 'product_code'], 'products_batch_product_unique');
            $table->unique(['batch_id', 'product_number'], 'products_batch_product_number_unique');
        });

        // Remove Nama Batch, Nama Produk, Berat Produk columns safely
        if (Schema::hasColumn('batches', 'nama_batch')) {
            Schema::table('batches', function (Blueprint $table) {
                $table->dropColumn('nama_batch');
            });
        }

        $productColumnsToDrop = array_values(array_filter(
            ['nama_produk', 'berat_gram'],
            fn (string $col): bool => Schema::hasColumn('products', $col)
        ));
        if (count($productColumnsToDrop) > 0) {
            Schema::table('products', function (Blueprint $table) use ($productColumnsToDrop) {
                $table->dropColumn($productColumnsToDrop);
            });
        }

        Schema::create('generated_qrs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('batches')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('batch_code', 30);
            $table->string('product_code', 30);
            $table->unsignedSmallInteger('serial_number');
            $table->string('serial_code', 10);
            $table->string('uid', 100)->unique();
            $table->timestamps();

            $table->unique(['batch_code', 'product_code', 'serial_number'], 'generated_qrs_combo_unique');
            $table->unique(['batch_id', 'product_id', 'serial_number'], 'generated_qrs_ids_serial_unique');
        });

        Schema::create('issued_uids', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code', 30);
            $table->string('product_code', 30);
            $table->unsignedInteger('product_number');
            $table->unsignedSmallInteger('serial_number');
            $table->string('uid', 100)->unique();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['batch_code', 'product_code', 'serial_number'], 'issued_uids_combo_unique');
            $table->index(['batch_code', 'product_number'], 'issued_uids_batch_prod_num_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issued_uids');
        Schema::dropIfExists('generated_qrs');

        Schema::table('products', function (Blueprint $table) {
            $table->string('nama_produk', 100)->default('');
            $table->integer('berat_gram')->default(0);
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->string('nama_batch', 100)->default('');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique('products_batch_product_unique');
            $table->dropUnique('products_batch_product_number_unique');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unique('product_code');
            $table->dropColumn(['product_number', 'last_serial_number']);
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn('last_product_number');
        });
    }
};
