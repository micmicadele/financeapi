<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    @include('Treasury.components.page-css')

    <style>
        @page {
            margin: 120px 20px 20px;
        }

        header {
            position: fixed;
            top: -110px;
            left: 0px;
            right: 0px;
            height: 20px;
        }

        footer {
            position: fixed;
            bottom: -20px;
            left: 0px;
            right: 0px;
            height: 20px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        /* Totals row styling - Light highlight */
        tr.totals-row {
            background-color: #FFFACD !important;
            font-weight: bold;
        }

        tr.totals-row td {
            background-color: #FFFACD !important;
            font-weight: bold;
            padding: 8px 4px;
            white-space: nowrap;
        }

        /* Prevent text wrapping in numeric cells */
        td {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: clip;
        }
    </style>
</head>

<body>
    @include('Treasury.components.page-footer')

    <header>
        <table class="w-full border-bottom" style="font-size: 14px">
            <tr>
                <td style="width: 50%;">
                    <div class="font-bold uppercase">{{ $head->title }}</div>
                    <div class="uppercase">{{ $head->branch_details->BrLoc }}</div>
                    <div style="font-style: italic;">Printed Date: {{ now()->format('F d, Y') }}</div>
                    <div>Account: <span class="uppercase">{{ $head->BankName }}</span></div>
                    <div>Total Amount:
                        <span class="peso-sign">&#8369;</span>{{ $head->total ? number_format($head->total, 2) : '' }}
                    </div>
                </td>
                <td style="width: 50%; text-align: right; vertical-align: top;">
                    @if(isset($head->dateRange) && $head->dateRange)
                        <div style="margin-top: 0px; font-size: 12px;">
                            @php
                                $dateFrom = is_array($head->dateRange) ? ($head->dateRange['from'] ?? 'N/A') : ($head->dateRange->from ?? 'N/A');
                                $dateTo = is_array($head->dateRange) ? ($head->dateRange['to'] ?? 'N/A') : ($head->dateRange->to ?? 'N/A');
                            @endphp
                            <span style="font-weight: 500;">Date From:</span> {{ $dateFrom }} <br>
                            <span style="font-weight: 500;">Date To:</span> {{ $dateTo }}
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    </header>

    <table class="w-full border-spacing-none text-sm">
        <thead>
            <tr>
                @foreach ($column as $col)
                    <th class="border pa-xs">{{ $col->label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($body as $info)
                @if ($info->No === 'TOTAL')
                    <tr class="totals-row">
                        @foreach ($column as $row)
                            @php
                                $field = $row->field;
                                $value = $info->$field;
                                // Add "TOTAL:" label to the first column
                                if ($loop->first) {
                                    $value = "TOTAL: " . $value;
                                }
                            @endphp
                            <td style="font-weight: bold; background-color: #FFFACD; white-space: nowrap;">
                                {{ $value }}
                            </td>
                        @endforeach
                    </tr>
                @else
                    <tr>
                        @foreach ($column as $row)
                            @php
                                $field = $row->field;
                            @endphp
                            <td class="pa-xs" style="white-space: nowrap;">{{ $info->$field }}</td>
                        @endforeach
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>
</body>

</html>
