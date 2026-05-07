<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: sans-serif;
            font-size: 12px;
            padding: 20px
        }

        h2 {
            font-size: 16px;
            margin: 0 0 4px
        }

        p {
            font-size: 11px;
            color: #666;
            margin: 0 0 16px
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        th {
            background: #f5f5f5;
            padding: 7px 10px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #ddd
        }

        td {
            padding: 6px 10px;
            border-bottom: 1px solid #eee
        }

        @media print {
            .no-print {
                display: none
            }
        }
    </style>
</head>

<body>
    <div class="no-print" style="margin-bottom:16px">
        <button onclick="window.print()">Print</button>
        <button onclick="window.close()">Close</button>
    </div>
    <h2>{{ $school }} — {{ $title }}</h2>
    <p>{{ now()->format('d M Y, H:i') }}</p>
    <table>
        <thead>
            <tr>
                @foreach ($columns as $c)
                    <th>{{ $c }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $row)
                <tr>
                    @foreach (is_array($row) ? $row : $row->toArray() as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    <script>
        window.onload = () => window.print()
    </script>
</body>

</html>
