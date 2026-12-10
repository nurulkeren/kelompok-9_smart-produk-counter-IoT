<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Smart Conveyor Control & Traceability — Kelompok 9 IoT')</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          fontFamily: {
            sans: ['Plus Jakarta Sans', 'sans-serif'],
            mono: ['JetBrains Mono', 'monospace'],
          }
        }
      }
    }
  </script>

  <style>
    @media print {
      @page {
        size: auto;
        margin: 12mm;
      }

      body {
        background: #ffffff !important;
        color: #0f172a !important;
      }

      .no-print {
        display: none !important;
      }

      #print-label-section {
        display: block !important;
        width: 100% !important;
        margin: 0 auto !important;
        padding: 0 !important;
        border: none !important;
        background: #ffffff !important;
        box-shadow: none !important;
      }
    }
  </style>

  @stack('head')
</head>
<body class="bg-[#090d16] text-slate-100 min-h-screen antialiased flex flex-col overflow-x-hidden">

  <!-- TOP NAVBAR -->
  <nav class="no-print sticky top-0 z-30 bg-[#0d1322]/90 backdrop-blur-md border-b border-slate-800/80">
    <div class="max-w-7xl mx-auto px-3.5 sm:px-6 py-2.5 sm:py-3 flex flex-wrap items-center justify-between gap-2.5 sm:gap-3">
      <!-- Brand Identity -->
      <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 sm:gap-3 group min-w-0 flex-1 sm:flex-initial">
        <div class="w-8 h-8 sm:w-9 sm:h-9 shrink-0 rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 flex items-center justify-center shadow-lg shadow-sky-500/20 group-hover:shadow-sky-500/35 transition">
          <svg class="w-4 h-4 sm:w-5 sm:h-5 text-white" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 17h16M4 17a3 3 0 01-3-3v-2a3 3 0 013-3h16a3 3 0 013 3v2a3 3 0 01-3 3M7 13h.01M12 13h.01M17 13h.01M8 9V5h8v4"/>
          </svg>
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-2">
            <span class="text-xs sm:text-base font-bold tracking-tight text-white truncate">Smart Conveyor Control &amp; Traceability</span>
            <span class="hidden md:inline-block shrink-0 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider rounded bg-sky-500/15 text-sky-400 border border-sky-500/30">
              Kelompok 9 IoT
            </span>
          </div>
          <p class="text-[11px] text-slate-400 hidden sm:block truncate">PID Speed Control, Vision Barcode Scanner &amp; Production Traceability</p>
        </div>
      </a>

      <!-- Navigation & MQTT Indicator -->
      <div class="flex items-center gap-2 sm:gap-3 w-full sm:w-auto justify-between sm:justify-end">
        @php
          $isDashboard = request()->routeIs('dashboard', 'dashboard.index');
          $isBarcode = request()->routeIs('barcode.*');
        @endphp

        <div class="hidden sm:flex items-center gap-1.5 bg-[#090d16]/80 p-1 rounded-xl border border-slate-800/90">
          <a href="{{ route('dashboard') }}"
             class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $isDashboard ? 'bg-sky-500/15 text-sky-400 border border-sky-500/30 shadow-sm shadow-sky-500/10' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 border border-transparent' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/>
            </svg>
            <span>Dashboard</span>
          </a>

          <a href="{{ route('barcode.index') }}"
             class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $isBarcode ? 'bg-sky-500/15 text-sky-400 border border-sky-500/30 shadow-sm shadow-sky-500/10' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60 border border-transparent' }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 7V5a1 1 0 011-1h2m10 0h2a1 1 0 011 1v2m0 10v2a1 1 0 01-1 1h-2M7 20H5a1 1 0 01-1-1v-2M7 8v8m3-8v8m4-8v8m3-8v8"/>
            </svg>
            <span>Generator Barcode</span>
          </a>
        </div>

        @if($isDashboard)
          <div id="mqtt-badge" class="flex items-center gap-2 px-2.5 sm:px-3 py-1.5 rounded-full text-[11px] sm:text-xs font-medium bg-rose-500/10 text-rose-400 border border-rose-500/30 w-full sm:w-auto justify-center sm:justify-start truncate">
            <span id="mqtt-dot" class="w-2 h-2 shrink-0 rounded-full bg-rose-500 animate-pulse"></span>
            <span id="mqtt-text" class="truncate">Menghubungkan Broker...</span>
          </div>
        @endif
      </div>
    </div>
  </nav>

  <!-- MAIN CONTENT -->
  <main class="flex-1 w-full max-w-7xl mx-auto px-3 sm:px-6 py-3.5 sm:py-4 pb-20 sm:pb-6">
    @yield('content')
  </main>

  <!-- MOBILE BOTTOM NAVIGATION (HP) -->
  <nav aria-label="Navigasi Mobile" class="no-print sm:hidden fixed bottom-0 inset-x-0 z-40 bg-[#0d1322]/95 backdrop-blur-md border-t border-slate-800/90 px-3 py-2">
    <div class="grid grid-cols-2 gap-2 max-w-md mx-auto">
      <a href="{{ route('dashboard') }}"
         class="flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl text-xs font-bold transition {{ $isDashboard ? 'bg-sky-500/20 text-sky-400 border border-sky-500/35' : 'text-slate-400 hover:text-slate-200 bg-slate-900/60 border border-slate-800' }}">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/>
        </svg>
        <span>Dashboard</span>
      </a>
      <a href="{{ route('barcode.index') }}"
         class="flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl text-xs font-bold transition {{ $isBarcode ? 'bg-sky-500/20 text-sky-400 border border-sky-500/35' : 'text-slate-400 hover:text-slate-200 bg-slate-900/60 border border-slate-800' }}">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M4 7V5a1 1 0 011-1h2m10 0h2a1 1 0 011 1v2m0 10v2a1 1 0 01-1 1h-2M7 20H5a1 1 0 01-1-1v-2M7 8v8m3-8v8m4-8v8m3-8v8"/>
        </svg>
        <span>Generator QR</span>
      </a>
    </div>
  </nav>

  @stack('scripts')
</body>
</html>
