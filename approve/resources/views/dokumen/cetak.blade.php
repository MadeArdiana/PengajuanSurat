<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: dark)">
    <title>Dokumen Pengajuan #{{ $pengajuan->id }}</title>
    <style>
        * { box-sizing: border-box; }
        html {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #111827;
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.5;
        }
        body {
            margin: 20mm 14mm 16mm 14mm;
        }
        .page {
            width: auto;
            padding: 0;
        }
        .kop {
            text-align: center;
            border-bottom: 4px double #111827;
            padding-bottom: 14px;
            margin-bottom: 6px;
        }
        .kop-row { display: table; width: 100%; table-layout: fixed; }
        .kop-cell-logo { display: table-cell; width: 17%; vertical-align: middle; text-align: left; }
        .kop-cell-text { display: table-cell; width: 66%; vertical-align: middle; text-align: center; }
        .kop-cell-spacer { display: table-cell; width: 17%; }
        .kop-logo { max-height: 76px; max-width: 100px; display: block; margin: 0; }
        .kop-instansi {
            font-size: 22pt;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0;
        }
        .kop-alamat { font-size: 11pt; margin: 2px 0 0; }
        .kop-kontak { font-size: 10.5pt; margin: 2px 0 0; color: #374151; word-break: break-word; }
        .judul {
            text-align: center;
            font-size: 15pt;
            font-weight: 700;
            text-decoration: underline;
            margin: 2px 0 22px;
        }
        .intro { margin: 0 0 10px; }
        .menu-intro { margin: 18px 0 6px; }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0 10px;
            min-width: 0;
        }
        table.data td, table.data th {
            border: 1px solid #374151;
            padding: 6px 8px;
            vertical-align: top;
            text-align: left;
            word-break: break-word;
        }
        table.data th {
            background: #f3f4f6;
            font-weight: 700;
        }
        .data-list { margin: 4px 0 10px; }
        .data-row { margin: 0 0 3px; }
        .data-label { display: inline-block; width: 180px; font-weight: 700; }
        .menu-table th, .menu-table td { text-align: left; }
        .menu-table .col-center { text-align: center; }
        .checkbox {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 14pt;
            line-height: 1.2;
            vertical-align: middle;
        }
        .menu-cat { font-weight: 700; }
        .menu-app { padding-left: 12px; }
        .menu-cat-row td { border-bottom: 1px solid #d1d5db; }
        .fixed { table-layout: fixed; }
        .ttd-area {
            margin-top: 36px;
            width: 100%;
        }
        .ttd-row {
            display: table;
            width: 100%;
            table-layout: fixed;
        }
        .ttd-row + .ttd-row {
            margin-top: 28px;
        }
        .ttd-col {
            display: table-cell;
            width: 33.333%;
            text-align: center;
            font-size: 11.5pt;
            vertical-align: bottom;
            padding: 0 6px;
            word-break: break-word;
        }
        .barcode {
            max-width: 150px;
            max-height: 60px;
            width: auto;
            height: auto;
            margin: 6px auto;
            display: block;
        }
        .signature {
            max-width: 150px;
            max-height: 60px;
            width: auto;
            height: auto;
            margin: 6px auto;
            display: block;
        }
        .ttd-name { margin-top: 6px; text-decoration: underline; font-weight: 700; }
        .ttd-role { font-size: 10.5pt; margin-top: 2px; }
        .ttd-word { font-weight: 700; margin-bottom: 4px; }
        .ttd-header { display: table; width: 100%; min-height: 42px; }
        .ttd-header-row { display: table-row; }
        .ttd-header-cell { display: table-cell; height: 21px; vertical-align: middle; }
        .ttd-date { font-size: 11pt; margin-bottom: 4px; }
        .ttd-instansi { font-size: 10.5pt; }
        .placeholder {
            display: inline-block;
            width: 150px;
            height: 60px;
            border: 1px dashed #9ca3af;
            color: #6b7280;
            font-size: 9pt;
            line-height: 60px;
            margin: 6px auto;
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="kop">
            <div class="kop-row">
                @if ($logoData)
                    <div class="kop-cell-logo">
                        <img src="{{ $logoData }}" alt="Logo" class="kop-logo">
                    </div>
                @endif
                <div class="kop-cell-text">
                    <p class="kop-instansi">{{ $kop['instansi'] }}</p>
                    <p class="kop-alamat">{{ $kop['alamat'] }}@if ($kop['telepon']) - Telp/HP: {{ $kop['telepon'] }} @endif</p>
                    @if ($kop['email'] || $kop['website'])
                        <p class="kop-kontak">
                            @if ($kop['email']) Email: {{ $kop['email'] }} @endif
                            @if ($kop['website']) {{ $kop['email'] ? ' - ' : '' }}{{ $kop['website'] }} @endif
                        </p>
                    @endif
                </div>
                @if ($logoData)
                    <div class="kop-cell-spacer"></div>
                @endif
            </div>
        </div>

        <p class="judul">SURAT PERSETUJUAN PEMBUKAAN AKSES APLIKASI</p>

        <p class="intro">Yang bertandatangan dibawah ini:</p>

        <div class="data-list">
            <p class="data-row"><span class="data-label">Nama</span> : {{ $pengajuan->user->name }}</p>
            <p class="data-row"><span class="data-label">No. KTP / NIK</span> : {{ $pengajuan->user->nik ?? '—' }}</p>
            <p class="data-row"><span class="data-label">Bagian / Departemen</span> : {{ $pengajuan->user->departemen ?? '—' }}</p>
            <p class="data-row"><span class="data-label">Jabatan</span> : {{ $pengajuan->user->jabatan ?? '—' }}</p>
            <p class="data-row"><span class="data-label">Username</span> : {{ $pengajuan->user->username ?? '—' }}</p>
        </div>

        <p class="menu-intro">Dengan ini melampirkan kebutuhan akses menu untuk CBS sebagai berikut:</p>

        <table class="data menu-table">
            <thead>
                <tr>
                    <th class="col-center" style="width:40px;">No</th>
                    <th style="width:120px;">Menu</th>
                    <th>Sub-Menu</th>
                    <th class="col-center" style="width:110px;">Checklist</th>
                </tr>
            </thead>
            <tbody>
                @php $no = 1; @endphp
                @foreach ($categories as $category)
                    <tr class="menu-cat-row">
                        <td class="col-center">{{ $no++ }}</td>
                        <td class="menu-cat">{{ $category->name }}</td>
                        <td></td>
                        <td></td>
                    </tr>
                    @foreach ($category->apps as $app)
                        @foreach ($app->subApps as $sub)
                            <tr>
                                <td class="col-center"></td>
                                @if ($loop->first)
                                    <td class="menu-app">{{ $app->name }}</td>
                                @else
                                    <td></td>
                                @endif
                                <td>{{ $sub->name }}</td>
                                <td class="col-center">
                                    <span class="checkbox">@if (in_array($sub->id, $subSelected))&#10003;@endif</span>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                @endforeach
            </tbody>
        </table>

        @php
            $approvedAtasan = $pengajuan->atasan
                ->filter(fn ($a) => $a->pivot->approved_at)
                ->values();

            $signRows = \App\Support\SignatureLayout::rows($approvedAtasan, [
                'columns' => $ttdColumns ?? null,
                'order' => $ttdOrder ?? null,
            ]);
        @endphp

        @if ($ttdPositions)
            {{-- Absolute positioning mode --}}
            @php
                $absoluteCells = \App\Support\SignatureLayout::absoluteCells($approvedAtasan, $ttdPositions);
            @endphp
            <div class="ttd-canvas" style="position:relative; width:100%; height:100mm;">
                @foreach ($absoluteCells as $cell)
                    <div class="ttd-cell" style="position:absolute; left:{{ $cell['x'] }}%; top:{{ $cell['y'] }}%; width:33%; max-width:180px; text-align:center; transform:translate(-50%, -50%);">
                        @if ($cell['t'] === 'pengaju')
                            <div class="ttd-date">
                                @if ($kop['kota']) {{ $kop['kota'] }}, @endif
                                {{ $pengajuan->approved_direksi_at?->translatedFormat('d F Y') }}
                            </div>
                            @if ($userSignatureData)
                                <img class="signature" src="{{ $userSignatureData }}" alt="Tanda tangan {{ $pengajuan->user->name }}">
                            @else
                                <span class="placeholder">Barcode</span>
                            @endif
                            <div class="ttd-name">{{ $pengajuan->user->name }}</div>
                            <div class="ttd-role">{{ $pengajuan->user->jabatan ?: 'Pengaju' }}</div>
                        @elseif ($cell['t'] === 'direktur')
                            <div class="ttd-header">
                                <div class="ttd-header-row">
                                    <div class="ttd-header-cell"><span class="ttd-word">Mengetahui,</span></div>
                                </div>
                                <div class="ttd-header-row">
                                    <div class="ttd-header-cell"><span class="ttd-instansi">{{ $kop['instansi'] }}</span></div>
                                </div>
                            </div>
                            @if ($direkturBarcode)
                                <img class="barcode" src="{{ $direkturBarcode }}" alt="Barcode {{ $pengajuan->direktur?->name }}">
                            @else
                                <span class="placeholder">Barcode</span>
                            @endif
                            <div class="ttd-name">{{ $pengajuan->direktur?->name ?? 'Direktur' }}</div>
                            <div class="ttd-role">{{ $pengajuan->direktur?->jabatan ?: 'Direktur' }}</div>
                        @else
                            <div class="ttd-header">
                                <div class="ttd-header-row">
                                    <div class="ttd-header-cell"></div>
                                </div>
                                <div class="ttd-header-row">
                                    <div class="ttd-header-cell"><span class="ttd-word">Menyetujui,</span></div>
                                </div>
                            </div>
                            @if ($atasanBarcodes->get($cell['m']->pivot->barcode))
                                <img class="barcode" src="{{ $atasanBarcodes->get($cell['m']->pivot->barcode) }}" alt="Barcode {{ $cell['m']->name }}">
                            @else
                                <span class="placeholder">Barcode</span>
                            @endif
                            <div class="ttd-name">{{ $cell['m']->name }}</div>
                            <div class="ttd-role">{{ $cell['m']->jabatan ?: 'Atasan' }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            {{-- Grid layout (existing) --}}
            <div class="ttd-area">
                @foreach ($signRows as $row)
                    <div class="ttd-row">
                        @foreach ($row as $cell)
                            @if (!$cell)
                                <div class="ttd-col"></div>
                            @elseif ($cell['t'] === 'pengaju')
                                <div class="ttd-col">
                                    <div class="ttd-date">
                                        @if ($kop['kota']) {{ $kop['kota'] }}, @endif
                                        {{ $pengajuan->approved_direksi_at?->translatedFormat('d F Y') }}
                                    </div>
                                    @if ($userSignatureData)
                                        <img class="signature" src="{{ $userSignatureData }}" alt="Tanda tangan {{ $pengajuan->user->name }}">
                                    @else
                                        <span class="placeholder">Barcode</span>
                                    @endif
                                    <div class="ttd-name">{{ $pengajuan->user->name }}</div>
                                    <div class="ttd-role">{{ $pengajuan->user->jabatan ?: 'Pengaju' }}</div>
                                </div>
                            @elseif ($cell['t'] === 'direktur')
                                <div class="ttd-col">
                                    <div class="ttd-header">
                                        <div class="ttd-header-row">
                                            <div class="ttd-header-cell"><span class="ttd-word">Mengetahui,</span></div>
                                        </div>
                                        <div class="ttd-header-row">
                                            <div class="ttd-header-cell"><span class="ttd-instansi">{{ $kop['instansi'] }}</span></div>
                                        </div>
                                    </div>
                                    @if ($direkturBarcode)
                                        <img class="barcode" src="{{ $direkturBarcode }}" alt="Barcode {{ $pengajuan->direktur?->name }}">
                                    @else
                                        <span class="placeholder">Barcode</span>
                                    @endif
                                    <div class="ttd-name">{{ $pengajuan->direktur?->name ?? 'Direktur' }}</div>
                                    <div class="ttd-role">{{ $pengajuan->direktur?->jabatan ?: 'Direktur' }}</div>
                                </div>
                            @else
                                <div class="ttd-col">
                                    <div class="ttd-header">
                                        <div class="ttd-header-row">
                                            <div class="ttd-header-cell"></div>
                                        </div>
                                        <div class="ttd-header-row">
                                            <div class="ttd-header-cell"><span class="ttd-word">Menyetujui,</span></div>
                                        </div>
                                    </div>
                                    @if ($atasanBarcodes->get($cell['m']->pivot->barcode))
                                        <img class="barcode" src="{{ $atasanBarcodes->get($cell['m']->pivot->barcode) }}" alt="Barcode {{ $cell['m']->name }}">
                                    @else
                                        <span class="placeholder">Barcode</span>
                                    @endif
                                    <div class="ttd-name">{{ $cell['m']->name }}</div>
                                    <div class="ttd-role">{{ $cell['m']->jabatan ?: 'Atasan' }}</div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</body>
</html>