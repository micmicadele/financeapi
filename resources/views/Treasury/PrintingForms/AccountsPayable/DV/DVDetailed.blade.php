<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>DV Detailed {{ $dvDetails->dvnumber }}</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 10px 10px;
        }


        th {
            border: 2px solid black;
            border-collapse: collapse;
            font-size: 11px;
            text-align: center;
        }

        td {
            font-size: 10px;
        }

        footer {
            position: fixed;
            bottom: 10px;
            left: 0px;
            right: 0px;
            height: 20px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>


<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <header>
            <table style="width: 100%;">
                <tr>
                    <td
                        style="background-color:#999999; text-align: left; font-size: 14px; font-weight: bold; padding-left:15px; ">
                        DETAILED DISBURSEMENT VOUCHER - NO. {{ $dvDetails->dvnumber }} OF
                        {{ strtoupper(trim($dvDetails->BrLoc)) }}
                    </td>
                </tr>
            </table>
        </header>

        <table style="width: 100%; margin-top:5mm; font-size:12px;">
            <tr>
                <th style="width:10%;">
                    ACCOUNT CODE
                </th>
                <th style="width:20%;">
                    ACCOUNT NAME
                </th>
                <th style="width:20%;">
                    TAXPAYER
                </th>
                <th style="width:20%;">
                    DETAILS
                </th>
                <th style="width:10%;">
                    GROSS
                </th>
                <th style="width:10%;">
                    DEBIT
                </th>
                <th style="width:10%;">
                    CREDIT
                </th>
            </tr>

            @php
                $rowCount = 0;
            @endphp

            @foreach ($body as $acc)
                @php
                    //check whichever is highest then add it to row count
                    $name = max(1, ceil(strlen($acc['acctname']) / 28));
                    $taxpayer = max(1, ceil(strlen($acc['taxpayer']) / 28));
                    $detail = max(1, ceil(strlen($acc['detail']) / 28));

                    $rowCount += max($name, $taxpayer, $detail);
                @endphp

                @if ($rowCount >= 40)
        </table>
        <footer>
            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr>
                    <td style='text-align: left; width: 80%; font-size:9px;'>
                        Flow | Run Date: <b>{{ date('j-F Y h:i a') }}</b>
                    </td>
                    <td style="text-align: right; width: 20%; font-size:9px;">
                        <strong class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>
        <div style="page-break-after: always;"></div>
        @php
            $rowCount = 0;
        @endphp
        <header>
            <table style="width: 100%;">
                <tr>
                    <td
                        style="background-color:#999999; text-align: left; font-size: 14px; font-weight: bold; padding-left:15px; ">
                        DETAILED DISBURSEMENT VOUCHER - NO. {{ $dvDetails->dvnumber }} OF
                        {{ strtoupper(trim($dvDetails->BrLoc)) }}
                    </td>
                </tr>
            </table>
        </header>
        <table style="width: 100%; margin-top:5mm; font-size:12px;">
            <tr>
                <th style="width:10%;">
                    ACCOUNT CODE
                </th>
                <th style="width:20%;">
                    ACCOUNT NAME
                </th>
                <th style="width:20%;">
                    TAXPAYER
                </th>
                <th style="width:20%;">
                    DETAILS
                </th>
                <th style="width:10%;">
                    GROSS
                </th>
                <th style="width:10%;">
                    DEBIT
                </th>
                <th style="width:10%;">
                    CREDIT
                </th>
            </tr>
            @endif
            <tr>
                <td style="text-align: left;">{{ $acc['acctcode'] }} </td>
                <td style="text-align: left;">{{ $acc['acctname'] }}</td>
                <td style="text-align: left;">{{ $acc['taxpayer'] }}</td>
                <td style="text-align: left;">{{ $acc['detail'] }}</td>
                <td style="text-align: right;">{{ $acc['gross'] > 0 ? number_format($acc['gross'], 2) : '' }}</td>
                <td style="text-align: right;">{{ $acc['debit'] > 0 ? number_format($acc['debit'], 2) : '' }}</td>
                <td style="text-align: right;">{{ $acc['credit'] > 0 ? number_format($acc['credit'], 2) : '' }}</td>
            </tr>
            @endforeach

            <tr>
                <td colspan="5" style="text-align: right;">T O T A L</td>
                <td style="text-align: right; border-top:1px solid black;">
                    {{ array_sum(array_column($body, 'debit')) > 0 ? number_format(array_sum(array_column($body, 'debit')), 2) : '' }}
                </td>
                <td style="text-align: right; border-top:1px solid black;">
                    {{ array_sum(array_column($body, 'credit')) > 0 ? number_format(array_sum(array_column($body, 'credit')), 2) : '' }}
                </td>
            </tr>
        </table>


        <footer>
            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr>
                    <td style='text-align: left; width: 80%; font-size:9px;'>
                        Flow | Run Date: <b>{{ date('j-F Y h:i a') }}</b>
                    </td>
                    <td style="text-align: right; width: 20%; font-size:9px;">
                        <strong class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>
    </page>
</body>

</html>
