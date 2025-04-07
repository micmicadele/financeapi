<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Ledger</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 10px;
            padding: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th,
        td {
            padding: 12px;
            border: 1px solid #ddd;
        }

        th {
            text-align: center;
        }

        td {
            text-align: right;
        }

        td.text-left {
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .highlight {
            font-weight: bold;
        }

        .totals-row td {
            font-weight: bold;
            font-size: 11px;
            border-bottom: 0px;
            border-left: 0px;
            border-right: 0px;
        }

        .header-info {
            margin: 0;
            padding: 0;
            text-align: center;
        }

        .header-info h4 {
            margin: 0;
            padding: 3px 0;

        }

        footer {
            position: absolute;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 50px;
            width: 100%;
        }

        @media print {
            body {
                font-size: 9px;
            }

            th,
            td {
                padding: 8px;
            }

            .page-break {
                display: block;
                margin-top: 50px;
            }

            table {
                border-collapse: collapse;
                page-break-inside: auto;
            }

            th {
                text-align: center;
                background-color: #f2f2f2;
            }

            td {
                text-align: right;
            }
        }

        th {
            font-size: 12px;
        }

        td {
            font-size: 11px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        th.balance-column,
        td.balance-column {
            min-width: 80px;
            text-align: right;
        }
    </style>
</head>

<body>

    @php
        $currentAccount = null;
        $totalDebit = 0;
        $totalCredit = 0;
        $prevgl = '';
        $rowCount = 0;
    @endphp

    @if ($download != 'true')


        <h4>{{ 'DOWNLOAD' }}</h4>

        @foreach ($body as $row)
            @php
                $current_key = $row['acctcode'];
                $divisible = $row['divisible'];
                $filtered_body = array_filter($body, function ($item) use ($row) {
                    return isset($item['cnter']) && $item['cnter'] === ($row['cnter']);
                });
            @endphp

            @if ($row['acctcode'] != $prevgl)
                @if ($divisible == 0 || $divisible == 1.5)
                    <div>
                        <tr>
                            <td>
                                <form action="{{ url('/api/fs/downloadGLTrans') }}" method="POST" target="sample">
                                    @csrf

                                    <!-- Include only filtered rows with 'cnter' -->
                                    <input type="hidden" name="data" value="{{ json_encode(array_values($filtered_body)) }}">
                                    <button type="submit"
                                        style="font-size: 9px; width: 68px; background: none; color: black; cursor: pointer;">
                                        PAGE {{ $row['cnter'] }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    </div>
                @endif
            @endif

            @php
                $prevgl = $current_key;
            @endphp
        @endforeach

    @endif

    <div class="header-info">
        <h4>{{ $header['branch_details']['BrLoc'] }}</h4>
        <h4>{{ $header['cut_off_date'] }}</h4>
    </div>
    @foreach($body as $row)
        <!-- Check if the account has changed -->
        @if($currentAccount !== $row['acctname'])

            @if($currentAccount !== null)
                @php
                    $rowCount++;
                @endphp
                <!-- Add totals for the previous account -->
                <tr class="totals-row">
                    <td colspan="3" class="text-right">TOTAL :</td>
                    <td>{{ number_format($totalDebit, 2) }}</td>
                    <td>{{ number_format($totalCredit, 2) }}</td>
                    <td>&nbsp;</td>
                </tr>
                </tbody>
                </table>

                @if ($rowCount >= 3)
                    <div style="page-break-after: always"></div>
                    @php
                        $rowCount = 0;
                    @endphp
                @endif


            @endif

            <!-- Start a new table for the new account -->
            @php
                $currentAccount = $row['acctname'];
                $totalDebit = 0;
                $totalCredit = 0;
            @endphp

            <table>
                <thead>
                    <tr>
                        <th colspan='6'
                            style="border:none; text-align:center; font-size:14px; padding-top: 10mm; padding-bottom: 5mm;">
                            Account Title: {{ $row['acctname'] . ' [ ' . $row['acctcode'] . ' ] ' }}
                        </th>
                    </tr>

                    <tr style="font-size: 12px;">
                        <th>Date</th>
                        <th>Ref. No.</th>
                        <th>Description</th>
                        <th>Debit</th>
                        <th>Credit</th>
                        <th class="balance-column">Balance</th>
                    </tr>
                </thead>
                <tbody>
        @endif

                @php
                    $totalDebit += $row['debit'];
                    $totalCredit += $row['credit'];
                @endphp

                <tr style="font-size: 11px;">
                    <td style="text-align:left;border-bottom:none;">{{ $row['refdate'] }}</td>
                    <td style=" text-align:left">
                        @if ($row['refno'] !== 'FORWARDED BALANCE')
                            <form action=" {{ url('/api/fs/openGLTransRef') }}" method="POST"
                                target="General Ledger Transaction">
                                @csrf
                                <input type="hidden" name="brcode" value="{{ $row['brcode'] }}">
                                <input type="hidden" name="acctcode" value="{{ $row['acctcode'] }}">
                                <input type="hidden" name="refno" value="{{ $row['refno'] }}">
                                <input type="hidden" name="acctname" value="{{ $row['acctname'] }}">
                                <input type="hidden" name="dateFrom" value="{{ $row['dateFrom'] }}">
                                <input type="hidden" name="dateTo" value="{{ $row['dateTo'] }}">
                                <button type="submit" style="border: none; background: none; color: #007bff; cursor: pointer;">
                                    {{ $row['refno'] }}
                                </button>
                            </form>
                        @else
                            {{ $row['refno'] }}
                        @endif
                    </td>
                    <td style="text-align:left">{{ $row['particulars'] }}</td>
                    <td>{{ number_format($row['debit'], 2) }}</td>
                    <td>{{ number_format($row['credit'], 2) }}</td>
                    <td class="balance-column">{{ number_format($row['balance'], 2) }}</td>

                    </tr>
                    @if ($rowCount % 3 === 0)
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
                    @endif

    @endforeach

            <!-- Add final totals -->
            <tr class="totals-row">
                <td colspan="3" class="text-right">TOTAL</td>
                <td>{{ number_format($totalDebit, 2) }}</td>
                <td>{{ number_format($totalCredit, 2) }}</td>
                <td>&nbsp;</td>
            </tr>
        </tbody>
    </table>

</body>


</html>
