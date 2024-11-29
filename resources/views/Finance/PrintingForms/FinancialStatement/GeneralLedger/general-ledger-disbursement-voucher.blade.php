<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Ledger</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #333;
        }

        h4 {
            margin: 10px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 10px;
            font-size: 0.9rem;
        }

        th {
            background-color: #f4f4f4;
            text-align: center;
        }

        td {
            text-align: right;
        }

        td.text-left {
            text-align: left;
        }

        td.text-center {
            text-align: center;
        }

        a {
            color: #007bff;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        .totals-row {
            font-weight: bold;
            border-top: 2px solid #000;
        }

        .page-break {
            page-break-before: always;
            margin-top: 50px;
        }

        .center-text {
            text-align: center;
        }

        @media print {
            body {
                margin: 0;
            }

            .page-break {
                display: block;
            }
        }
    </style>
</head>

<body>
    @php
        $currentAccount = null;
        $totalDebit = 0;
        $totalCredit = 0;
    @endphp

    <th> {{$body['acctname']}}</th>

</body>

</html>
