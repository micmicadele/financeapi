<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Ledger</title>
    <style>
        @page {
            margin: 20px 25px 30px;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 10px;
            padding: 0;
            margin-bottom: 10mm;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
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
            text-align: left;
        }

        .header-info h4 {
            margin: 0;
            padding: 3px 0;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
            width: 100%;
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
    </style>
</head>
{{-- Footer --}}
@include('Finance.components.page-footer', ['footer_remarks' => ''])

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
        <h4>{{ $header['title'] }}</h4>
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
                    <td style="border-top: solid black 1px;">{{ number_format($totalDebit, 2) }}</td>
                    <td style="border-top: solid black 1px;">{{ number_format($totalCredit, 2) }}</td>
                    <td style="border-top: solid black 1px;">&nbsp;</td>
                </tr>
                </tbody>
                </table>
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
                            style="border:none; text-align:center; font-size:14px; padding-top: 2mm; padding-bottom: 2mm;">
                            Account Title: {{ $row['acctname'] . ' [ ' . $row['acctcode'] . ' ] ' }}
                        </th>
                    </tr>

                    <tr style="font-size: 12px;">
                        <th style="border: solid black 1px;">Date</th>
                        <th style="border: solid black 1px;">Ref. No.</th>
                        <th style="border: solid black 1px;">Description</th>
                        <th style="border: solid black 1px;">Debit</th>
                        <th style="border: solid black 1px;">Credit</th>
                        <th style="border: solid black 1px;">Balance</th>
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
    @endforeach

            <!-- Add final totals -->
            <tr class="totals-row">
                <td colspan="3" class="no-border">TOTAL</td>
                <td>{{ number_format($totalDebit, 2) }}</td>
                <td>{{ number_format($totalCredit, 2) }}</td>
                <td>&nbsp;</td>
            </tr>
        </tbody>
    </table>

</body>


</html>
