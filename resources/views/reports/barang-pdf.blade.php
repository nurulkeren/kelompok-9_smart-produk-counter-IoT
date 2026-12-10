<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan Data Barang</title>
  <style>
    @page {
      size: A4 landscape;
      margin: 14mm 14mm 18mm 14mm;
    }

    * {
      box-sizing: border-box;
      font-family: "Times New Roman", "Times-Roman", Times, serif;
    }

    body {
      margin: 0;
      padding: 0;
      background-color: #ffffff;
      color: #000000;
      font-family: "Times New Roman", "Times-Roman", Times, serif;
      font-size: 11pt;
      line-height: 1.35;
    }

    .report-header {
      text-align: center;
      padding-bottom: 8pt;
      border-bottom: 1.2pt solid #000000;
      margin-bottom: 10pt;
    }

    .report-title {
      margin: 0;
      font-size: 14pt;
      font-weight: bold;
      letter-spacing: 0.5pt;
      color: #000000;
    }

    .report-subtitle {
      margin: 2pt 0 0 0;
      font-size: 11.5pt;
      font-weight: bold;
      color: #000000;
    }

    .report-identity {
      margin: 2pt 0 0 0;
      font-size: 11pt;
      font-weight: normal;
      color: #000000;
    }

    .meta-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 12pt;
      font-size: 11pt;
    }

    .meta-table td {
      padding: 1.5pt 0;
      vertical-align: top;
      color: #000000;
    }

    .meta-label {
      width: 125pt;
      font-weight: bold;
    }

    .meta-sep {
      width: 12pt;
      text-align: center;
    }

    .section-heading {
      margin: 0 0 5pt 0;
      font-size: 11pt;
      font-weight: bold;
      color: #000000;
    }

    .summary-table {
      width: 100%;
      border-collapse: collapse;
      table-layout: fixed;
      margin-bottom: 14pt;
    }

    .summary-table th {
      background-color: #e6e6e6;
      color: #000000;
      font-weight: bold;
      font-size: 10pt;
      text-align: center;
      border: 0.6pt solid #666666;
      padding: 5pt 6pt;
    }

    .summary-table td {
      background-color: #ffffff;
      color: #000000;
      font-size: 11pt;
      font-weight: bold;
      text-align: center;
      border: 0.6pt solid #666666;
      padding: 6pt;
    }

    .data-table {
      width: 100%;
      border-collapse: collapse;
      table-layout: fixed;
    }

    .data-table thead {
      display: table-header-group;
    }

    .data-table tr {
      page-break-inside: avoid;
    }

    .data-table th {
      background-color: #e6e6e6;
      color: #000000;
      font-weight: bold;
      font-size: 9.5pt;
      border: 0.6pt solid #666666;
      padding: 6pt 5pt;
      text-align: left;
      vertical-align: middle;
    }

    .data-table td {
      color: #000000;
      font-size: 9.5pt;
      border: 0.6pt solid #888888;
      padding: 5pt 5pt;
      vertical-align: top;
      word-wrap: break-word;
      overflow-wrap: break-word;
    }

    .data-table tbody tr:nth-child(even) td {
      background-color: #f7f7f7;
    }

    .text-center {
      text-align: center !important;
    }

    .text-right {
      text-align: right !important;
    }

    .status-text {
      font-weight: bold;
      color: #000000;
    }

    .empty-cell {
      text-align: center;
      padding: 16pt 8pt !important;
      color: #333333;
      font-style: italic;
    }
  </style>
</head>
<body>
  <header class="report-header">
    <h1 class="report-title">LAPORAN DATA BARANG</h1>
    <p class="report-subtitle">SMART CONVEYOR CONTROL &amp; TRACEABILITY SYSTEM</p>
    <p class="report-identity">KELOMPOK 9 IoT</p>
  </header>

  <table class="meta-table">
    <tr>
      <td class="meta-label">Tanggal Laporan</td>
      <td class="meta-sep">:</td>
      <td>{{ $tanggalLaporan }}</td>
    </tr>
    <tr>
      <td class="meta-label">Waktu Pembuatan</td>
      <td class="meta-sep">:</td>
      <td>{{ $waktuPembuatan }}</td>
    </tr>
    <tr>
      <td class="meta-label">Cakupan Data</td>
      <td class="meta-sep">:</td>
      <td>{{ $keteranganFilter }}</td>
    </tr>
  </table>

  <p class="section-heading">Ringkasan Data Pemindaian</p>
  <table class="summary-table">
    <thead>
      <tr>
        <th>Total Barang Valid</th>
        <th>Total Barang Failed / Tanpa Barcode</th>
        <th>Total Seluruh Pemindaian</th>
        <th>Persentase Akurasi Pemindaian</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>{{ $totalValid }}</td>
        <td>{{ $totalFailed }}</td>
        <td>{{ $totalSemua }}</td>
        <td>{{ $akurasiFormatted }}</td>
      </tr>
    </tbody>
  </table>

  <p class="section-heading">Rincian Data Barang</p>
  <table class="data-table">
    <thead>
      <tr>
        <th style="width: 4%;" class="text-center">No</th>
        <th style="width: 14%;">Waktu Scan</th>
        <th style="width: 21%;">UID Barcode</th>
        <th style="width: 11%;">Kode Batch</th>
        <th style="width: 22%;">Kode Produk</th>
        <th style="width: 10%;" class="text-center">Tipe Kode</th>
        <th style="width: 10%;" class="text-right">RPM Aktual</th>
        <th style="width: 8%;" class="text-center">Status</th>
      </tr>
    </thead>
    <tbody>
      @forelse($rows as $index => $row)
        <tr>
          <td class="text-center">{{ $index + 1 }}</td>
          <td>{{ $row->waktu_scan?->format('d/m/Y H:i:s') ?? '-' }}</td>
          <td>{{ $row->uid_barcode ?? '-' }}</td>
          <td>{{ $row->batch->batch_code ?? '-' }}</td>
          <td>{{ $row->product->product_code ?? '-' }}</td>
          <td class="text-center">{{ $row->tipe_kode ?? '-' }}</td>
          <td class="text-right">{{ number_format((float) $row->rpm_saat_scan, 1) }}</td>
          <td class="text-center status-text">{{ $row->status_scan }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="8" class="empty-cell">Tidak ada data pemindaian yang tercatat pada cakupan laporan ini.</td>
        </tr>
      @endforelse
    </tbody>
  </table>
</body>
</html>
