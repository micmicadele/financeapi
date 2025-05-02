<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>{{ strtoupper($header['branch_details']->BrLoc) }} | GENERAL LEDGER ENTRY FORM
        {{ strtoupper($header['cut_off_date']) }}
    </title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        @page {
            margin: 30px 25px;
        }


        header {
            position: fixed;
            top: -20px;
            left: 0;
            right: 0;
            height: 50px;
        }

        thead tr th {
            margin-bottom: 10mm;
            border: 1px solid black;
            text-align: center;
            height: 8px;
        }

        tbody {
            margin-bottom: 10mm;
        }

        footer {
            bottom: -60px;
            position: fixed;
            left: 0;
            right: 0;
            height: 50px;
        }


        body {
            margin-bottom: -20px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer', ['footer_details' => $header])

    <header>
        <table style="font-size: 14px; width: 100%;">
            <tr>
                <td>
                    <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] }}
                    </div>
                </td>
            </tr>
        </table>
    </header>
    @php
        $tdebit = 0;
        $tcredit = 0;
        $row_count = 0;
        $total_count = count($body);
        $is_first_page = true;
    @endphp

    <page backtop="50mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <div style="position: relative; max-width: 100%; overflow-y: auto;">
            <table style="font-size: 14px; width: 100%; top: 0mm;">
                <tr>
                    <th>
                        <div style="text-transform: uppercase; width: 100%;">
                            {{ strtoupper($header['branch_details']->BrLoc) }}
                        </div>
                        <div style="font-style: italic; width: 100%;">{{ strtoupper($header['cut_off_date']) }}</div>

                    </th>
                </tr>
            </table>
            <table style="font-size:12px; position: relative; width:100%; height: 7mm; color:#222; top: 1mm;">
                <thead>
                    <tr style="text-transform: uppercase; width: 100%;">
                        {{ strtoupper($header['branch_details']->BrLoc) }}
                    </tr>
                    <tr style="font-style: italic; width: 100%;">{{ strtoupper($header['cut_off_date']) }}</tr>

                    <tr>
                        <th style="width: 10mm;">No.</th>
                        <th style="width: 20mm;">Account Code</th>
                        <th style="width: 35mm;">Account Name</th>
                        <th style="width: 15mm;">Debit</th>
                        <th style="width: 15mm;">Credit</th>
                    </tr>
                </thead>

                @if (count($body) > 0)
                                @php
                                    $cntr = 1;
                                    $tdebit = 0;
                                    $tcredit = 0;
                                @endphp

                                @for ($i = 1; $i < 11; $i++)
                                            @php
                                                $subdebit = 0;
                                                $subcredit = 0;
                                                $y = 0;

                                                $filteredTransactions = array_filter($body[$i], function ($transaction) {
                                                    return ($transaction['debit'] ?? 0) != 0 || ($transaction['credit'] ?? 0) != 0;
                                                });

                                                $transactionCount = count($filteredTransactions);
                                            @endphp

                                            @foreach ($filteredTransactions as $transaction)
                                                    @php
                                                        $debit = $transaction['debit'] ?? 0;
                                                        $credit = $transaction['credit'] ?? 0;
                                                        $x = floatval($debit + $credit);
                                                    @endphp

                                                    @if ($x != 0)
                                                        <tbody>
                                                            <tr>
                                                                <td style="text-align:center;">{{ $cntr }}</td>
                                                                <td style="text-align:left;">{{ $transaction['acctcode'] ?? '' }}</td>
                                                                <td style="text-align:left;">{{ $transaction['acctname'] ?? '' }}</td>
                                                                <td style="text-align:right;">{{ number_format($debit, 2) }}</td>
                                                                <td style="text-align:right;">{{ number_format($credit, 2) }}</td>
                                                            </tr>
                                                        </tbody>

                                                        @php
                                                            $subdebit += $debit;
                                                            $subcredit += $credit;
                                                            $y += $x;
                                                            $cntr++;
                                                            $row_count++;
                                                        @endphp
                                                    @endif

                                                    @if ($row_count >= 48)
                                                        @php $row_count = 1; @endphp
                                                    @endif
                                            @endforeach

                                            @if ($y != 0)
                                                {{-- Empty Row --}}
                                                <tr>
                                                    <th colspan="5"></th>
                                                </tr>
                                                <tr style="font-size: 11px;">
                                                    <td colspan="2"></td>
                                                    <th style=" text-align: right;">Sub Total:</th>
                                                    <th style=" border-top: solid black 1px; text-align: right;">
                                                        {{ number_format($subdebit, 2) }}
                                                    </th>
                                                    <th style=" border-top: solid black 1px; text-align: right;">
                                                        {{ number_format($subcredit, 2) }}
                                                    </th>
                                                </tr>
                                            @endif

                                            @php
                                                $tdebit += $subdebit;
                                                $tcredit += $subcredit;
                                                $is_first_page = false;
                                            @endphp
                                @endfor
                @endif
                <tfoot>
                    {{-- Empty Row --}}
                    <tr>
                        <th colspan="5"></th>
                    </tr>
                    <tr style="font-size: 11px;">
                        <th style="text-align: right;" colspan="3">TOTAL:</th>
                        <th style="text-align: right; border-top: solid black 1px;">{{ number_format($tdebit, 2) }}
                        </th>
                        <th style="text-align: right; border-top: solid black 1px">{{ number_format($tcredit, 2) }}
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </page>

</body>

</html>