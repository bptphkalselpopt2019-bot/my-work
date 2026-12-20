<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Dokumen SIM-BPT' }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Times New Roman', Georgia, serif; color: #111827; margin: 0; background: #f3f4f6; font-size: 12.5px; line-height: 1.55; }
        .toolbar { position: sticky; top: 0; display: flex; justify-content: flex-end; gap: 8px; padding: 12px 24px; background: #064e3b; }
        .toolbar button, .toolbar a { font-family: Arial, sans-serif; font-size: 12px; padding: 8px 16px; border-radius: 6px; border: 0; cursor: pointer; text-decoration: none; }
        .toolbar button { background: #10b981; color: #fff; font-weight: 700; }
        .toolbar a { background: #fff; color: #064e3b; }
        .sheet { width: 210mm; min-height: 297mm; margin: 16px auto; background: #fff; padding: 18mm 16mm; box-shadow: 0 8px 30px rgba(0,0,0,.08); }
        .kop { display: flex; align-items: center; gap: 14px; border-bottom: 3px double #064e3b; padding-bottom: 10px; margin-bottom: 16px; }
        .logo { width: 54px; height: 54px; border-radius: 50%; background: #064e3b; color: #fff; display: flex; align-items: center; justify-content: center; font-family: Arial, sans-serif; font-weight: 800; font-size: 15px; letter-spacing: .5px; }
        .kop h1 { margin: 0; font-size: 17px; letter-spacing: .5px; color: #064e3b; font-family: Arial, sans-serif; }
        .kop p { margin: 1px 0 0; font-size: 11px; color: #4b5563; font-family: Arial, sans-serif; }
        h2.judul { text-align: center; margin: 18px 0 2px; font-size: 15px; text-decoration: underline; letter-spacing: .5px; }
        .nomor { text-align: center; margin: 0 0 18px; font-size: 12px; color: #374151; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .meta td.label { width: 150px; }
        .meta td.sep { width: 10px; }
        table.data { width: 100%; border-collapse: collapse; margin: 10px 0; }
        table.data th, table.data td { border: 1px solid #9ca3af; padding: 6px 8px; text-align: left; vertical-align: top; }
        table.data th { background: #ecfdf5; font-family: Arial, sans-serif; font-size: 11px; color: #064e3b; text-transform: uppercase; letter-spacing: .3px; }
        table.data tfoot td { background: #f9fafb; font-weight: 700; }
        .right { text-align: right; }
        .center { text-align: center; }
        .muted { color: #6b7280; }
        .badge { display: inline-block; padding: 1px 8px; border-radius: 999px; background: #d1fae5; color: #065f46; font-family: Arial, sans-serif; font-size: 10px; font-weight: 700; }
        .sign { display: flex; justify-content: space-between; gap: 30px; margin-top: 34px; page-break-inside: avoid; }
        .sign .box { width: 45%; text-align: center; }
        .sign .space { height: 70px; }
        .sign .name { font-weight: 700; text-decoration: underline; }
        .note { margin-top: 14px; font-size: 11px; border-left: 3px solid #10b981; padding: 6px 10px; background: #f0fdf4; }
        .footer { margin-top: 28px; border-top: 1px solid #e5e7eb; padding-top: 6px; font-size: 9.5px; color: #9ca3af; font-family: Arial, sans-serif; display: flex; justify-content: space-between; }
        @page { size: A4; margin: 10mm; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { width: auto; min-height: auto; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ url()->previous() }}">Kembali</a>
        <button onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
    <div class="sheet">
        <div class="kop">
            <div class="logo">BPT</div>
            <div>
                <h1>BRIGADE PERLINDUNGAN TANAMAN</h1>
                <p>Dinas Pertanian — Sistem Informasi Manajemen (SIM-BPT)</p>
                <p>Jl. Pertanian No. 1, Jawa Barat · sim-bpt.test</p>
            </div>
        </div>

        @yield('content')

        <div class="footer">
            <span>Dokumen dihasilkan oleh SIM-BPT pada {{ now()->format('d-m-Y H:i') }} WIB</span>
            <span>{{ $title ?? '' }}</span>
        </div>
    </div>
</body>
</html>
