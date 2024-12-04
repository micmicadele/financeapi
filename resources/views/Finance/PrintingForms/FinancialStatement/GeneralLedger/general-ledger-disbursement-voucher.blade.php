<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Ledger</title>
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
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        main {
            flex: 1;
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
            font-size: 11px;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .totals-row {
            font-weight: bold;
        }

        header,
        footer {
            text-align: center;
            margin-bottom: 20px;
        }

     footer {
        border-top: 1px solid #000;
        padding: 10px 0;
        text-align: center;
        background-color: #f8f9fa; /* Light gray background for visibility */
    }

    .footer-content {
        font-size: 0.9rem;
    }
                .header-logo {
            position: absolute;
            width: 80mm;
            height: 12mm;
            top: 15mm;
        }

        .header-logo img {
            width: 250px;
            height: 70px;
        }

        .header-refno {
            position: absolute;
            width: 100mm;
            text-align: right;
            right: 5mm;
            top: 15mm;
        }

        .header-branch {
            left: 3mm;
            position: absolute;
            width: 150mm;
            text-align: left;
            top: 35mm;
        }

        .branch-address {
            font-size: 8px;
            margin: 0;
        }

        .header-details {
            width: 100%;
            margin-top: 110px;
        }
    </style>
</head>

<body>
    <header>
        <h2 class="highlight-header">DISBURSEMENT VOUCHER</h2>
        <div class="header-logo">
            <img src="eg_logo.png" alt="Logo" />
        </div>
        <div class="header-refno">
            <h2><strong>No. {{ $data['dvnumber'] }}</strong></h2>
        </div>
        <div class="header-branch">
            <strong>{{ strtoupper($header['brloc']) }}</strong><br />
            <p class="branch-address">{{ strtoupper($header['address']) }}</p>
        </div>
    </header>

    <main>
        <table class="header-details">
            <tr>
                <th>Date Prepared :</th>
                <td>{{ $data['dvdate'] }}</td>
            </tr>
            <tr>
                <th>Payee :</th>
                <td>{{ $data['payee'] }}</td>
            </tr>
            <tr>
                <th>Due Date :</th>
                <td>{{ $data['duedate'] }}</td>
            </tr>
            <tr>
                <th>Terms :</th>
                <td>{{ $data['terms'] }}</td>
            </tr>
            <tr>
                <th>Particulars :</th>
                <td>{{ $data['particulars'] }}</td>
            </tr>
        </table>

        <table class="details-table">
            <thead>
                <tr>
                    <th>Account Code</th>
                    <th>Account Title</th>
                    <th>Debit</th>
                    <th>Credit</th>
                </tr>
            </thead>
            <tbody>
                @php
$total_debit = 0;
$total_credit = 0;
                @endphp

                @foreach($details as $row)
                <tr>
                    <td>{{ $row['acctcode'] ?? '-' }}</td>
                    <td>{{ $row['acctname'] ?? '-' }}</td>
                    <td class="text-right">{{ isset($row['debit']) ? number_format($row['debit'], 2) : '-' }}</td>
                    <td class="text-right">{{ isset($row['credit']) ? number_format($row['credit'], 2) : '-' }}</td>
                </tr>
                @php
    $total_debit += $row['debit'] ?? 0;
    $total_credit += $row['credit'] ?? 0;
                @endphp
                @endforeach

                <tr class="totals-row">
                    <td colspan="2" class="text-right">TOTAL</td>
                    <td class="text-right">{{ number_format($total_debit, 2) }}</td>
                    <td class="text-right">{{ number_format($total_credit, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </main>

    <footer>
        @include('Finance.components.page-footer', ['footer_details' => []])
    </footer>
</body>

</html>

    </style>
</head>

<body>

    <header>
        <h2 class="highlight-header">DISBURSEMENT VOUCHER</h2>

        <div class="header-logo">
            <img src="eg_logo.png" alt="Logo" />
        </div>

        <div class="header-refno">
            <h2><strong>No. {{ $data['dvnumber'] }}</strong></h2>
        </div>

        <div class="header-branch">
            <strong>{{ strtoupper($header['brloc']) }}</strong><br />
            <p class="branch-address">{{ strtoupper($header['address']) }}</p>
        </div>
    </header>

    <main>
        <table class="header-details">
            <tr>
                <th text-align="left">Date Prepared :</th>
                <td>{{ $data['dvdate'] }}</td>
            </tr>
            <tr>
                <th>Payee :</th>
                <td>{{ $data['payee'] }}</td>
            </tr>
            <tr>
                <th>Due Date :</th>
                <td>{{ $data['duedate'] }}</td>
            </tr>
            <tr>
                <th>Terms :</th>
                <td>{{ $data['terms'] }}</td>
            </tr>
            <tr>
                <th>PARTICULARS </th>
                <th>{{$data['particulars']}}</th>

            </tr>
        </table>

        @php
$total_debit = 0;
$total_credit = 0;
        @endphp
        <!-- Header-->
        <table class="details-table">
            <thead>
                <tr>
                    <th>Account Code</th>
                    <th>Account Title</th>
                    <th>Debit</th>
                    <th>Credit</th>
                </tr>
            </thead>

            <tbody>
                <!-- Table Content-->
                @foreach($details as $row)
                            <tbody>
                                <tr>
                                    <td>{{ $row['acctcode'] ?? '-' }}</td>
                                    <td>{{ $row['acctname'] ?? '-' }}</td>
                                    <td class="text-right">
                                        {{ isset($row['debit']) && $row['debit'] > 0 ? number_format($row['debit'], 2) : '-' }}
                                    </td>
                                    <td class="text-right">
                                        {{ isset($row['credit']) && $row['credit'] > 0 ? number_format($row['credit'], 2) : '-' }}
                                    </td>
                                </tr>
                            </tbody>
                            @php
    $total_debit += $row['debit'] ?? 0;
    $total_credit += $row['credit'] ?? 0;
                            @endphp
                @endforeach

            <!-- Total-->
            <tr>
                <td class="text-right" colspan=2>TOTAL </td>
                <td class="text-right">{{number_format($total_debit)}}</td>
                <td class="text-right">{{number_format($total_credit)}}</td>
            </tr>

            <tr>
                <th>PAYMENT RECEIVED BY</th>
                <th>CHECK DATE</th>
                <th>BANK NAME</th>
                <th>CHECK NUMBER</th>
            </tr>

            </tbody>
        </table>
    </main>
<footer>
    <table style="width:100%; border-top: solid 1px #000;">
        <tr>
            <td style="text-align: left; width: 50%; font-size:9px;">
                <b>
                    Finance v2 | {{ $header['brloc'] }} | {{ 'print_name' }} | {{ 'covered_period' }}
                </b>
            </td>
            <td style="text-align: right; width: 50%; font-size:9px;">
                <strong class="page-number"></strong>
            </td>
        </tr>
    </table>
</footer>
    </body>
</html>
