<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $report->title() }}</title>

    <style>
        @page { margin: 32px 36px 70px; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #0f172a;
        }

        h1 { margin: 0 0 8px; font-size: 16px; }

        .meta { margin-bottom: 14px; color: #475569; }
        .meta td { padding: 1px 6px 1px 0; }

        .data { width: 100%; border-collapse: collapse; }
        .data th,
        .data td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }
        .data th { background: #f1f5f9; font-weight: bold; }
        .data tr { page-break-inside: avoid; }

        .code { color: #64748b; font-size: 10px; }
        .empty { padding: 18px; text-align: center; color: #64748b; }

        .footer {
            position: fixed;
            bottom: -48px;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            font-size: 10px;
            color: #475569;
        }
    </style>
</head>

<body>
    <div class="footer">
        Dicetak pada {{ $printedAt->translatedFormat('j F Y, H:i T') }}
        &middot; Dicetak oleh {{ $printedBy }}
    </div>

    <h1>{{ $report->title() }}</h1>

    <table class="meta">
        <tr>
            <td>{{ $report->periodLabel() }}</td>
            <td>: {{ $periodText }}</td>
        </tr>

        @if ($search !== '')
            <tr>
                <td>Pencarian</td>
                <td>: {{ $search }}</td>
            </tr>
        @endif
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>Nama</th>

                @foreach ($columns as $column)
                    <th>{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>

        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>
                        <strong>{{ $row['name'] }}</strong><br>
                        <span class="code">{{ $row['employee_code'] }}</span>
                    </td>

                    @foreach ($columns as $column)
                        @php
                            $value = $row[$column['key']] ?? null;
                            $caption = $value !== null && isset($column['caption'])
                                ? \App\Support\Attendance\AttendanceSource::label($row[$column['caption']] ?? null)
                                : null;
                        @endphp

                        <td>
                            {{ $value ?? '—' }}
                            @if ($caption !== null)
                                <br><span class="code">{{ $caption }}</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) + 1 }}" class="empty">
                        Tidak ada data untuk filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>