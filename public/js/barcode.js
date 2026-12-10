(() => {
  const cfg = window.BARCODE_GENERATOR_CONFIG || {};
  const batchesState = Array.isArray(cfg.batches) ? cfg.batches : [];

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function findBatchById(batchId) {
    return batchesState.find((b) => String(b.id) === String(batchId)) || null;
  }

  function populateProductsForSelectedBatch(preferredProductId = null) {
    const batchSelect = document.getElementById('gen-batch');
    const prodSelect = document.getElementById('gen-prod');
    if (!batchSelect || !prodSelect) return;

    const batch = findBatchById(batchSelect.value);
    prodSelect.innerHTML = '';

    if (!batch) {
      const opt = document.createElement('option');
      opt.value = '';
      opt.textContent = 'Belum ada data batch';
      prodSelect.appendChild(opt);
      updateSelectedInfo();
      return;
    }

    if (!Array.isArray(batch.products) || batch.products.length === 0) {
      const opt = document.createElement('option');
      opt.value = '';
      opt.dataset.productCode = 'Otomatis (PRD01)';
      opt.dataset.remaining = '10';
      opt.textContent = 'Otomatis buat PRD01 (Kuota 10)';
      prodSelect.appendChild(opt);
    } else {
      batch.products.forEach((p) => {
        const opt = document.createElement('option');
        opt.value = String(p.id);
        opt.dataset.productCode = p.product_code;
        opt.dataset.remaining = String(p.remaining);
        opt.textContent = p.remaining > 0
          ? `${p.product_code} — Sisa ${p.remaining}/10`
          : `${p.product_code} — Penuh (10/10, otomatis lanjut)`;
        prodSelect.appendChild(opt);
      });

      if (preferredProductId) {
        const match = Array.from(prodSelect.options).find((o) => o.value === String(preferredProductId));
        if (match) prodSelect.value = String(preferredProductId);
      } else {
        const firstAvailable = batch.products.find((p) => Number(p.remaining) > 0);
        if (firstAvailable) {
          prodSelect.value = String(firstAvailable.id);
        }
      }
    }

    updateSelectedInfo();
  }

  function updateSelectedInfo() {
    const batchSelect = document.getElementById('gen-batch');
    const prodSelect = document.getElementById('gen-prod');
    const batchCodeEl = document.getElementById('info-batch-code');
    const prodCodeEl = document.getElementById('info-product-code');
    const quotaEl = document.getElementById('info-product-quota');

    const batch = findBatchById(batchSelect?.value);
    const prodOpt = prodSelect && prodSelect.selectedIndex >= 0 ? prodSelect.options[prodSelect.selectedIndex] : null;

    if (batchCodeEl) batchCodeEl.textContent = batch ? batch.batch_code : '-';
    if (prodCodeEl) prodCodeEl.textContent = prodOpt?.dataset?.productCode || '-';
    if (quotaEl) {
      const rem = prodOpt?.dataset?.remaining;
      quotaEl.textContent = rem !== undefined ? `${rem} / 10` : '-';
    }
  }

  function renderLabelCards(items, badgeText = 'Siap Cetak') {
    const grid = document.getElementById('labels-preview-grid');
    const emptyState = document.getElementById('labels-empty-state');
    const countBadge = document.getElementById('preview-count-badge');
    if (!grid) return;

    grid.innerHTML = '';

    if (!Array.isArray(items) || items.length === 0) {
      if (emptyState) emptyState.classList.remove('hidden');
      if (countBadge) countBadge.textContent = 'Siap Cetak';
      return;
    }

    if (emptyState) emptyState.classList.add('hidden');
    if (countBadge) countBadge.textContent = `${items.length} Label • ${badgeText}`;

    grid.className = items.length === 1
      ? 'grid grid-cols-1 gap-4'
      : 'grid grid-cols-1 sm:grid-cols-2 gap-4';

    items.forEach((item, idx) => {
      const uid = String(item.uid || '');
      const batchCode = String(item.batch_code || '-');
      const prodCode = String(item.product_code || '-');
      const serialCode = String(item.serial_code || '-');
      const qrBoxId = `qr-box-${idx}-${Date.now()}`;
      const svgId = `barcode-svg-${idx}-${Date.now()}`;

      const card = document.createElement('div');
      card.className = 'break-inside-avoid bg-white text-slate-950 rounded-2xl border-2 border-slate-900 p-4 shadow-inner space-y-3';
      card.innerHTML = `
        <div class="flex items-start justify-between gap-2 pb-2 border-b-2 border-slate-900">
          <div>
            <p class="text-[9px] font-bold uppercase tracking-widest text-slate-500">Smart Conveyor Traceability Label</p>
            <p class="font-mono font-extrabold text-sm text-slate-950 mt-0.5 break-all">${escapeHtml(uid)}</p>
          </div>
          <span class="shrink-0 px-2 py-0.5 rounded bg-slate-950 text-white text-[9px] font-mono font-bold uppercase">KEL 9 IOT</span>
        </div>

        <div class="flex items-center gap-2.5 pb-2.5 border-b border-dashed border-slate-400">
          <div class="shrink-0 p-1.5 bg-white border border-slate-900 rounded-lg flex items-center justify-center min-w-[84px] min-h-[84px] sm:min-w-[96px] sm:min-h-[96px]">
            <div id="${qrBoxId}"></div>
          </div>
          <div class="flex-1 grid grid-cols-1 gap-1.5 text-[11px] min-w-0">
            <div class="rounded bg-slate-100 border border-slate-300 px-2.5 py-1">
              <span class="text-[9px] font-bold uppercase text-slate-500 block">Kode Batch</span>
              <span class="font-mono font-bold text-slate-900">${escapeHtml(batchCode)}</span>
            </div>
            <div class="grid grid-cols-2 gap-1.5">
              <div class="rounded bg-slate-100 border border-slate-300 px-2 py-1">
                <span class="text-[9px] font-bold uppercase text-slate-500 block">Produk</span>
                <span class="font-mono font-bold text-slate-900">${escapeHtml(prodCode)}</span>
              </div>
              <div class="rounded bg-slate-100 border border-slate-300 px-2 py-1">
                <span class="text-[9px] font-bold uppercase text-slate-500 block">Seri</span>
                <span class="font-mono font-bold text-slate-900">${escapeHtml(serialCode)}</span>
              </div>
            </div>
          </div>
        </div>

        <div class="flex flex-col items-center justify-center">
          <p class="text-[9px] font-bold uppercase tracking-widest text-slate-500 mb-1">Barcode 1D (CODE128)</p>
          <div class="w-full flex justify-center overflow-hidden">
            <svg id="${svgId}" class="w-full max-w-[260px] h-12"></svg>
          </div>
          <p class="font-mono text-[11px] font-semibold text-slate-800 mt-0.5 tracking-wider break-all text-center">${escapeHtml(uid)}</p>
        </div>
      `;

      grid.appendChild(card);

      const qrContainer = document.getElementById(qrBoxId);
      if (qrContainer && typeof QRCode !== 'undefined') {
        new QRCode(qrContainer, {
          text: uid,
          width: 88,
          height: 88,
          colorDark: '#0f172a',
          colorLight: '#ffffff',
          correctLevel: QRCode.CorrectLevel.M,
        });
      }

      const svgEl = document.getElementById(svgId);
      if (svgEl && typeof JsBarcode !== 'undefined') {
        JsBarcode(svgEl, uid, {
          format: 'CODE128',
          width: 1.5,
          height: 44,
          displayValue: false,
          margin: 2,
          lineColor: '#0f172a',
          background: '#ffffff',
        });
      }
    });
  }

  function showFeedback(message, isError = false) {
    const box = document.getElementById('generator-feedback');
    if (!box) return;
    box.textContent = message;
    box.className = isError
      ? 'p-3 rounded-xl text-xs font-medium bg-rose-500/10 border border-rose-500/30 text-rose-300'
      : 'p-3 rounded-xl text-xs font-medium bg-emerald-500/10 border border-emerald-500/30 text-emerald-300';
  }

  function appendGeneratedToSavedTable(items) {
    const tbody = document.getElementById('saved-qrs-tbody');
    const mobileList = document.getElementById('saved-qrs-mobile-list');
    if (!Array.isArray(items) || items.length === 0) return;

    document.getElementById('saved-qrs-empty-row')?.remove();
    document.getElementById('saved-qrs-mobile-empty')?.remove();

    [...items].reverse().forEach((qr) => {
      const itemPayload = {
        uid: qr.uid,
        batch_code: qr.batch_code,
        product_code: qr.product_code,
        serial_code: qr.serial_code,
      };

      if (tbody) {
        const tr = document.createElement('tr');
        tr.className = 'hover:bg-slate-800/40 transition-colors bg-sky-500/5';
        tr.dataset.savedQr = '1';
        tr.dataset.uid = qr.uid;
        tr.dataset.batchCode = qr.batch_code;
        tr.dataset.productCode = qr.product_code;
        tr.dataset.serialCode = qr.serial_code;

        tr.innerHTML = `
          <td class="py-2.5 px-4 font-mono font-bold text-white whitespace-nowrap">${escapeHtml(qr.uid)}</td>
          <td class="py-2.5 px-4 font-mono text-slate-300">${escapeHtml(qr.batch_code)}</td>
          <td class="py-2.5 px-4 font-mono text-sky-300">${escapeHtml(qr.product_code)}</td>
          <td class="py-2.5 px-4 font-mono text-slate-300">${escapeHtml(qr.serial_code)}</td>
          <td class="py-2.5 px-4 font-mono text-slate-400 whitespace-nowrap">${escapeHtml(qr.created_at || 'Baru saja')}</td>
          <td class="py-2.5 px-4 text-right whitespace-nowrap">
            <div class="inline-flex items-center gap-1.5">
              <button type="button" data-action="preview" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-[11px] font-semibold text-slate-200 cursor-pointer">Preview</button>
              <button type="button" data-action="reprint" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-[11px] font-bold text-white cursor-pointer">Cetak Ulang</button>
            </div>
          </td>
        `;

        tr.querySelector('[data-action="preview"]')?.addEventListener('click', () => previewSavedLabel(itemPayload, false));
        tr.querySelector('[data-action="reprint"]')?.addEventListener('click', () => previewSavedLabel(itemPayload, true));
        tbody.prepend(tr);
      }

      if (mobileList) {
        const card = document.createElement('div');
        card.className = 'p-3.5 space-y-2.5 bg-sky-500/5';
        card.dataset.savedQr = '1';
        card.dataset.uid = qr.uid;
        card.dataset.batchCode = qr.batch_code;
        card.dataset.productCode = qr.product_code;
        card.dataset.serialCode = qr.serial_code;

        card.innerHTML = `
          <div class="flex items-start justify-between gap-2">
            <span class="font-mono font-bold text-xs text-white break-all">${escapeHtml(qr.uid)}</span>
            <span class="shrink-0 font-mono text-[10px] px-2 py-0.5 rounded bg-sky-500/15 text-sky-300 border border-sky-500/30">${escapeHtml(qr.product_code)}</span>
          </div>
          <div class="flex items-center justify-between text-[11px] font-mono text-slate-400">
            <span>${escapeHtml(qr.batch_code)} &bull; Seri ${escapeHtml(qr.serial_code)}</span>
            <span>${escapeHtml(qr.created_at || 'Baru saja')}</span>
          </div>
          <div class="grid grid-cols-2 gap-2">
            <button type="button" data-action="preview" class="py-2 px-2 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-[11px] font-semibold text-slate-200 cursor-pointer">Preview</button>
            <button type="button" data-action="reprint" class="py-2 px-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-[11px] font-bold text-white cursor-pointer">Cetak Ulang</button>
          </div>
        `;

        card.querySelector('[data-action="preview"]')?.addEventListener('click', () => previewSavedLabel(itemPayload, false));
        card.querySelector('[data-action="reprint"]')?.addEventListener('click', () => previewSavedLabel(itemPayload, true));
        mobileList.prepend(card);
      }
    });
  }

  async function handleGenerateSubmit(event) {
    event.preventDefault();

    const batchSelect = document.getElementById('gen-batch');
    const prodSelect = document.getElementById('gen-prod');
    const qtyInput = document.getElementById('gen-qty');
    const btn = document.getElementById('btn-generate');

    const batchId = batchSelect?.value;
    const productId = prodSelect?.value || null;
    const jumlah = Number(qtyInput?.value || 0);

    if (!batchId || jumlah < 1) {
      showFeedback('Pilih batch dan masukkan jumlah barang minimal 1.', true);
      return;
    }

    if (btn) {
      btn.disabled = true;
      btn.textContent = 'Memproses...';
    }

    try {
      const response = await fetch(cfg.generateUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': cfg.csrfToken,
        },
        body: JSON.stringify({
          batch_id: Number(batchId),
          product_id: productId ? Number(productId) : null,
          jumlah,
        }),
      });

      const data = await response.json();
      if (!response.ok) {
        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : data?.message;
        showFeedback(firstErr || 'Gagal membuat UID QR.', true);
        return;
      }

      const batch = findBatchById(batchId);
      if (batch && Array.isArray(data.batchProducts)) {
        batch.products = data.batchProducts;
      }

      populateProductsForSelectedBatch(productId);
      renderLabelCards(data.generated || [], 'Baru Dibuat');
      appendGeneratedToSavedTable(data.generated || []);
      showFeedback(data.message || 'UID berhasil diterbitkan.');
    } catch (err) {
      showFeedback('Terjadi kesalahan koneksi saat membuat UID QR.', true);
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.textContent = 'Generate & Simpan QR';
      }
    }
  }

  function previewSavedLabel(item, printNow = false) {
    renderLabelCards([item], 'Cetak Ulang (Tersimpan)');
    document.getElementById('print-label-section')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    if (printNow) {
      setTimeout(() => window.print(), 150);
    }
  }

  function previewSavedRow(buttonEl, printNow = false) {
    const tr = buttonEl?.closest('tr');
    if (!tr) return;
    previewSavedLabel({
      uid: tr.dataset.uid,
      batch_code: tr.dataset.batchCode,
      product_code: tr.dataset.productCode,
      serial_code: tr.dataset.serialCode,
    }, printNow);
  }

  function previewSavedCard(buttonEl, printNow = false) {
    const card = buttonEl?.closest('[data-saved-qr="1"]');
    if (!card) return;
    previewSavedLabel({
      uid: card.dataset.uid,
      batch_code: card.dataset.batchCode,
      product_code: card.dataset.productCode,
      serial_code: card.dataset.serialCode,
    }, printNow);
  }

  function muatSemuaHalamanKePreview() {
    const rows = Array.from(document.querySelectorAll('#saved-qrs-tbody tr[data-saved-qr="1"]'));
    if (rows.length === 0) {
      alert('Belum ada data QR tersimpan pada halaman ini.');
      return;
    }

    const items = rows.map((tr) => ({
      uid: tr.dataset.uid,
      batch_code: tr.dataset.batchCode,
      product_code: tr.dataset.productCode,
      serial_code: tr.dataset.serialCode,
    }));

    renderLabelCards(items, 'Cetak Ulang (Tersimpan)');
    document.getElementById('print-label-section')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function cetakLabel() {
    const cards = document.querySelectorAll('#labels-preview-grid > div');
    if (cards.length === 0) {
      alert('Belum ada label di area preview. Silakan Generate QR atau pilih Preview dari daftar QR tersimpan.');
      return;
    }
    window.print();
  }

  document.addEventListener('DOMContentLoaded', () => {
    const batchSelect = document.getElementById('gen-batch');
    const prodSelect = document.getElementById('gen-prod');
    const form = document.getElementById('qr-generate-form');

    if (batchSelect) {
      batchSelect.addEventListener('change', () => populateProductsForSelectedBatch());
    }
    if (prodSelect) {
      prodSelect.addEventListener('change', updateSelectedInfo);
    }
    if (form) {
      form.addEventListener('submit', handleGenerateSubmit);
    }

    populateProductsForSelectedBatch();

    if (Array.isArray(cfg.initialGenerated) && cfg.initialGenerated.length > 0) {
      renderLabelCards(cfg.initialGenerated, 'Baru Dibuat');
    } else {
      const firstSaved = document.querySelector('#saved-qrs-tbody tr[data-saved-qr="1"]');
      if (firstSaved) {
        renderLabelCards([{
          uid: firstSaved.dataset.uid,
          batch_code: firstSaved.dataset.batchCode,
          product_code: firstSaved.dataset.productCode,
          serial_code: firstSaved.dataset.serialCode,
        }], 'Cetak Ulang (Tersimpan)');
      }
    }
  });

  window.cetakLabel = cetakLabel;
  window.previewSavedLabel = previewSavedLabel;
  window.previewSavedRow = previewSavedRow;
  window.previewSavedCard = previewSavedCard;
  window.muatSemuaHalamanKePreview = muatSemuaHalamanKePreview;
})();
