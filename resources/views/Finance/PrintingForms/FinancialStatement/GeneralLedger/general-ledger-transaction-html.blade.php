<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Ledger</title>
    <style>
        body {
            font-family: Arial, sans-serif;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table,
        th,
        td {
            border: 1px solid black;
        }

        th,
        td {
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
        }
    </style>
</head>

<body>
    <h3>{{ $header['cut_off_date'] }}</h3>
    <h4>Branch: {{ $header['branch_details']['name'] }}</h4>

    <table>
        <thead>
            <tr>
                <th>Account Code</th>
                <th>Account Name</th>
                <th>Reference No</th>
                <th>Reference Date</th>
                <th>Particulars</th>
                <th>Debit</th>
                <th>Credit</th>
            </tr>
        </thead>
        <tbody>
            @foreach($body as $row)
                <tr>
                    <td>{{ $row['acctcode'] }}</td>
                    <td>{{ $row['acctname'] }}</td>
                    <td>
                        <a href="{{ url('/reference/details', ['refno' => $row['refno']]) }}" target="_blank">
                            {{ $row['refno'] }}
                        </a>
                    </td>
                    <td>{{ $row['refdate'] }}</td>
                    <td>{{ $row['particulars'] }}</td>
                    <td>{{ number_format($row['debit'], 2) }}</td>
                    <td>{{ number_format($row['credit'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>