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
            padding: 8px;
        }

        .text-left {
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        /* Style links in reference numbers */
        a {
            color: #00f;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        /* Page break for print */
        .page-break {
            page-break-before: always;
            margin-top: 50px;
        }

        /* Totals row */
        .totals-row td {
            font-weight: bold;
            border-top: 1px solid black;
        }

        .spacer-row td {
            border: none;
            height: 20px;
        }

        @media print {
            .page-break {
                display: block;
                page-break-before: always;
                margin-top: 50px;
            }
        }
    </style>


</head>

<body>
    @php $currentAccount = null;
        $totalDebit = 0;
        $totalCredit = 0;
     @endphp

    @foreach($body as $row)
        <!-- Check if the account has changed -->
        @if($currentAccount !== $row['acctname'])
            @if($currentAccount !== null)
                <!-- Add totals for the previous account -->
                <tr class="totals-row">
                    <td colspan="3" class="text-right">TOTAL</td>
                    <td class="text-right">{{ number_format($totalDebit, 2) }}</td>
                    <td class="text-right">{{ number_format($totalCredit, 2) }}</td>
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
                    <h4>{{ $header['branch_details']['BrLoc'] }}</h4>
                    <h4>{{ $header['cut_off_date'] }}</h4>
                    <h4>Account Title: {{ $row['acctname'] . ' [ ' . $row['acctcode'] . ' ] '}}</h4>
                    <tr>
                        <th>Date</th>
                        <th>Ref.No.</th>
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
                    <td class="text-center">
                        @if ($row['refno'] !== 'FORWARDED BALANCE')
                            <form action="{{ url('/api/fs/openGLTransRef') }}" method="POST" target="_blank">
                                @csrf
                                <input type="hidden" name="brcode" value="{{ $row['brcode'] }}">
                                <input type="hidden" name="acctcode" value="{{ $row['acctcode'] }}">
                                <input type="hidden" name="refno" value="{{ $row['refno'] }}">
                                <input type="hidden" name="acctname" value="{{ $row['acctname'] }}">
                                <input type="hidden" name="dateFrom" value="{{ $row['dateFrom'] }}">
                                <input type="hidden" name="dateTo" value="{{ $row['dateTo'] }}">
                                <button type="submit">{{ $row['refno'] }}</button>
                            </form>

                        @else
                            {{ $row['refno'] }}
                        @endif
                    </td>

                    <td class="text-center">{{ $row['particulars'] }}</td>
                    <td class="text-right">{{ number_format($row['debit'], 2) }}</td>
                    <td class="text-right">{{ number_format($row['credit'], 2) }}</td>
                    <td class="text-right">{{ number_format($row['balance'], 2) }}</td>
                </tr>
    @endforeach
            <tr class="total-row">
                <td colspan="3" class="text-right">TOTAL</td>
                <td class="text-right">{{ number_format($totalDebit, 2) }}</td>
                <td class="text-right">{{ number_format($totalCredit, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>


</html>
