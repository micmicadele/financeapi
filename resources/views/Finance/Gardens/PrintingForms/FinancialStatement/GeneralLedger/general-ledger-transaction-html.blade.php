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
            padding: 0;
            background-color: #f9f9f9;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            align-items: center;
        }

        table {
            width: 100%;
            max-width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;

        }

        th,
        td {
            padding: 12px;
            border: 1px solid #ddd;
            word-wrap: break-word;
        }

        th {
            background-color: #f2f2f2;
            text-align: center;
        }

        td {
            text-align: right;
        }

        td.text-left {
            text-align: left;
        }

        .highlight {
            font-weight: bold;
        }

        .header-info {
            text-align: center;
            margin-bottom: 20px;
        }

        .page-break {
            page-break-before: always;
            margin-top: 50px;
        }

        .totals-row td {
            font-weight: bold;
            border-top: 2px solid #000;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        footer {
            width: 100%;
        }

        /* Print Specific Styles */
        @media print {
            body {
                font-size: 12px;
            }

            table {
                page-break-inside: auto;
            }

            th,
            td {
                padding: 8px;
            }

            .page-break {
                display: block;
                page-break-before: always;
                margin-top: 50px;
            }

            .header-info {
                font-size: 14px;
            }

            .header-info h4 {
                margin: 0;
            }
        }
    </style>
</head>

<body>

    @php
        $currentAccount = null;
        $totalDebit = 0;
        $totalCredit = 0;
        $prevgl = '';
    @endphp

    @if ($download != 'true')
        <h4>{{ 'DOWNLOAD' }}</h4>
        @php
            $rowsPerColumn = 15; // Maximum rows per row
            $rowCounter = 0; // Initialize row counter
            $prevgl = null;
        @endphp

        <div style="display: flex; flex-wrap: wrap; row-gap: 10px; column-gap: 10px;">
            @foreach ($body as $row)
                    @php
                        $current_key = $row['acctcode'];
                        $divisible = $row['divisible'];
                        $filtered_body = array_filter($body, function ($item) use ($row) {
                            return isset($item['cnter']) && $item['cnter'] === $row['cnter'];
                        });
                    @endphp

                    @if ($row['acctcode'] != $prevgl && ($divisible == 0 || $divisible == 1.5))
                            @if ($rowCounter % $rowsPerColumn == 0 && $rowCounter != 0)
                                </div>
                                <div style="display: flex; flex-wrap: wrap; row-gap: 10px; column-gap: 10px;">
                            @endif

                            <div class="totals-row" style="flex: 1 0 calc(6.66% - 10px); box-sizing: border-box; margin-bottom: 10px;">

                                <form action="{{ url('/api/fs/downloadGLTrans') }}" method="POST" target="sample">
                                    @csrf
                                    <input type="hidden" name="data" value="{{ json_encode(array_values($filtered_body)) }}">
                                    <button type="submit"
                                        style="align-items: center; width: 25mm; border-color: black; color: black; padding: 6px 12px; border-radius: 4px; font-size: 14px; cursor: pointer; text-transform: uppercase;">
                                        PAGE {{ $row['cnter'] }}
                                    </button>
                                </form>
                            </div>

                            @php
                                $rowCounter++;
                                $prevgl = $current_key;
                            @endphp
                    @endif
            @endforeach
        </div>
    @endif

    <div class="header-info">
        <h4>{{ $header['branch_details']->BrLoc }}</h4>
        <h4>{{ $header['cut_off_date'] }}</h4>
    </div>

    @foreach($body as $row)
        <!-- Check if the account has changed -->
        @if($currentAccount !== $row['acctname'])
            @if($currentAccount !== null)
                <!-- Add totals for the previous account -->
                <tr class="totals-row">
                    <td colspan="3" class="text-right">TOTAL</td>
                    <td>{{ number_format($totalDebit, 2) }}</td>
                    <td>{{ number_format($totalCredit, 2) }}</td>
                    <td>&nbsp;</td>
                </tr>
                </tbody>
                </table>
                <div class="page-break"></div>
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
                        <h4>Account Title: {{ $row['acctname'] . ' [ ' . $row['acctcode'] . ' ] ' }}</h4>
                    </tr>
                    <tr>
                        <th>Date</th>
                        <th>Ref. No.</th>
                        <th>Description</th>
                        <th>Debit</th>
                        <th>Credit</th>
                        <th>Balance</th>
                    </tr>
                </thead>
                <tbody>
        @endif

                @php
                    $totalDebit += $row['debit'];
                    $totalCredit += $row['credit'];
                @endphp

                <tr>
                    <td class="text-center">{{ $row['refdate'] }}</td>
                    <td style="text-align:left">
                        @if ($row['refno'] !== 'FORWARDED BALANCE')
                            <form action="{{ url('/api/fs/openGLTransRef') }}" method="POST"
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
                    <td>{{ number_format($row['balance'], 2) }}</td>
                </tr>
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

</html>