<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }}</title>

<head>
    @include('Finance.Gardens.PrintingForms.CRM.components.crm-css')

    <style>
        @page {
            margin: 30px 20px 20px;
        }

        header {
            position: fixed;
            top: -20px;
            left: 0px;
            right: 0px;
        }

        footer {
            position: fixed;
            bottom: -20px;
            left: 0px;
            right: 0px;
            height: 20px;
        }

        .table-container {
            width: 100%;
            border-spacing: 0;
            font-size: 10px;
        }

        .table-container thead tr th {
            height: 16px;
            border: 1px solid black;
            background-color: #f2f2f2;
        }

        .table-container tbody tr td {
            padding: 3px;
        }
    </style>
</head>

<body>
    @include('Finance.components.page-footer')
    @include('Finance.Gardens.PrintingForms.CRM.components.crm-header')

    @php
        if (!function_exists('formatNumber')) {
            function formatNumber($num)
            {
                return !is_null($num) && is_numeric($num) ? number_format($num, 2) : '';
            }
        }
    @endphp

    <table class="table-container">
        <thead>
            <tr>
                <th rowspan='2' width='136' height='20'>CONTRACT NUMBER</th>
                <th colspan='2' height='20'>SL</th>
                <th colspan='2' height='20'>CRM</th>
                <th colspan='2' height='20'>DIFFERENCE</th>
            </tr>
            <tr>
                <th width='68' height='16'>LOT / EPI</th>
                <th width='68' height='16'>PLAN</th>
                <th width='68' height='16'>LOT / EPI</th>
                <th width='68' height='16'>PLAN</th>
                <th width='68' height='16'>LOT / EPI</th>
                <th width='68' height='16'>PLAN</th>
            </tr>
        </thead>
        <tbody>
            @if ($is_balance == true)
                @foreach ($myarray as $data)
                    <tr>
                        <td class="text-center">{{ $data['contno'] }}</td>
                        <td class="text-right">{{ formatNumber($data['RunBal']) }}</td>
                        <td class="text-right">{{ formatNumber($data['RunBalTriv']) }}</td>
                        <td class="text-right">{{ formatNumber($data['EndBal']) }}</td>
                        <td class="text-right">{{ formatNumber($data['TrivEndBal']) }}</td>
                        <td class="text-right">{{ formatNumber($data['difflot']) }}</td>
                        <td class="text-right">{{ formatNumber($data['diffplan']) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td></td>
                    <td colspan="6" height="6" style="border: 0">
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td class="text-right font-bold">TOTAL</td>
                    <td class="text-right">{{ formatNumber($totals?->runbal) }}</td>
                    <td class="text-right">{{ formatNumber($totals?->runbaltriv) }}</td>
                    <td class="text-right">{{ formatNumber($totals?->endbal) }}</td>
                    <td class="text-right">{{ formatNumber($totals?->trivendbal) }}</td>
                    <td class="text-right">{{ formatNumber($totals?->lot) }}</td>
                    <td class="text-right">{{ formatNumber($totals?->plan) }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td colspan="6" height="6" style="border: 0">
                        <hr />
                    </td>
                </tr>
            @endif

            @php
                if (count($contractnumbers) > 0) {
                    $count = 0;
                    echo '<tr><td colspan="7" class="font-bold">NOTICE!</td></tr>';
                    echo '<tr> <td colspan="7">You may also review the following contract number(s) that are not included in CRM but have a record from the CRJ source:</td> </tr>';
                    echo '<tr><td colspan="7" style="text-align: justify;">';
                    foreach ($contractnumbers as $contract) {
                        if ($count > 0) {
                            echo ', ';
                        }
                        echo $contract;
                        $count++;
                    }
                    echo '</td></tr>';
                }
            @endphp
        </tbody>
    </table>

</body>

</html>
