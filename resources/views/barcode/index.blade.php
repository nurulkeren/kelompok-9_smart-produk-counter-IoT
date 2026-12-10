@extends('layouts.app')

@section('title', 'Generator Barcode — Smart Conveyor Control & Traceability')

@push('head')
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
@endpush

@section('content')
  @php
    $hasBatches = $batches->isNotEmpty();
    $batchesPayload = $batches->map(fn ($b) => [
        'id' => $b->id,
        'batch_code' => $b->batch_code,
        'products' => $b->products->map(fn ($p) => [
            'id' => $p->id,
            'product_code' => $p->product_code,
            'product_number' => (int) $p->product_number,
            'last_serial_number' => (int) $p->last_serial_number,
            'remaining' => $p->remainingQuota(),
        ])->values(),
    ])->values();
  @endphp

  <div class="space-y-4">

    @if(session('success'))
      <div class="no-print flex items-center justify-between gap-3 p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm">
        <span>{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white text-xs font-semibold cursor-pointer">Tutup</button>
      </div>
    @endif

    @if($errors->any())
      <div class="no-print p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm space-y-1">
        <div class="flex items-center justify-between">
          <span class="font-semibold">Gagal memproses permintaan:</span>
          <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-rose-400 hover:text-white text-xs font-semibold cursor-pointer">Tutup</button>
        </div>
        <ul class="list-disc list-inside text-xs text-rose-200/90 space-y-0.5">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <!-- A. HEADER GENERATOR -->
    <section class="no-print bg-[#0f172a] border border-slate-800/90 rounded-2xl p-3.5 sm:p-5 shadow-lg shadow-black/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
      <div class="space-y-1">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-400">
          <a href="{{ route('dashboard') }}" class="hover:text-sky-400 transition">Dashboard</a>
          <span>/</span>
          <span class="text-sky-400 font-medium">Generator Barcode</span>
        </nav>
        <h1 class="text-lg sm:text-2xl font-bold tracking-tight text-white">GENERATOR BARCODE &amp; QR CODE</h1>
        <p class="text-xs sm:text-sm text-slate-400 max-w-2xl">
          Sistem otomatis membagi nomor seri (<span class="font-mono text-sky-300">0001–0010</span>) per kode produk dan beralih ke kode produk berikutnya saat kuota terpenuhi.
        </p>
      </div>

      <a href="{{ route('dashboard') }}"
         class="w-full sm:w-auto shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-slate-200 transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        <span>Kembali ke Dashboard</span>
      </a>
    </section>

    @if(!$hasBatches)
      <div class="no-print p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-200 text-xs sm:text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <p class="font-semibold text-amber-300">Data Master Batch belum tersedia di database.</p>
          <p class="text-amber-200/80 mt-0.5">Buat Batch Produksi terlebih dahulu di halaman Dashboard agar dapat menghasilkan QR dan Barcode.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="shrink-0 px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition text-center">
          Buat Batch di Dashboard
        </a>
      </div>
    @endif

    <!-- B. FORM GENERATOR QR & C. PREVIEW LABEL -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

      <!-- B. Form Generator QR -->
      <div class="no-print lg:col-span-5 bg-[#0f172a] border border-slate-800/90 rounded-2xl p-4 sm:p-5 shadow-lg shadow-black/20 space-y-4">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h2 class="text-sm font-bold text-white uppercase tracking-wider">Pengaturan Pembuatan QR</h2>
            <p class="text-xs text-slate-400 mt-0.5">Pilih batch, kode produk awal, dan jumlah QR yang akan diterbitkan</p>
          </div>
          <span class="px-2.5 py-1 rounded-lg bg-sky-500/10 text-sky-400 border border-sky-500/25 text-[10px] font-mono font-semibold">
            CODE128 + QR
          </span>
        </div>

        <div id="generator-feedback" class="hidden p-3 rounded-xl text-xs font-medium"></div>

        <form id="qr-generate-form" action="{{ route('barcode.generate') }}" method="POST" class="space-y-3.5">
          @csrf
          <div>
            <label for="gen-batch" class="block text-xs font-semibold text-slate-300 mb-1.5">Batch Produksi</label>
            <select id="gen-batch" name="batch_id"
                    @disabled(!$hasBatches)
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 font-mono text-xs sm:text-sm text-white focus:outline-none focus:border-sky-500 disabled:opacity-50">
              @forelse($batches as $b)
                <option value="{{ $b->id }}" data-batch-code="{{ $b->batch_code }}">
                  {{ $b->batch_code }} ({{ $b->products->count() }} Kode Produk)
                </option>
              @empty
                <option value="">Belum ada data batch</option>
              @endforelse
            </select>
          </div>

          <div>
            <label for="gen-prod" class="block text-xs font-semibold text-slate-300 mb-1.5">Kode Produk</label>
            <select id="gen-prod" name="product_id"
                    @disabled(!$hasBatches)
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 font-mono text-xs sm:text-sm text-white focus:outline-none focus:border-sky-500 disabled:opacity-50">
              @forelse($products as $p)
                <option value="{{ $p->id }}"
                        data-batch-id="{{ $p->batch_id }}"
                        data-product-code="{{ $p->product_code }}"
                        data-remaining="{{ $p->remainingQuota() }}">
                  {{ $p->product_code }} &mdash; Sisa {{ $p->remainingQuota() }}/10
                </option>
              @empty
                <option value="">Otomatis (PRD01)</option>
              @endforelse
            </select>
          </div>

          <div>
            <label for="gen-qty" class="block text-xs font-semibold text-slate-300 mb-1.5">Jumlah Barang (QR)</label>
            <input id="gen-qty" name="jumlah" type="number" value="1" min="1" max="200" required
                   @disabled(!$hasBatches)
                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-900 border border-slate-700 font-mono text-sm text-white placeholder:text-slate-500 focus:outline-none focus:border-sky-500 disabled:opacity-50">
            <p class="text-[11px] text-slate-400 mt-1.5">
              Format UID: <code class="font-mono text-sky-400">KODE_BATCH-KODE_PRODUK-NOMOR_SERI</code> (maks. 10 nomor seri per kode produk, otomatis lanjut ke PRD berikutnya).
            </p>
          </div>

          <div class="rounded-xl bg-[#090d16]/80 border border-slate-800/90 p-3.5 space-y-2">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Ringkasan Target Penomoran</p>
            <div class="grid grid-cols-3 gap-2.5 text-xs">
              <div>
                <span class="text-slate-500 block text-[11px]">Kode Batch</span>
                <span id="info-batch-code" class="font-mono font-semibold text-white">-</span>
              </div>
              <div>
                <span class="text-slate-500 block text-[11px]">Kode Produk</span>
                <span id="info-product-code" class="font-mono font-semibold text-sky-400">-</span>
              </div>
              <div>
                <span class="text-slate-500 block text-[11px]">Sisa Kuota</span>
                <span id="info-product-quota" class="font-mono font-semibold text-emerald-400">-</span>
              </div>
            </div>
          </div>

          <!-- D. Tombol Aksi -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
            <button type="submit" id="btn-generate" @disabled(!$hasBatches)
                    class="px-4 py-2.5 rounded-xl bg-sky-500 hover:bg-sky-400 disabled:opacity-50 disabled:cursor-not-allowed text-slate-950 font-bold text-xs uppercase tracking-wider transition cursor-pointer">
              Generate &amp; Simpan QR
            </button>
            <button type="button" id="btn-print" onclick="cetakLabel()"
                    class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs uppercase tracking-wider transition cursor-pointer">
              Cetak Label
            </button>
          </div>
        </form>
      </div>

      <!-- C. Preview Label & Area Cetak -->
      <div id="print-label-section" class="lg:col-span-7 bg-[#0f172a] border border-slate-800/90 rounded-2xl p-4 sm:p-5 shadow-lg shadow-black/20 space-y-4">
        <div class="no-print flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-sm font-bold text-white uppercase tracking-wider">Preview &amp; Area Cetak Label</h2>
            <p class="text-xs text-slate-400 mt-0.5">QR Code dan Barcode 1D (CODE128) menyimpan UID yang sama persis</p>
          </div>
          <span id="preview-count-badge" class="px-2.5 py-1 rounded-md bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 text-[10px] font-bold uppercase tracking-wider">
            Siap Cetak
          </span>
        </div>

        <div id="labels-empty-state" class="no-print rounded-xl border border-dashed border-slate-700 bg-slate-950/60 p-8 text-center space-y-2">
          <p class="text-sm font-semibold text-slate-300">Belum ada label yang ditampilkan</p>
          <p class="text-xs text-slate-400">Klik <strong>Generate &amp; Simpan QR</strong> untuk menerbitkan UID baru, atau pilih <strong>Preview / Cetak Ulang</strong> dari daftar QR tersimpan di bawah.</p>
        </div>

        <div id="labels-preview-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-4"></div>

        <p class="no-print text-[11px] text-slate-400 leading-relaxed">
          Tips: Gunakan tombol <strong>Cetak Ulang</strong> pada daftar QR tersimpan di bawah untuk mencetak label lama tanpa membuat UID baru.
        </p>
      </div>
    </section>

    <!-- E. DAFTAR QR TERSIMPAN DI DATABASE (CETAK ULANG TANPA DUPLIKASI) -->
    <section class="no-print bg-[#0f172a] border border-slate-800/90 rounded-2xl overflow-hidden shadow-lg shadow-black/20">
      <div class="p-3.5 sm:p-4 border-b border-slate-800/80 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div>
          <h2 class="text-xs sm:text-sm font-bold text-white uppercase tracking-wider">Daftar QR Tersimpan (Cetak Ulang)</h2>
          <p class="text-[11px] sm:text-xs text-slate-400 mt-0.5">Seluruh UID yang diterbitkan tersimpan permanen di database dan dapat dicetak ulang kapan saja</p>
        </div>

        <form method="GET" action="{{ route('barcode.index') }}" class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full xl:w-auto">
          <input type="text" name="search_uid" value="{{ request('search_uid') }}" placeholder="Cari UID..."
                 class="col-span-2 sm:w-44 px-3 py-2 sm:py-1.5 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white placeholder:text-slate-500 focus:outline-none focus:border-sky-500">
          <select name="batch_id" class="px-3 py-2 sm:py-1.5 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-sky-500">
            <option value="">Semua Batch</option>
            @foreach($batches as $b)
              <option value="{{ $b->id }}" {{ request('batch_id') == $b->id ? 'selected' : '' }}>{{ $b->batch_code }}</option>
            @endforeach
          </select>
          <button type="submit" class="px-3.5 py-2 sm:py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-white cursor-pointer">
            Filter
          </button>
          @if(request()->filled('search_uid') || request()->filled('batch_id') || request()->filled('product_code'))
            <a href="{{ route('barcode.index') }}" class="col-span-2 sm:col-span-1 text-center px-3 py-2 sm:py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs text-slate-300">
              Reset
            </a>
          @endif
          <button type="button" onclick="muatSemuaHalamanKePreview()"
                  class="col-span-2 sm:col-span-1 px-3.5 py-2 sm:py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-xs font-bold text-white cursor-pointer">
            Preview Semua Halaman Ini
          </button>
        </form>
      </div>

      <!-- Mobile Card View (HP) -->
      <div id="saved-qrs-mobile-list" class="md:hidden divide-y divide-slate-800/70">
        @forelse($savedQrs as $qr)
          <div class="p-3.5 space-y-2.5"
               data-saved-qr="1"
               data-uid="{{ $qr->uid }}"
               data-batch-code="{{ $qr->batch_code }}"
               data-product-code="{{ $qr->product_code }}"
               data-serial-code="{{ $qr->serial_code }}">
            <div class="flex items-start justify-between gap-2">
              <span class="font-mono font-bold text-xs text-white break-all">{{ $qr->uid }}</span>
              <span class="shrink-0 font-mono text-[10px] px-2 py-0.5 rounded bg-sky-500/15 text-sky-300 border border-sky-500/30">{{ $qr->product_code }}</span>
            </div>
            <div class="flex items-center justify-between text-[11px] font-mono text-slate-400">
              <span>{{ $qr->batch_code }} &bull; Seri {{ $qr->serial_code }}</span>
              <span>{{ $qr->created_at?->format('d M Y, H:i') }}</span>
            </div>
            <div class="grid grid-cols-3 gap-2">
              <button type="button"
                      onclick="previewSavedCard(this, false)"
                      class="py-2 px-2 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-[11px] font-semibold text-slate-200 cursor-pointer">
                Preview
              </button>
              <button type="button"
                      onclick="previewSavedCard(this, true)"
                      class="py-2 px-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-[11px] font-bold text-white cursor-pointer">
                Cetak Ulang
              </button>
              <form action="{{ route('barcode.qr.destroy', $qr) }}" method="POST"
                    onsubmit="return confirm('Hapus label {{ $qr->uid }} dari daftar? Nomor seri tetap dikunci dan tidak akan dipakai ulang.');">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="w-full py-2 px-2 rounded-lg bg-rose-500/15 hover:bg-rose-500/30 border border-rose-500/30 text-[11px] font-semibold text-rose-300 cursor-pointer">
                  Hapus
                </button>
              </form>
            </div>
          </div>
        @empty
          <div id="saved-qrs-mobile-empty" class="py-8 px-4 text-center text-slate-500 text-xs">
            Belum ada QR yang diterbitkan dan tersimpan di database.
          </div>
        @endforelse
      </div>

      <!-- Desktop Table View -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-slate-900/90 text-slate-400 text-[11px] font-bold uppercase tracking-wider border-b border-slate-800">
              <th class="py-3 px-4">UID Barcode</th>
              <th class="py-3 px-4">Kode Batch</th>
              <th class="py-3 px-4">Kode Produk</th>
              <th class="py-3 px-4">Nomor Seri</th>
              <th class="py-3 px-4">Waktu Dibuat</th>
              <th class="py-3 px-4 text-right">Aksi Cetak Ulang</th>
            </tr>
          </thead>
          <tbody id="saved-qrs-tbody" class="divide-y divide-slate-800/70">
            @forelse($savedQrs as $qr)
              <tr class="hover:bg-slate-800/40 transition-colors"
                  data-saved-qr="1"
                  data-uid="{{ $qr->uid }}"
                  data-batch-code="{{ $qr->batch_code }}"
                  data-product-code="{{ $qr->product_code }}"
                  data-serial-code="{{ $qr->serial_code }}">
                <td class="py-2.5 px-4 font-mono font-bold text-white whitespace-nowrap">{{ $qr->uid }}</td>
                <td class="py-2.5 px-4 font-mono text-slate-300">{{ $qr->batch_code }}</td>
                <td class="py-2.5 px-4 font-mono text-sky-300">{{ $qr->product_code }}</td>
                <td class="py-2.5 px-4 font-mono text-slate-300">{{ $qr->serial_code }}</td>
                <td class="py-2.5 px-4 font-mono text-slate-400 whitespace-nowrap">{{ $qr->created_at?->format('d M Y, H:i:s') }}</td>
                <td class="py-2.5 px-4 text-right whitespace-nowrap">
                  <div class="inline-flex items-center gap-1.5">
                    <button type="button"
                            onclick="previewSavedRow(this, false)"
                            class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-[11px] font-semibold text-slate-200 cursor-pointer">
                      Preview
                    </button>
                    <button type="button"
                            onclick="previewSavedRow(this, true)"
                            class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-[11px] font-bold text-white cursor-pointer">
                      Cetak Ulang
                    </button>
                    <form action="{{ route('barcode.qr.destroy', $qr) }}" method="POST" class="inline"
                          onsubmit="return confirm('Hapus label {{ $qr->uid }} dari daftar? Nomor seri tetap dikunci dan tidak akan dipakai ulang.');">
                      @csrf
                      @method('DELETE')
                      <button type="submit"
                              class="px-2.5 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/30 border border-rose-500/30 text-[11px] font-semibold text-rose-300 cursor-pointer">
                        Hapus
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr id="saved-qrs-empty-row">
                <td colspan="6" class="py-8 text-center text-slate-500">
                  Belum ada QR yang diterbitkan dan tersimpan di database.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($savedQrs->hasPages())
        <div class="p-4 border-t border-slate-800/80">{{ $savedQrs->links() }}</div>
      @endif
    </section>

    <!-- F. RIWAYAT SCAN VALID TERBARU -->
    @if($recentValidLogs->isNotEmpty())
      <section class="no-print bg-[#0f172a] border border-slate-800/90 rounded-2xl overflow-hidden shadow-lg shadow-black/20">
        <div class="p-4 border-b border-slate-800/80 flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-sm font-bold text-white uppercase tracking-wider">Referensi UID Terpindai Terbaru</h2>
            <p class="text-xs text-slate-400 mt-0.5">5 pemindaian valid terakhir yang tercatat pada sistem traceability</p>
          </div>
          <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-sky-400 hover:text-sky-300 transition">
            Lihat Semua Audit di Dashboard &rarr;
          </a>
        </div>

        <div class="md:hidden divide-y divide-slate-800/70">
          @foreach($recentValidLogs as $log)
            <div class="p-3.5 space-y-1.5 text-xs">
              <div class="flex items-start justify-between gap-2">
                <span class="font-mono font-bold text-white break-all">{{ $log->uid_barcode }}</span>
                <span class="shrink-0 font-mono text-[10px] text-slate-400">{{ $log->tipe_kode }}</span>
              </div>
              <div class="flex items-center justify-between text-[11px] font-mono text-slate-400">
                <span>{{ $log->batch->batch_code ?? '-' }} &bull; {{ $log->product->product_code ?? '-' }}</span>
                <span>{{ $log->waktu_scan?->format('d M Y, H:i') }}</span>
              </div>
            </div>
          @endforeach
        </div>

        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="bg-slate-900/90 text-slate-400 text-[11px] font-bold uppercase tracking-wider border-b border-slate-800">
                <th class="py-3 px-4">Waktu Scan</th>
                <th class="py-3 px-4">UID Barcode</th>
                <th class="py-3 px-4">Kode Batch</th>
                <th class="py-3 px-4">Kode Produk</th>
                <th class="py-3 px-4">Format</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/70">
              @foreach($recentValidLogs as $log)
                <tr class="hover:bg-slate-800/40 transition-colors">
                  <td class="py-2.5 px-4 font-mono text-slate-400 whitespace-nowrap">{{ $log->waktu_scan?->format('d M Y, H:i:s') }}</td>
                  <td class="py-2.5 px-4 font-mono font-bold text-white whitespace-nowrap">{{ $log->uid_barcode }}</td>
                  <td class="py-2.5 px-4 font-mono text-slate-300">{{ $log->batch->batch_code ?? '-' }}</td>
                  <td class="py-2.5 px-4 font-mono text-slate-200">{{ $log->product->product_code ?? '-' }}</td>
                  <td class="py-2.5 px-4 font-mono text-slate-400">{{ $log->tipe_kode }}</td>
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
      hasBatches: @json($hasBatches),
      generateUrl: @json(route('barcode.generate')),
      csrfToken: @json(csrf_token()),
      batches: @json($batchesPayload),
      initialGenerated: @json(session('generated_uids', [])),
    };
  </script>
  <script src="{{ asset('js/barcode.js') }}"></script>
@endpush
