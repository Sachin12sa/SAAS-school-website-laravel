<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #222;
        }

        h2 {
            font-size: 14px;
            font-weight: 600;
            margin: 0 0 4px;
        }

        p {
            font-size: 10px;
            color: #666;
            margin: 0 0 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f1f1f1;
            padding: 6px 8px;
            text-align: left;
            font-weight: 600;
            font-size: 10px;
            border-bottom: 1px solid #ddd;
        }

        td {
            padding: 5px 8px;
            border-bottom: 1px solid #eee;
            font-size: 10px;
        }

        tr:nth-child(even) td {
            background: #fafafa;
        }
    </style>
</head>

<body>
    <h2>{{ $school }} — {{ ucfirst($filename) }}</h2>
    <p>Generated: {{ $date }}</p>
    <table>
        <thead>
            <tr>
                @foreach ($columns as $col)
                    <th>{{ $col }}</th>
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
</body>

</html>
