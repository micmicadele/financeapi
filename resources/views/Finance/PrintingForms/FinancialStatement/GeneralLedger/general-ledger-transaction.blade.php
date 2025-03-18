<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title> {{ strtoupper($header['branch_details']->BrLoc) }} | GENERAL LEDGER TRANSACTIONS
    {{ strtoupper($header['cut_off_date']) }}
</title>


<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        header {
            position: fixed;
            top: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <page backtop="50mm" height="8" backbottom="5mm" height="8" backleft="1mm" height="8" backright="1mm" height="8">

        @include('Finance.PrintingForms.FinancialStatement.GeneralLedger.components.gl-header-main', [
    'header' => $header,
])

        @php
            $total_dr = 0;
            $total_cr = 0;
        @endphp

        <table style="font-size:11px; position:relative; width:100%; height:7mm; left:0mm; top:25mm; color:#222;">

            @if (count($body['ARR']['data']) > 0)
                    @foreach ($body['ARR']['data'] as $row)
                            @php
                                $total_dr += $row['debit'];
                                $total_cr += $row['credit'];
                                $balance = ($row['bbdr'] ?? 0) - ($row['bbcr'] ?? 0);
                                $balance += $row['debit'] - $row['credit'];
                            @endphp

                            <tr>
                                <td>{{ $row['acctcode'] }}</td>
                                <td>{{ $row['acctname'] }}</td>
                                <td>{{ $row['refno'] }}</td>
                                <td>{{ $row['refdate'] }}</td>
                                <td>{{ $row['particulars'] }}</td>
                                <td class="text-right">{{ number_format($row['debit'], 2) }}</td>
                                <td class="text-right">{{ number_format($row['credit'], 2) }}</td>
                                <td class="text-right">{{ number_format($balance, 2) }}</td>
                            </tr>
                    @endforeach
            @endif

        </table>

    <footer>
        <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
            <tr>
                <td style='text-align: left; width: 50%; font-size:9px;'>
                    <b>{{ date('j-F Y h:i a') }}</b>
                </td>
                <td style="text-align: right; width: 50%; font-size:9px;">
                    <strong class="page-number"></strong>
                </td>
            </tr>
        </table>
    </footer>

    </page>
</body>

</html>
