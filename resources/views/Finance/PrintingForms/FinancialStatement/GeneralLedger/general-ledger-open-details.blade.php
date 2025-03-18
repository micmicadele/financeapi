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
    <button type="button" class="back-button" onclick="window.history.back()"
        style="border: none; background: none; color: #007bff; cursor: pointer;">
        Back to Main
    </button>
    <!-- <form action="/previous-page-url" method="POST" style="display: inline;">
        @csrf
        <button type="submit" class="back-button"
            style="border: none; background: none; color: #007bff; cursor: pointer;">
            Back to Main
        </button>
    </form> -->

    @php
        $currentAccount = null;
        $totalDebit = 0;
        $totalCredit = 0;
    @endphp

    @foreach($body as $row)
        <!-- Check if the account has changed -->
        @if($currentAccount !== $row['acctname'])
            @if($currentAccount !== null)
                <!-- Add totals for the previous account -->
                <tr class="totals-row">
                    <td colspan="3">TOTAL</td>
                    <td>{{ number_format($totalDebit, 2) }}</td>
                    <td>{{ number_format($totalCredit, 2) }}</td>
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

            <h4 class="center-text">{{ $row['acctname'] . ' [ ' . $row['acctcode'] . ' ] ' }}</h4>
            <h4 class="center-text">From {{$refdoc}}</h4>
            <table>
                <thead>
                    <tr>
                        <th>Ref. No.</th>
                        <th>Ref. Date</th>
                        <th>Particulars</th>
                        <th>Debit</th>
                        <th>Credit</th>
                    </tr>
                </thead>
                <tbody>
        @endif

                @php
                    $totalDebit += $row['debit'] ?? 0;
                    $totalCredit += $row['credit'] ?? 0;
                @endphp

                <tr>
                    <td style="text-align:left">
                        @if ($refdoc == 'VRB' || $refdoc == 'JV')
                            <form action="{{ url('/api/fs/openJvDvPrint') }}" method="POST" target="_blank">
                                @csrf
                                <input type="hidden" name="refno" value="{{ $row['refno'] ?? '-' }}">
                                <input type="hidden" name="brcode" value="{{ $brcode ?? '-' }}">
                                <input type="hidden" name="refdate" value="{{ $row['refdate'] ?? '-' }}">
                                <input type="hidden" name="particulars" value="{{ $row['particulars'] ?? '-' }}">
                                <input type="hidden" name="refdoc" value="{{ $refdoc ?? '-' }}">
                                <input type="hidden" name="rowdata" value="{{ json_encode($row ?? []) }}">
                                <button type="submit" style="border: none; background: none; color: #007bff; cursor: pointer;">
                                    {{ $row['refno'] ?? '-' }}
                                </button>
                            </form>
                        @else
                            {{ $row['refno'] ?? '-' }}
                        @endif
                    </td>
                    <td style="text-align:left">{{ $row['refdate'] ?? '-' }}</td>
                    <td style="text-align:left">{{ $row['particulars'] ?? '-' }}</td>
                    <td>{{ number_format($row['debit'] ?? 0, 2) }}</td>
                    <td>{{ number_format($row['credit'] ?? 0, 2) }}</td>
                </tr>

    @endforeach

            <!-- Final totals row -->
            @if ($body)
                <tr class="totals-row">
                    <td colspan="3">TOTAL</td>
                    <td>{{ number_format($totalDebit ?? 0, 2) }}</td>
                    <td>{{ number_format($totalCredit ?? 0, 2) }}</td>
                </tr>
            @endif

        </tbody>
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
</body>

</html>