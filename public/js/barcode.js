(() => {
  const cfg = window.BARCODE_GENERATOR_CONFIG || {};

  function getSelectedOption(selectEl) {
    if (!selectEl || selectEl.selectedIndex < 0) return null;
    return selectEl.options[selectEl.selectedIndex];
  }

  function updateSelectedProductInfo() {
    const prodSelect = document.getElementById('gen-prod');
    const selectedProd = getSelectedOption(prodSelect);

    const codeEl = document.getElementById('info-product-code');
    const weightEl = document.getElementById('info-product-weight');
    const nameEl = document.getElementById('info-product-name');
    const batchEl = document.getElementById('info-product-batch');

    if (!selectedProd || !selectedProd.value) {
      if (codeEl) codeEl.textContent = '-';
      if (weightEl) weightEl.textContent = '-';
      if (nameEl) nameEl.textContent = '-';
      if (batchEl) batchEl.textContent = '-';
      return;
    }

    const prodCode = selectedProd.value;
    const prodName = selectedProd.dataset.nama || '-';
    const prodWeight = selectedProd.dataset.berat ?? '-';
    const prodBatchCode = selectedProd.dataset.batchCode || '-';
    const prodBatchName = selectedProd.dataset.batchName || '-';

    if (codeEl) codeEl.textContent = prodCode;
    if (weightEl) weightEl.textContent = `${prodWeight} gram`;
    if (nameEl) nameEl.textContent = prodName;
    if (batchEl) batchEl.textContent = `${prodBatchCode} (${prodBatchName})`;
  }

  function generateLabel() {
    updateSelectedProductInfo();

    const batchSelect = document.getElementById('gen-batch');
    const prodSelect = document.getElementById('gen-prod');
    const seqInput = document.getElementById('gen-seq');

    const batchCode = (batchSelect?.value || '').trim();
    const prodOpt = getSelectedOption(prodSelect);
    const prodCode = (prodSelect?.value || '').trim();
    const prodName = prodOpt?.dataset?.nama || '-';
    const seqRaw = (seqInput?.value || '0001').trim();
    const seq = seqRaw !== '' ? seqRaw : '0001';

    const uidTextEl = document.getElementById('uid-preview-text');
    const batchPreviewEl = document.getElementById('preview-batch-code');
    const prodPreviewEl = document.getElementById('preview-product-code');
    const prodNamePreviewEl = document.getElementById('preview-product-name');
    const captionEl = document.getElementById('barcode-1d-caption');
    const qrBox = document.getElementById('qr-preview');
    const barcodeSvg = document.getElementById('barcode-1d-preview');

    if (!batchCode || !prodCode) {
      if (uidTextEl) uidTextEl.textContent = '-';
      if (batchPreviewEl) batchPreviewEl.textContent = '-';
      if (prodPreviewEl) prodPreviewEl.textContent = '-';
      if (prodNamePreviewEl) prodNamePreviewEl.textContent = 'Belum Ada Produk';
      if (captionEl) captionEl.textContent = '-';
      if (qrBox) qrBox.innerHTML = '';
      if (barcodeSvg) barcodeSvg.innerHTML = '';
      return;
    }

    const uid = `${batchCode}-${prodCode}-${seq}`;

    if (uidTextEl) uidTextEl.textContent = uid;
    if (batchPreviewEl) batchPreviewEl.textContent = batchCode;
    if (prodPreviewEl) prodPreviewEl.textContent = prodCode;
    if (prodNamePreviewEl) prodNamePreviewEl.textContent = prodName;
    if (captionEl) captionEl.textContent = uid;

    if (qrBox && typeof QRCode !== 'undefined') {
      qrBox.innerHTML = '';
      new QRCode(qrBox, {
        text: uid,
        width: 112,
        height: 112,
        colorDark: '#0f172a',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.M,
      });
    }

    if (barcodeSvg && typeof JsBarcode !== 'undefined') {
      JsBarcode(barcodeSvg, uid, {
        format: 'CODE128',
        width: 1.8,
        height: 54,
        displayValue: false,
        margin: 4,
        lineColor: '#0f172a',
        background: '#ffffff',
      });
    }
  }

  function cetakLabel() {
    const uid = document.getElementById('uid-preview-text')?.textContent?.trim();
    if (!uid || uid === '-') {
      alert('Pilih batch, produk, dan nomor seri terlebih dahulu sebelum mencetak label.');
      return;
    }
    window.print();
  }

  function resetBarcodeForm() {
    const batchSelect = document.getElementById('gen-batch');
    const prodSelect = document.getElementById('gen-prod');
    const seqInput = document.getElementById('gen-seq');

    if (batchSelect && batchSelect.options.length > 0) batchSelect.selectedIndex = 0;
    if (prodSelect && prodSelect.options.length > 0) prodSelect.selectedIndex = 0;
    if (seqInput) seqInput.value = '0001';

    generateLabel();
  }

  document.addEventListener('DOMContentLoaded', () => {
    const batchSelect = document.getElementById('gen-batch');
    const prodSelect = document.getElementById('gen-prod');
    const seqInput = document.getElementById('gen-seq');

    if (batchSelect) batchSelect.addEventListener('change', generateLabel);
    if (prodSelect) prodSelect.addEventListener('change', generateLabel);
    if (seqInput) seqInput.addEventListener('input', generateLabel);

    if (cfg.hasMasterData) {
      generateLabel();
    } else {
      updateSelectedProductInfo();
    }
  });

  window.generateLabel = generateLabel;
  window.cetakLabel = cetakLabel;
  window.resetBarcodeForm = resetBarcodeForm;
})();
