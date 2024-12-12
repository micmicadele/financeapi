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

        /* Style for the dynamic grid table */
        .dynamic-button-table {
            width: 30%;
            border-collapse: collapse;
            margin-bottom: 20px;
            border: none;
        }

        .dynamic-button-table th,
        .dynamic-button-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: center;
            border: none;
        }

        .dynamic-button-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            border: none;
        }

        .dynamic-button-table td {
            background-color: #fafafa;
            border: none;
        }

        .dynamic-button-table button {
            align-items: center;
            width: 25mm;
            border-color: black;
            color: black;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
            text-transform: uppercase;
        }

        .dynamic-button-table button:hover {
            background-color: transparent;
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

                    <tr class="totals-row">
                        <form action="{{ url('/api/fs/downloadGLTrans') }}" method="POST" target="sample">
                            @csrf
                            <!-- Include only filtered rows with 'cnter' -->
                            <input type="hidden" name="data" value="{{ json_encode(array_values($filtered_body)) }}">
                            <button type="submit">
                                PAGE {{ $row['cnter'] }}
                            </button>
                        </form>
                    </tr>

                @endif
            @endif

            @php
                $prevgl = $current_key;
            @endphp
        @endforeach

    @endif
    @if ($download != 'true')

        <table class="dynamic-button-table">
            <thead>
                <h4>
                    DOWNLOAD
                </h4>
            </thead>
            <tbody>
                @php
                    $itemsPerRow = 15;
                    $processedCnters = [];
                    $uniqueBody = array_filter($body, function ($item) use (&$processedCnters) {
                        if (in_array($item['cnter'], $processedCnters)) {
                            return false;
                        }
                        $processedCnters[] = $item['cnter'];
                        return true;
                    });
                    $totalPages = count($uniqueBody);
                    $uniqueBody = array_values($uniqueBody);
                @endphp

                @for ($i = 0; $i < ceil($totalPages / $itemsPerRow); $i++)
                    <tr>
                        @for ($j = 0; $j < $itemsPerRow; $j++)
                            @php            $index = $i * $itemsPerRow + $j; @endphp
                            @if ($index < $totalPages)
                                @php
                                $row = $uniqueBody[$index]; @endphp
                                <td>
                                    <form action="{{ url('/api/fs/downloadGLTrans') }}" method="POST" target="sample">
                                        @csrf
                                        <input type="hidden" name="data" value="{{ json_encode([$row]) }}">
                                        <button type="submit">Page {{ $row['cnter'] }}</button>
                                    </form>

                            @else
                                <td>&nbsp;</td> <!-- Empty cell for uneven rows -->
                            @endif
                        @endfor
                    </tr>
                @endfor
            </tbody>
        </table>


    @endif

    <div class="header-info">
        <h4>{{ $header['branch_details']['BrLoc'] }}</h4>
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
                    <td class="text-center">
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
                    <td class="text-center">{{ $row['particulars'] }}</td>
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
    @include('Finance.components.page-footer', ['footer_details' => []])
</footer>

</html>
