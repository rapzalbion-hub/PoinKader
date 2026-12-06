<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $dataset['title'] }} — POIN KADER</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1E293B; margin: 20px; }
        .header { border-bottom: 2px solid #047857; padding-bottom: 10px; margin-bottom: 16px; }
        .header-table { width: 100%; border-collapse: collapse; margin: 0; }
        .header-table td { border: none; padding: 0; vertical-align: middle; background: transparent !important; }
        .header h1 { margin: 0 0 4px 0; font-size: 16px; color: #065F46; }
        .header p { margin: 0; font-size: 10px; color: #475569; }
        .meta { margin-bottom: 12px; font-size: 10px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background-color: #065F46; color: #FFFFFF; text-align: left; padding: 6px 8px; font-size: 10px; }
        td { border: 1px solid #CBD5E1; padding: 5px 8px; font-size: 10px; }
        tr:nth-child(even) td { background-color: #F8FAF7; }
        .footer { margin-top: 18px; font-size: 9px; color: #64748B; text-align: right; }
    </style>
</head>
<body>
    @php
        $logoFile = public_path('images/logo-ipnu-ippnu-nglarangan.png');
        $logoBase64 = file_exists($logoFile) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoFile)) : null;
    @endphp
    <div class="header">
        <table class="header-table">
            <tr>
                @if($logoBase64)
                    <td style="width:56px;padding-right:12px;">
                        <img src="{{ $logoBase64 }}" alt="Logo IPNU IPPNU" style="height:52px;width:auto;">
                    </td>
                @endif
                <td>
                    <h1>POIN KADER — {{ $dataset['title'] }}</h1>
                    <p>Sistem Apresiasi dan Monitoring Aktivitas Kader IPNU &amp; IPPNU Desa Nglarangan</p>
                </td>
            </tr>
        </table>
    </div>

    <div class="meta">
        <strong>Dicetak pada:</strong> {{ $generatedAt }}
        @if(!empty($filters['organization']))
            &nbsp;|&nbsp; <strong>Organisasi:</strong> {{ $filters['organization'] }}
        @endif
        @if(!empty($filters['start_date']) || !empty($filters['end_date']))
            &nbsp;|&nbsp; <strong>Rentang:</strong> {{ $filters['start_date'] ?? '...' }} s.d. {{ $filters['end_date'] ?? '...' }}
        @endif
    </div>

    <table>
        <thead>
            <tr>
                @foreach($dataset['columns'] as $col)
                    <th>{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($dataset['rows'] as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($dataset['columns']) }}" style="text-align:center;padding:14px;">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen dihasilkan otomatis oleh sistem POIN KADER — PR IPNU &amp; IPPNU Desa Nglarangan.
    </div>
</body>
</html>
