@extends('layouts.app')

@section('title', 'Dashboard Monitoring — Smart Conveyor Control & Traceability')

@push('head')
  <script src="https://unpkg.com/mqtt/dist/mqtt.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush

@section('content')
  <div class="space-y-4">

    @if(session('success'))
      <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm">
        <span>{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-400 hover:text-white text-xs font-semibold cursor-pointer">Tutup</button>
      </div>
    @endif

    @if($errors->any())
      <div class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm space-y-1">
        <div class="flex items-center justify-between">
          <span class="font-semibold">Gagal menyimpan data:</span>
          <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-rose-400 hover:text-white text-xs font-semibold cursor-pointer">Tutup</button>
        </div>
        <ul class="list-disc list-inside text-xs text-rose-200/90 space-y-0.5">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <!-- A. KPI MONITORING CARDS -->
    <section aria-label="KPI Monitoring Conveyor" class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5">
      <div class="bg-[#0f172a] border border-slate-800/90 rounded-2xl p-3 sm:p-4 shadow-lg shadow-black/20 hover:border-slate-700/90 transition min-w-0">
        <div class="flex items-center justify-between gap-1.5">
          <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-400 truncate">Status Conveyor</p>
          <span class="w-2 h-2 shrink-0 rounded-full bg-slate-600" id="status-indicator-dot"></span>
        </div>
        <p id="status-mesin" class="text-xl sm:text-2xl font-bold font-mono mt-1.5 sm:mt-2 text-rose-400">OFF</p>
        <p id="status-detail" class="text-[11px] sm:text-xs text-slate-400 mt-1 truncate">Saklar: OFF &bull; Web: OFF</p>
      </div>

      <div class="bg-[#0f172a] border border-slate-800/90 rounded-2xl p-3 sm:p-4 shadow-lg shadow-black/20 hover:border-slate-700/90 transition min-w-0">
        <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-400 truncate">Kecepatan Sabuk (PID)</p>
        <div class="flex items-baseline gap-1.5 mt-1.5 sm:mt-2">
          <p id="live-rpm" class="text-xl sm:text-2xl font-bold font-mono text-sky-400">0.0</p>
          <span class="text-[11px] sm:text-xs font-semibold text-slate-400">RPM</span>
        </div>
        <p id="pid-detail" class="text-[11px] sm:text-xs text-slate-400 mt-1 font-mono truncate">Target: 100 RPM &bull; PWM: 0</p>
      </div>

      <div class="bg-[#0f172a] border border-slate-800/90 rounded-2xl p-3 sm:p-4 shadow-lg shadow-black/20 hover:border-slate-700/90 transition min-w-0">
        <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-400 truncate">Total Barang Valid</p>
        <div class="flex items-baseline justify-between gap-1.5 mt-1.5 sm:mt-2">
          <p id="live-valid" class="text-xl sm:text-2xl font-bold font-mono text-emerald-400">{{ $totalValid }}</p>
          <span class="hidden sm:inline-block text-xs px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/25 font-medium">Terverifikasi</span>
        </div>
        <p id="last-uid" class="text-[11px] sm:text-xs text-slate-400 mt-1 font-mono truncate">Terakhir: {{ $lastUid }}</p>
      </div>

      <div class="bg-[#0f172a] border border-slate-800/90 rounded-2xl p-3 sm:p-4 shadow-lg shadow-black/20 hover:border-slate-700/90 transition min-w-0">
        <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-slate-400 truncate">Tanpa Barcode</p>
        <div class="flex items-baseline justify-between gap-1.5 mt-1.5 sm:mt-2">
          <p id="live-failed" class="text-xl sm:text-2xl font-bold font-mono text-amber-400">{{ $totalFailed }}</p>
          <span id="alert-badge" class="text-[10px] sm:text-xs px-2 sm:px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/25 font-medium">AMAN</span>
        </div>
        <p id="alert-detail" class="text-[11px] sm:text-xs text-slate-400 mt-1 line-clamp-2 sm:line-clamp-none">Conveyor berhenti otomatis jika objek tanpa barcode</p>
      </div>
    </section>

    <!-- B. LIVE VISION CAMERA & C. KONTROL CONVEYOR -->
    <section aria-label="Kamera Live dan Kontrol Conveyor" class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
      <!-- B. Kolom Kiri: Live Vision Camera -->
      <div class="lg:col-span-6 bg-[#0f172a] border border-slate-800/90 rounded-2xl p-3.5 sm:p-4 shadow-lg shadow-black/20 flex flex-col gap-3">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
          <div class="min-w-0">
            <h2 class="text-xs sm:text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2">
              <span class="w-2 h-2 shrink-0 rounded-full bg-rose-500 animate-ping"></span>
              <span class="truncate">Live Vision Camera (Raspberry Pi)</span>
            </h2>
            <p class="text-[11px] sm:text-xs text-slate-400 mt-0.5">Pantauan langsung area pemindaian objek</p>
          </div>
          <button type="button" onclick="reloadKamera()"
                  class="shrink-0 px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-200 border border-slate-700 transition cursor-pointer">
            Refresh Camera
          </button>
        </div>

        <div class="relative w-full h-48 sm:h-64 bg-slate-950 rounded-xl overflow-hidden border border-slate-800 flex items-center justify-center">
          <img id="live-cam-img"
               src="http://{{ env('MQTT_HOST', '192.168.137.230') }}:5050/stream"
               alt="Live Camera Conveyor"
               onerror="this.classList.add('hidden'); document.getElementById('cam-offline').classList.remove('hidden');"
               class="w-full h-full object-contain">

          <div id="cam-offline" class="hidden text-center p-6 space-y-3">
            <div class="w-12 h-12 rounded-2xl bg-slate-900 border border-slate-800 flex items-center justify-center mx-auto text-slate-500">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
              </svg>
            </div>
            <div>
              <p class="text-sm font-semibold text-slate-200">Kamera Belum Aktif</p>
              <p class="text-xs text-slate-400 mt-1">Aktifkan kamera pemindai lalu klik tombol di bawah untuk menghubungkan.</p>
            </div>
            <button type="button" onclick="reloadKamera()"
                    class="px-4 py-2 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 text-xs font-bold transition cursor-pointer">
              Hubungkan Kamera
            </button>
          </div>
        </div>
      </div>

      <!-- C & D. Kolom Kanan: Kontrol Operasi & Informasi Kontrol PID -->
      <div class="lg:col-span-6 bg-[#0f172a] border border-slate-800/90 rounded-2xl p-3.5 sm:p-4 shadow-lg shadow-black/20 flex flex-col gap-3.5">
        <div class="space-y-3.5">
          <div>
            <h2 class="text-xs sm:text-sm font-bold text-white uppercase tracking-wider">Kendali Operasi &amp; Tuning PID</h2>
            <p class="text-[11px] sm:text-xs text-slate-400 mt-0.5">Kontrol motor konveyor, reset hitungan, dan atur kecepatan sabuk</p>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
            <button type="button" onclick="kirimPerintah('ON')"
                    class="inline-flex items-center justify-center gap-2 px-3 py-3 sm:py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs uppercase tracking-wider transition shadow-sm shadow-emerald-500/20 cursor-pointer">
              Jalankan (ON)
            </button>
            <button type="button" onclick="kirimPerintah('OFF')"
                    class="inline-flex items-center justify-center gap-2 px-3 py-3 sm:py-2.5 rounded-xl bg-rose-500 hover:bg-rose-400 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm shadow-rose-500/20 cursor-pointer">
              Hentikan (OFF)
            </button>
            <button type="button" onclick="resetSemuanya()"
                    class="col-span-2 sm:col-span-1 inline-flex items-center justify-center gap-2 px-3 py-3 sm:py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs uppercase tracking-wider transition shadow-sm shadow-amber-500/20 cursor-pointer">
              Reset Counter &amp; Log
            </button>
          </div>

          <div class="pt-3.5 border-t border-slate-800/80">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
              <div>
                <label for="input-rpm" class="text-xs font-semibold text-slate-200 block">Target Kecepatan Sabuk (PID)</label>
                <span class="text-[11px] text-slate-400">Rentang kecepatan: 20 &ndash; 500 RPM</span>
              </div>
              <div class="flex items-center gap-2 w-full sm:w-auto">
                <div class="relative flex-1 sm:flex-initial">
                  <input id="input-rpm" type="number" value="100" min="20" max="500"
                         class="w-full sm:w-32 pl-3 pr-11 py-2.5 sm:py-2 rounded-xl bg-slate-900 border border-slate-700 font-mono text-sm text-white focus:outline-none focus:border-sky-500">
                  <span class="absolute right-3 top-3 sm:top-2.5 text-[11px] font-mono text-slate-400">RPM</span>
                </div>
                <button type="button" onclick="ubahRPM()"
                        class="shrink-0 px-4 py-2.5 sm:py-2 rounded-xl bg-sky-500 hover:bg-sky-400 text-slate-950 font-bold text-xs uppercase tracking-wider transition cursor-pointer">
                  Set RPM
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- D. Informasi Kontrol PID -->
        <div class="rounded-xl bg-[#090d16]/80 border border-slate-800/90 p-3 sm:p-3.5 space-y-2.5">
          <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-300">Informasi Kontrol PID</h3>

          <div class="grid grid-cols-3 gap-2 sm:gap-2.5">
            <div class="rounded-lg bg-slate-900/70 border border-slate-800 p-2 sm:p-2.5 min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-slate-400 truncate">Setpoint</p>
              <p id="ctrl-pid-setpoint" class="text-xs sm:text-sm font-bold font-mono text-white mt-0.5 truncate">100.0 RPM</p>
            </div>
            <div class="rounded-lg bg-slate-900/70 border border-slate-800 p-2 sm:p-2.5 min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-slate-400 truncate">RPM Aktual</p>
              <p id="ctrl-pid-rpm" class="text-xs sm:text-sm font-bold font-mono text-sky-400 mt-0.5 truncate">0.0 RPM</p>
            </div>
            <div class="rounded-lg bg-slate-900/70 border border-slate-800 p-2 sm:p-2.5 min-w-0">
              <p class="text-[10px] uppercase tracking-wider text-slate-400 truncate">PWM Motor</p>
              <p id="ctrl-pid-pwm" class="text-xs sm:text-sm font-bold font-mono text-indigo-400 mt-0.5 truncate">0 / 255</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- E. GRAFIK PRODUKSI HARIAN & F. MASTER BATCH & PRODUK -->
    <section aria-label="Grafik Produksi dan Master Data" class="grid grid-cols-1 lg:grid-cols-12 gap-4">
      <!-- E. Grafik Produksi Harian -->
      <div class="lg:col-span-7 bg-[#0f172a] border border-slate-800/90 rounded-2xl p-3.5 sm:p-4 shadow-lg shadow-black/20 flex flex-col justify-between">
        <div class="flex flex-wrap justify-between items-center gap-2 mb-3">
          <div>
            <h2 class="text-xs sm:text-sm font-bold text-white uppercase tracking-wider">Grafik Produksi Harian</h2>
            <p class="text-[11px] sm:text-xs text-slate-400 mt-0.5">Perbandingan barang valid vs tanpa barcode per jam</p>
          </div>
          <span class="text-xs font-mono px-2.5 py-1 rounded-lg bg-slate-800 text-slate-300 border border-slate-700/80">{{ now()->format('d M Y') }}</span>
        </div>
        <div class="h-52 sm:h-60">
          <canvas id="productionChart"></canvas>
        </div>
      </div>

      <!-- F. Master Batch & Produk -->
      <div class="lg:col-span-5 bg-[#0f172a] border border-slate-800/90 rounded-2xl p-3.5 sm:p-4 shadow-lg shadow-black/20 space-y-3.5">
        <div class="flex items-start justify-between gap-3">
          <div>
            <h2 class="text-xs sm:text-sm font-bold text-white uppercase tracking-wider">Master Batch &amp; Produk</h2>
            <p class="text-[11px] sm:text-xs text-slate-400 mt-0.5">Kelola referensi batch dan produk untuk traceability</p>
          </div>
          <a href="{{ route('barcode.index') }}" class="shrink-0 text-[11px] font-semibold text-sky-400 hover:text-sky-300 transition">
            Buat Barcode &rarr;
          </a>
        </div>

        <form action="{{ route('batches.store') }}" method="POST" class="space-y-2 pb-3 border-b border-slate-800/80">
          @csrf
          <div class="flex items-center justify-between gap-2">
            <label class="block text-xs font-semibold text-sky-400">+ Tambah Batch Produksi</label>
            <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-sky-500/10 text-sky-300 border border-sky-500/25">
              Otomatis: {{ $currentBatchCode }}
            </span>
          </div>
          <div class="grid grid-cols-2 sm:flex gap-2">
            <input type="text" value="{{ $currentBatchCode }}" readonly aria-label="Kode Batch Otomatis"
                   class="w-full sm:w-28 px-3 py-2.5 sm:py-2 rounded-xl bg-slate-900/60 border border-slate-800 text-xs font-mono font-bold uppercase text-sky-300 cursor-not-allowed">
            <input type="number" name="target_jumlah" value="{{ old('target_jumlah', 100) }}" min="1" placeholder="Target (100)"
                   class="w-full sm:flex-1 px-3 py-2.5 sm:py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white placeholder:text-slate-500 focus:outline-none focus:border-sky-500">
            <button type="submit" @disabled($currentBatchExists)
                    class="col-span-2 sm:col-span-1 w-full sm:w-auto px-4 py-2.5 sm:py-2 rounded-xl bg-sky-500 hover:bg-sky-400 disabled:opacity-50 disabled:cursor-not-allowed text-slate-950 text-xs font-bold transition cursor-pointer">
              {{ $currentBatchExists ? 'Sudah Ada' : 'Buat Batch' }}
            </button>
          </div>
          @if($currentBatchExists)
            <p class="text-[11px] text-slate-400">Batch bulan ini (<span class="font-mono text-sky-300">{{ $currentBatchCode }}</span>) sudah aktif. Satu batch menampung banyak kode produk.</p>
          @endif
        </form>

        <form action="{{ route('products.store') }}" method="POST" class="space-y-2">
          @csrf
          <div class="flex items-center justify-between gap-2">
            <label class="block text-xs font-semibold text-emerald-400">+ Tambah Master Produk</label>
            <span id="next-product-badge" class="text-[11px] font-mono px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-300 border border-emerald-500/25">
              Berikutnya: {{ $batches->isNotEmpty() ? ($nextProductCodes[$batches->first()->id] ?? 'PRD01') : 'PRD01' }}
            </span>
          </div>
          <div class="flex flex-col sm:flex-row gap-2">
            <select id="dash-product-batch" name="batch_id" required
                    onchange="const opt=this.options[this.selectedIndex]; const badge=document.getElementById('next-product-badge'); if(opt && badge){ badge.textContent='Berikutnya: ' + (opt.dataset.nextCode || 'PRD01'); }"
                    class="flex-1 px-3 py-2.5 sm:py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs font-mono text-white focus:outline-none focus:border-emerald-500">
              @forelse($batches as $b)
                <option value="{{ $b->id }}"
                        data-next-code="{{ $nextProductCodes[$b->id] ?? 'PRD01' }}"
                        {{ old('batch_id') == $b->id ? 'selected' : '' }}>
                  {{ $b->batch_code }} ({{ $b->products->count() }} Produk)
                </option>
              @empty
                <option value="" disabled selected>Belum ada batch (buat batch dahulu)</option>
              @endforelse
            </select>
            <button type="submit" @disabled($batches->isEmpty())
                    class="w-full sm:w-auto px-4 py-2.5 sm:py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 disabled:opacity-50 disabled:cursor-not-allowed text-slate-950 text-xs font-bold transition cursor-pointer">
              Tambah Produk
            </button>
          </div>
          @if($products->isNotEmpty())
            <div class="pt-1 flex flex-wrap gap-1.5">
              @foreach($products->take(8) as $p)
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-900 border border-slate-800 text-[11px] font-mono text-slate-300">
                  <span>{{ $p->batch->batch_code ?? '-' }}-{{ $p->product_code }}</span>
                  <span class="text-slate-500">({{ $p->last_serial_number }}/10)</span>
                </span>
              @endforeach
            </div>
          @endif
        </form>
      </div>
    </section>

    <!-- G. AUDIT TRACEABILITY PEMINDAIAN -->
    <section aria-label="Audit Traceability Pemindaian" class="bg-[#0f172a] border border-slate-800/90 rounded-2xl overflow-hidden shadow-lg shadow-black/20">
      <div class="p-3.5 sm:p-4 border-b border-slate-800/80 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div>
          <h2 class="text-xs sm:text-sm font-bold text-white uppercase tracking-wider">Audit Traceability Pemindaian</h2>
         
        </div>

        <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full xl:w-auto">
          <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari UID / Produk / Batch..."
                 class="col-span-2 sm:w-52 px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white placeholder:text-slate-500 focus:outline-none focus:border-sky-500">

          <select name="batch_id" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white focus:outline-none focus:border-sky-500">
            <option value="">Semua Batch</option>
            @foreach($batches as $b)
              <option value="{{ $b->id }}" {{ request('batch_id') == $b->id ? 'selected' : '' }}>{{ $b->batch_code }}</option>
            @endforeach
          </select>

          <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-white transition cursor-pointer">
            Cari
          </button>

          @if(request()->filled('search') || request()->filled('batch_id'))
            <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-medium text-slate-300 text-center transition">
              Reset Filter
            </a>
          @endif

          <button type="button" onclick="resetSemuanya()"
                  class="col-span-2 sm:col-span-1 px-3.5 py-2 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/30 text-xs font-semibold text-rose-300 transition cursor-pointer">
            Reset Log
          </button>

          <a href="{{ route('export.excel', request()->query()) }}"
             class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-xs font-bold text-white transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <span>Export Excel</span>
          </a>

          <a href="{{ route('export.pdf', request()->query()) }}"
             class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-xs font-bold text-white transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 4h4"/>
            </svg>
            <span>Export PDF</span>
          </a>

          @if(request()->filled('search') || request()->filled('batch_id'))
            <a href="{{ route('export.pdf', ['all' => 1]) }}"
               title="Unduh seluruh riwayat pemindaian tanpa filter"
               class="col-span-2 sm:col-span-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-slate-200 transition">
              <span>PDF Semua</span>
            </a>
          @endif
        </form>
      </div>

      <!-- Mobile Card View (HP) -->
      <div id="mobile-logs-list" class="md:hidden divide-y divide-slate-800/70">
        @forelse($logs as $log)
          <div class="p-3.5 space-y-2 hover:bg-slate-800/30 transition-colors">
            <div class="flex items-start justify-between gap-2">
              <span class="font-mono font-bold text-xs text-white break-all">{{ $log->uid_barcode }}</span>
              <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">VALID</span>
            </div>
            <div class="grid grid-cols-3 gap-2 text-[11px] bg-slate-900/60 border border-slate-800/80 rounded-lg px-2.5 py-2">
              <div>
                <span class="text-slate-500 block text-[10px]">Batch</span>
                <span class="font-mono text-slate-200">{{ $log->batch->batch_code ?? '-' }}</span>
              </div>
              <div>
                <span class="text-slate-500 block text-[10px]">Produk</span>
                <span class="font-mono text-sky-300">{{ $log->product->product_code ?? '-' }}</span>
              </div>
              <div>
                <span class="text-slate-500 block text-[10px]">RPM</span>
                <span class="font-mono text-sky-400">{{ number_format($log->rpm_saat_scan, 1) }}</span>
              </div>
            </div>
            <div class="flex items-center justify-between text-[11px] font-mono text-slate-400">
              <span>{{ $log->waktu_scan?->format('d M Y, H:i:s') }}</span>
              <span>{{ $log->tipe_kode }}</span>
            </div>
          </div>
        @empty
          <div class="py-10 px-4 text-center text-slate-500 text-xs">
            Belum ada riwayat pemindaian valid yang tercatat.
          </div>
        @endforelse
      </div>

      <!-- Desktop Table View -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="bg-slate-900/90 text-slate-400 text-[11px] font-bold uppercase tracking-wider border-b border-slate-800">
              <th class="py-3.5 px-5">Waktu Scan</th>
              <th class="py-3.5 px-5">UID Barcode</th>
              <th class="py-3.5 px-5">Kode Batch</th>
              <th class="py-3.5 px-5">Kode Produk</th>
              <th class="py-3.5 px-5">Format Barcode</th>
              <th class="py-3.5 px-5">Kecepatan RPM</th>
              <th class="py-3.5 px-5">Status</th>
            </tr>
          </thead>
          <tbody id="tbody-logs" class="divide-y divide-slate-800/70">
            @forelse($logs as $log)
              <tr class="hover:bg-slate-800/40 transition-colors">
                <td class="py-3.5 px-5 text-xs font-mono text-slate-400 whitespace-nowrap">{{ $log->waktu_scan?->format('d M Y, H:i:s') }}</td>
                <td class="py-3.5 px-5 font-mono font-bold text-xs text-white whitespace-nowrap">{{ $log->uid_barcode }}</td>
                <td class="py-3.5 px-5 text-xs font-mono text-slate-300">{{ $log->batch->batch_code ?? '-' }}</td>
                <td class="py-3.5 px-5 text-xs font-mono text-slate-200">{{ $log->product->product_code ?? '-' }}</td>
                <td class="py-3.5 px-5 text-xs font-mono text-slate-400">{{ $log->tipe_kode }}</td>
                <td class="py-3.5 px-5 text-xs font-mono text-sky-400 whitespace-nowrap">{{ number_format($log->rpm_saat_scan, 1) }} RPM</td>
                <td class="py-3.5 px-5 whitespace-nowrap">
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">VALID</span>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="py-12 text-center text-slate-500 text-xs">
                  Belum ada riwayat pemindaian valid yang tercatat.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($logs->hasPages())
        <div class="p-4 border-t border-slate-800/80">{{ $logs->links() }}</div>
      @endif
    </section>

  </div>
@endsection

@push('scripts')
  <script>
    window.CONVEYOR_DASHBOARD_CONFIG = {
      streamBase: @json('http://' . env('MQTT_HOST', '192.168.137.230') . ':5050/stream'),
      wsUrl: @json(env('MQTT_WS_URL', 'ws://192.168.137.230:9001')),
      liveDataUrl: @json(route('live.data')),
      resetLogsUrl: @json(route('logs.reset')),
      csrfToken: @json(csrf_token()),
      initialChartRows: @json($chartRows),
    };
  </script>
  <script src="{{ asset('js/dashboard.js') }}"></script>
@endpush
