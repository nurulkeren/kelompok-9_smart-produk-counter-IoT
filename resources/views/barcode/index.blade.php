@extends('layouts.app')

@section('title', 'Generator Barcode — Smart Conveyor Control & Traceability')

@push('head')
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
@endpush

@section('content')
  @php
    $hasMasterData = $batches->isNotEmpty() && $products->isNotEmpty();
  @endphp

  <div class="space-y-6">

    <!-- A. HEADER GENERATOR -->
    <section class="no-print bg-[#0f172a] border border-slate-800/90 rounded-2xl p-5 sm:p-6 shadow-lg shadow-black/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div class="space-y-1.5">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-400">
          <a href="{{ route('dashboard') }}" class="hover:text-sky-400 transition">Dashboard</a>
          <span>/</span>
          <span class="text-sky-400 font-medium">Generator Barcode</span>
        </nav>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white">GENERATOR BARCODE &amp; QR CODE</h1>
        <p class="text-xs sm:text-sm text-slate-400 max-w-2xl">
          Buat dan cetak identitas barcode produk untuk kebutuhan traceability pada sistem Smart Conveyor.
        </p>
      </div>

      <a href="{{ route('dashboard') }}"
         class="shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-slate-200 transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        <span>Kembali ke Dashboard</span>
      </a>
    </section>

    @if(!$hasMasterData)
      <div class="no-print p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-200 text-xs sm:text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <p class="font-semibold text-amber-300">Data Master Batch atau Produk belum tersedia di database.</p>
          <p class="text-amber-200/80 mt-0.5">Tambahkan Batch Produksi dan Master Produk terlebih dahulu di halaman Dashboard agar dapat membuat label barcode.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="shrink-0 px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition text-center">
          Isi Master Data di Dashboard
        </a>
      </div>
    @endif

    <!-- B. FORM IDENTITAS PRODUK & C. PREVIEW BARCODE -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

      <!-- B. Form Identitas Produk -->
      <div class="no-print lg:col-span-5 bg-[#0f172a] border border-slate-800/90 rounded-2xl p-5 sm:p-6 shadow-lg shadow-black/20 space-y-5">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h2 class="text-sm font-bold text-white uppercase tracking-wider">Pengaturan Identitas Produk</h2>
            <p class="text-xs text-slate-400 mt-0.5">Pilih batch, produk, dan nomor seri untuk menyusun UID label</p>
          </div>
          <span class="px-2.5 py-1 rounded-lg bg-sky-500/10 text-sky-400 border border-sky-500/25 text-[10px] font-mono font-semibold">
            CODE128 + QR
          </span>
        </div>

        <div class="space-y-4">
          <div>
            <label for="gen-batch" class="block text-xs font-semibold text-slate-300 mb-1.5">Batch Produksi</label>
            <select id="gen-batch"
                    @disabled($batches->isEmpty())
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs sm:text-sm text-white focus:outline-none focus:border-sky-500 disabled:opacity-50">
              @forelse($batches as $b)
                <option value="{{ $b->batch_code }}"
                        data-id="{{ $b->id }}"
                        data-nama="{{ $b->nama_batch }}"
                        data-target="{{ $b->target_jumlah }}"
                        data-status="{{ $b->status }}">
                  {{ $b->batch_code }} &mdash; {{ $b->nama_batch }}
                </option>
              @empty
                <option value="">Belum ada data batch di database</option>
              @endforelse
            </select>
          </div>

          <div>
            <label for="gen-prod" class="block text-xs font-semibold text-slate-300 mb-1.5">Master Produk</label>
            <select id="gen-prod"
                    @disabled($products->isEmpty())
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs sm:text-sm text-white focus:outline-none focus:border-sky-500 disabled:opacity-50">
              @forelse($products as $p)
                <option value="{{ $p->product_code }}"
                        data-batch-code="{{ $p->batch->batch_code ?? '-' }}"
                        data-batch-name="{{ $p->batch->nama_batch ?? '-' }}"
                        data-nama="{{ $p->nama_produk }}"
                        data-berat="{{ $p->berat_gram }}">
                  {{ $p->product_code }} &mdash; {{ $p->nama_produk }}
                </option>
              @empty
                <option value="">Belum ada data produk di database</option>
              @endforelse
            </select>
          </div>

          <div>
            <label for="gen-seq" class="block text-xs font-semibold text-slate-300 mb-1.5">Nomor Seri</label>
            <input id="gen-seq" type="text" value="0001" maxlength="30" placeholder="Contoh: 0001"
                   @disabled(!$hasMasterData)
                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 font-mono text-sm text-white placeholder:text-slate-500 focus:outline-none focus:border-sky-500 disabled:opacity-50">
            <p class="text-[11px] text-slate-400 mt-1.5">
              Pola UID: <code class="font-mono text-sky-400">KODE_BATCH-KODE_PRODUK-NOMOR_SERI</code>
            </p>
          </div>
        </div>

        <!-- Informasi Produk Terpilih -->
        <div class="rounded-xl bg-[#090d16]/80 border border-slate-800/90 p-4 space-y-2.5">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Detail Produk Terpilih</p>
          <div class="grid grid-cols-2 gap-3 text-xs">
            <div>
              <span class="text-slate-500 block text-[11px]">Kode Produk</span>
              <span id="info-product-code" class="font-mono font-semibold text-white">-</span>
            </div>
            <div>
              <span class="text-slate-500 block text-[11px]">Berat Produk</span>
              <span id="info-product-weight" class="font-mono font-semibold text-sky-400">-</span>
            </div>
            <div class="col-span-2">
              <span class="text-slate-500 block text-[11px]">Nama Produk</span>
              <span id="info-product-name" class="font-medium text-slate-200">-</span>
            </div>
            <div class="col-span-2">
              <span class="text-slate-500 block text-[11px]">Batch Terkait Produk</span>
              <span id="info-product-batch" class="font-mono text-slate-300">-</span>
            </div>
          </div>
        </div>

        <!-- D. Tombol Aksi -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-1">
          <button type="button" id="btn-generate" onclick="generateLabel()" @disabled(!$hasMasterData)
                  class="px-4 py-2.5 rounded-xl bg-sky-500 hover:bg-sky-400 disabled:opacity-50 disabled:cursor-not-allowed text-slate-950 font-bold text-xs uppercase tracking-wider transition cursor-pointer">
            Generate
          </button>
          <button type="button" id="btn-print" onclick="cetakLabel()" @disabled(!$hasMasterData)
                  class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 disabled:opacity-50 disabled:cursor-not-allowed text-slate-950 font-bold text-xs uppercase tracking-wider transition cursor-pointer">
            Cetak Label
          </button>
          <button type="button" id="btn-reset" onclick="resetBarcodeForm()" @disabled(!$hasMasterData)
                  class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 disabled:opacity-50 disabled:cursor-not-allowed border border-slate-700 text-slate-200 font-semibold text-xs uppercase tracking-wider transition cursor-pointer">
            Reset Form
          </button>
        </div>
      </div>

      <!-- C. Preview Barcode (Area Industrial Label + Print Area) -->
      <div id="print-label-section" class="lg:col-span-7 bg-[#0f172a] border border-slate-800/90 rounded-2xl p-5 sm:p-6 shadow-lg shadow-black/20 space-y-4">
        <div class="no-print flex items-center justify-between gap-3">
          <div>
            <h2 class="text-sm font-bold text-white uppercase tracking-wider">Preview Label Industri</h2>
            <p class="text-xs text-slate-400 mt-0.5">QR Code dan Barcode 1D (CODE128) membawa UID yang identik</p>
          </div>
          <span class="px-2.5 py-1 rounded-md bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 text-[10px] font-bold uppercase tracking-wider">
            Siap Cetak
          </span>
        </div>

        <!-- Industrial Label Surface (White High Contrast for Scanner & Thermal Print) -->
        <div id="industrial-label" class="bg-white text-slate-950 rounded-2xl border-2 border-slate-900 p-5 sm:p-6 shadow-inner">
          <!-- Label Header -->
          <div class="flex items-start justify-between gap-3 pb-3 border-b-2 border-slate-900">
            <div>
              <p class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Smart Conveyor Traceability Label</p>
              <p id="preview-product-name" class="text-base sm:text-lg font-extrabold text-slate-950 mt-0.5">
                {{ $hasMasterData ? $products->first()->nama_produk : 'Belum Ada Produk' }}
              </p>
            </div>
            <span class="shrink-0 px-2.5 py-1 rounded bg-slate-950 text-white text-[10px] font-mono font-bold uppercase">
              KEL 9 IOT
            </span>
          </div>

          <!-- Label Body: QR + Metadata -->
          <div class="py-4 flex flex-col sm:flex-row items-center gap-5 border-b border-dashed border-slate-400">
            <div class="shrink-0 p-2.5 bg-white border-2 border-slate-900 rounded-xl flex items-center justify-center min-w-[132px] min-h-[132px]">
              <div id="qr-preview"></div>
            </div>

            <div class="flex-1 w-full space-y-3 min-w-0">
              <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">UID Barcode</p>
                <p id="uid-preview-text" class="font-mono font-bold text-base sm:text-lg text-slate-950 break-all mt-0.5">-</p>
              </div>

              <div class="grid grid-cols-2 gap-3 pt-1">
                <div class="rounded-lg bg-slate-100 border border-slate-300 px-3 py-2">
                  <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Kode Batch</p>
                  <p id="preview-batch-code" class="font-mono font-bold text-xs sm:text-sm text-slate-900 mt-0.5">-</p>
                </div>
                <div class="rounded-lg bg-slate-100 border border-slate-300 px-3 py-2">
                  <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Kode Produk</p>
                  <p id="preview-product-code" class="font-mono font-bold text-xs sm:text-sm text-slate-900 mt-0.5">-</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Label Footer: Barcode 1D CODE128 -->
          <div class="pt-4 flex flex-col items-center justify-center">
            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-500 mb-1.5">Barcode 1D (CODE128)</p>
            <div class="w-full flex justify-center overflow-hidden">
              <svg id="barcode-1d-preview" class="max-w-full h-16"></svg>
            </div>
            <p id="barcode-1d-caption" class="font-mono text-xs font-semibold text-slate-800 mt-1 tracking-wider">-</p>
          </div>
        </div>

        <p class="no-print text-[11px] text-slate-400 leading-relaxed">
          Tips pemindaian: Cetak label pada kertas putih bersih, lalu tempelkan di sisi atas barang agar berada tepat di zona fokus kamera Raspberry Pi.
        </p>
      </div>
    </section>

    <!-- E. INFORMASI TAMBAHAN (RIWAYAT SCAN VALID TERBARU DARI DATABASE YANG ADA) -->
    @if($recentValidLogs->isNotEmpty())
      <section class="no-print bg-[#0f172a] border border-slate-800/90 rounded-2xl overflow-hidden shadow-lg shadow-black/20">
        <div class="p-5 border-b border-slate-800/80 flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-sm font-bold text-white uppercase tracking-wider">Referensi UID Terpindai Terbaru</h2>
            <p class="text-xs text-slate-400 mt-0.5">5 pemindaian valid terakhir yang tercatat pada sistem traceability</p>
          </div>
          <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-sky-400 hover:text-sky-300 transition">
            Lihat Semua Audit di Dashboard &rarr;
          </a>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="bg-slate-900/90 text-slate-400 text-[11px] font-bold uppercase tracking-wider border-b border-slate-800">
                <th class="py-3 px-5">Waktu Scan</th>
                <th class="py-3 px-5">UID Barcode</th>
                <th class="py-3 px-5">Kode Batch</th>
                <th class="py-3 px-5">Nama Produk</th>
                <th class="py-3 px-5">Format</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/70">
              @foreach($recentValidLogs as $log)
                <tr class="hover:bg-slate-800/40 transition-colors">
                  <td class="py-3 px-5 font-mono text-slate-400 whitespace-nowrap">{{ $log->waktu_scan?->format('d M Y, H:i:s') }}</td>
                  <td class="py-3 px-5 font-mono font-bold text-white whitespace-nowrap">{{ $log->uid_barcode }}</td>
                  <td class="py-3 px-5 font-mono text-slate-300">{{ $log->batch->batch_code ?? '-' }}</td>
                  <td class="py-3 px-5 text-slate-200">{{ $log->product->nama_produk ?? 'Umum / Non-Master' }}</td>
                  <td class="py-3 px-5 font-mono text-slate-400">{{ $log->tipe_kode }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </section>
    @endif

  </div>
@endsection

@push('scripts')
  <script>
    window.BARCODE_GENERATOR_CONFIG = {
      hasMasterData: @json($hasMasterData),
    };
  </script>
  <script src="{{ asset('js/barcode.js') }}"></script>
@endpush
