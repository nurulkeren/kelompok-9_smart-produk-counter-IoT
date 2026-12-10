(() => {
  const cfg = window.CONVEYOR_DASHBOARD_CONFIG || {};

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function reloadKamera() {
    const img = document.getElementById('live-cam-img');
    const off = document.getElementById('cam-offline');
    if (!img || !off || !cfg.streamBase) return;

    off.classList.add('hidden');
    img.classList.remove('hidden');
    img.src = `${cfg.streamBase}?t=${Date.now()}`;
  }

  const client = mqtt.connect(cfg.wsUrl, {
    clientId: 'Laravel-Dash-' + Math.random().toString(16).substring(2, 8),
  });

  const badge = document.getElementById('mqtt-badge');
  const dot = document.getElementById('mqtt-dot');
  const text = document.getElementById('mqtt-text');
  let brokerConnected = false;
  let lastHardwarePing = 0;

  function updateConnectionBadge() {
    if (!badge || !dot || !text) return;

    if (!brokerConnected) {
      badge.className = 'flex items-center gap-2 px-2.5 sm:px-3 py-1.5 rounded-full text-[11px] sm:text-xs font-medium bg-rose-500/10 text-rose-400 border border-rose-500/30 w-full sm:w-auto justify-center sm:justify-start truncate';
      dot.className = 'w-2 h-2 shrink-0 rounded-full bg-rose-500 animate-pulse';
      text.textContent = 'Broker Terputus';
    } else if (Date.now() - lastHardwarePing < 4000) {
      badge.className = 'flex items-center gap-2 px-2.5 sm:px-3 py-1.5 rounded-full text-[11px] sm:text-xs font-medium bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 w-full sm:w-auto justify-center sm:justify-start truncate';
      dot.className = 'w-2 h-2 shrink-0 rounded-full bg-emerald-400';
      text.textContent = 'Sistem Online (ESP & Pi Aktif)';
    } else {
      badge.className = 'flex items-center gap-2 px-2.5 sm:px-3 py-1.5 rounded-full text-[11px] sm:text-xs font-medium bg-amber-500/10 text-amber-400 border border-amber-500/30 w-full sm:w-auto justify-center sm:justify-start truncate';
      dot.className = 'w-2 h-2 shrink-0 rounded-full bg-amber-400';
      text.textContent = 'Broker Terhubung (Alat Standby)';
    }
  }
  setInterval(updateConnectionBadge, 1500);

  client.on('connect', () => {
    brokerConnected = true;
    updateConnectionBadge();
    client.subscribe(['kel9_iot/conveyor/status', 'kel9_iot/conveyor/data', 'kel9_iot/conveyor/kontrol']);
  });

  client.on('close', () => {
    brokerConnected = false;
    updateConnectionBadge();
  });

  client.on('message', (topic, message) => {
    const raw = message.toString();

    if (topic === 'kel9_iot/conveyor/kontrol') {
      const alertBadge = document.getElementById('alert-badge');
      const alertDet = document.getElementById('alert-detail');
      if (!alertBadge || !alertDet) return;

      if (raw === 'SCAN_FAIL') {
        alertBadge.textContent = 'STOP: NO BARCODE';
        alertBadge.className = 'text-xs px-2.5 py-0.5 rounded-full bg-rose-500/15 text-rose-400 border border-rose-500/30 font-bold';
        alertDet.textContent = 'Ambil barang lalu klik Jalankan (ON)';
      } else if (raw === 'ON' || raw === 'SCAN_OK') {
        alertBadge.textContent = 'AMAN';
        alertBadge.className = 'text-xs px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/25 font-medium';
        alertDet.textContent = 'Conveyor berhenti otomatis jika objek tanpa barcode';
      }
      return;
    }

    try {
      const data = JSON.parse(raw);

      if (topic === 'kel9_iot/conveyor/status') {
        lastHardwarePing = Date.now();
        updateConnectionBadge();

        const stEl = document.getElementById('status-mesin');
        const stDot = document.getElementById('status-indicator-dot');
        if (stEl) {
          stEl.textContent = data.status;
          if (data.status === 'RUNNING') {
            stEl.className = 'text-2xl font-bold font-mono mt-3 text-emerald-400';
            if (stDot) stDot.className = 'w-2 h-2 rounded-full bg-emerald-400';
          } else if (data.status === 'SCANNING') {
            stEl.className = 'text-2xl font-bold font-mono mt-3 text-amber-400';
            if (stDot) stDot.className = 'w-2 h-2 rounded-full bg-amber-400 animate-pulse';
          } else {
            stEl.className = 'text-2xl font-bold font-mono mt-3 text-rose-400';
            if (stDot) stDot.className = 'w-2 h-2 rounded-full bg-rose-500';
          }
        }

        const rpmVal = Number(data.rpm ?? 0).toFixed(1);
        const setpointVal = Number(data.setpoint ?? 0);
        const pwmVal = Number(data.pwm ?? 0);

        const stDetail = document.getElementById('status-detail');
        if (stDetail) stDetail.textContent = `Saklar: ${data.saklar} \u2022 Web: ${data.sistem}`;

        const liveRpm = document.getElementById('live-rpm');
        if (liveRpm) liveRpm.textContent = rpmVal;

        const pidDetail = document.getElementById('pid-detail');
        if (pidDetail) pidDetail.textContent = `Target: ${data.setpoint} RPM \u2022 PWM: ${pwmVal}`;

        const ctrlSetpoint = document.getElementById('ctrl-pid-setpoint');
        if (ctrlSetpoint) ctrlSetpoint.textContent = `${setpointVal.toFixed(1)} RPM`;

        const ctrlRpm = document.getElementById('ctrl-pid-rpm');
        if (ctrlRpm) ctrlRpm.textContent = `${rpmVal} RPM`;

        const ctrlPwm = document.getElementById('ctrl-pid-pwm');
        if (ctrlPwm) ctrlPwm.textContent = `${pwmVal} / 255`;
      }

      if (topic === 'kel9_iot/conveyor/data') {
        if (data.status_scan === 'VALID') {
          const lastUidEl = document.getElementById('last-uid');
          if (lastUidEl) lastUidEl.textContent = `Terakhir: ${data.uid_barcode}`;
        }
        setTimeout(syncDatabaseLive, 500);
      }
    } catch (e) {}
  });

  const chartData = Array.isArray(cfg.initialChartRows) ? cfg.initialChartRows : [];
  const chartCanvas = document.getElementById('productionChart');
  const prodChart = chartCanvas
    ? new Chart(chartCanvas, {
        type: 'bar',
        data: {
          labels: chartData.length ? chartData.map((r) => r.jam) : ['Belum ada scan hari ini'],
          datasets: [
            {
              label: 'Barang Valid',
              data: chartData.length ? chartData.map((r) => r.valid_count) : [0],
              backgroundColor: '#10b981',
              borderRadius: 6,
              barPercentage: 0.5,
            },
            {
              label: 'Tanpa Barcode',
              data: chartData.length ? chartData.map((r) => r.failed_count) : [0],
              backgroundColor: '#f59e0b',
              borderRadius: 6,
              barPercentage: 0.5,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              labels: {
                color: '#cbd5e1',
                font: { family: 'Plus Jakarta Sans', size: 12 },
              },
            },
          },
          scales: {
            x: { ticks: { color: '#94a3b8' }, grid: { display: false } },
            y: { beginAtZero: true, ticks: { color: '#94a3b8', stepSize: 1 }, grid: { color: '#1e293b' } },
          },
        },
      })
    : null;

  async function syncDatabaseLive() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('search') || urlParams.get('batch_id') || (urlParams.get('page') && urlParams.get('page') !== '1')) {
      return;
    }

    try {
      const res = await fetch(cfg.liveDataUrl);
      const d = await res.json();

      const liveValidEl = document.getElementById('live-valid');
      const liveFailedEl = document.getElementById('live-failed');
      const lastUidEl = document.getElementById('last-uid');

      if (liveValidEl) liveValidEl.textContent = d.totalValid;
      if (liveFailedEl) liveFailedEl.textContent = d.totalFailed;
      if (lastUidEl) lastUidEl.textContent = 'Terakhir: ' + d.lastUid;

      if (prodChart) {
        prodChart.data.labels = d.chartLabels.length ? d.chartLabels : ['Belum ada scan hari ini'];
        prodChart.data.datasets[0].data = d.chartValid.length ? d.chartValid : [0];
        prodChart.data.datasets[1].data = d.chartFailed.length ? d.chartFailed : [0];
        prodChart.update('none');
      }

      const tbody = document.getElementById('tbody-logs');
      if (tbody) {
        if (d.logs.length === 0) {
          tbody.innerHTML = '<tr><td colspan="7" class="py-12 text-center text-slate-500 text-xs">Belum ada riwayat pemindaian valid yang tercatat.</td></tr>';
        } else {
          tbody.innerHTML = d.logs
            .map(
              (l) => `
              <tr class="hover:bg-slate-800/40 transition-colors">
                <td class="py-3.5 px-5 text-xs font-mono text-slate-400 whitespace-nowrap">${escapeHtml(l.waktu)}</td>
                <td class="py-3.5 px-5 font-mono font-bold text-xs text-white whitespace-nowrap">${escapeHtml(l.uid_barcode)}</td>
                <td class="py-3.5 px-5 text-xs font-mono text-slate-300">${escapeHtml(l.batch_code)}</td>
                <td class="py-3.5 px-5 text-xs font-mono text-slate-200">${escapeHtml(l.product_code)}</td>
                <td class="py-3.5 px-5 text-xs font-mono text-slate-400">${escapeHtml(l.tipe_kode)}</td>
                <td class="py-3.5 px-5 text-xs font-mono text-sky-400 whitespace-nowrap">${escapeHtml(l.rpm)} RPM</td>
                <td class="py-3.5 px-5 whitespace-nowrap">
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">VALID</span>
                </td>
              </tr>
            `
            )
            .join('');
        }
      }

      const mobileLogs = document.getElementById('mobile-logs-list');
      if (mobileLogs) {
        if (d.logs.length === 0) {
          mobileLogs.innerHTML = '<div class="py-10 px-4 text-center text-slate-500 text-xs">Belum ada riwayat pemindaian valid yang tercatat.</div>';
        } else {
          mobileLogs.innerHTML = d.logs
            .map(
              (l) => `
              <div class="p-3.5 space-y-2 hover:bg-slate-800/30 transition-colors">
                <div class="flex items-start justify-between gap-2">
                  <span class="font-mono font-bold text-xs text-white break-all">${escapeHtml(l.uid_barcode)}</span>
                  <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">VALID</span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-[11px] bg-slate-900/60 border border-slate-800/80 rounded-lg px-2.5 py-2">
                  <div>
                    <span class="text-slate-500 block text-[10px]">Batch</span>
                    <span class="font-mono text-slate-200">${escapeHtml(l.batch_code)}</span>
                  </div>
                  <div>
                    <span class="text-slate-500 block text-[10px]">Produk</span>
                    <span class="font-mono text-sky-300">${escapeHtml(l.product_code)}</span>
                  </div>
                  <div>
                    <span class="text-slate-500 block text-[10px]">RPM</span>
                    <span class="font-mono text-sky-400">${escapeHtml(l.rpm)}</span>
                  </div>
                </div>
                <div class="flex items-center justify-between text-[11px] font-mono text-slate-400">
                  <span>${escapeHtml(l.waktu)}</span>
                  <span>${escapeHtml(l.tipe_kode)}</span>
                </div>
              </div>
            `
            )
            .join('');
        }
      }
    } catch (e) {}
  }
  setInterval(syncDatabaseLive, 2000);

  function kirimPerintah(cmd) {
    client.publish('kel9_iot/conveyor/kontrol', cmd);
  }

  function ubahRPM() {
    const input = document.getElementById('input-rpm');
    if (!input) return;

    const rpm = Number(input.value);
    if (rpm >= 20 && rpm <= 500) {
      client.publish('kel9_iot/conveyor/kontrol', 'RPM:' + rpm);
      const ctrlSetpoint = document.getElementById('ctrl-pid-setpoint');
      if (ctrlSetpoint) ctrlSetpoint.textContent = `${rpm.toFixed(1)} RPM`;
    } else {
      alert('Masukkan target RPM antara 20 hingga 500.');
    }
  }

  async function resetSemuanya() {
    if (!confirm('Reset hitungan barang, memori anti-duplikat, grafik, dan riwayat scan?')) return;

    client.publish('kel9_iot/conveyor/reset', 'RESET');
    await fetch(cfg.resetLogsUrl, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': cfg.csrfToken,
        Accept: 'application/json',
      },
    });
    syncDatabaseLive();
  }

  window.reloadKamera = reloadKamera;
  window.kirimPerintah = kirimPerintah;
  window.ubahRPM = ubahRPM;
  window.resetSemuanya = resetSemuanya;
})();
