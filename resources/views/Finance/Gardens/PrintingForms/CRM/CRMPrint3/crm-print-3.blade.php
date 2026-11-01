<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $header['pdf_name'] }}</title>

<head>
    @include('Finance.Gardens.PrintingForms.CRM.components.crm-css')

    <style>
        @page {
            margin: 60px 20px 20px;
        }

        header {
            position: fixed;
            top: -50px;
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
    </style>
</head>

<body>
    @php
        $count = 0;
        if (!function_exists('convertNum')) {
            function convertNum($value, $fortotal = 0)
            {
                $num = floatval($value);
                $default = $fortotal ? '0.00' : '';
                return $num == 0 ? $default : number_format($num, 2, '.', ',');
            }
        }

        $types = [
            ['data' => $area, 'title' => 'PER AREA'],
            ['data' => $year, 'title' => 'PER YEAR'],
            ['data' => $myarray, 'title' => 'PER YEAR AND AREA'],
        ];
    @endphp
    @include('Finance.components.page-footer')

    <header>
        <div class="font-bold uppercase" style="font-size: 14px">{{ $header['title'] }}</div>
        <div style="font-size: 14px">
            <div class="uppercase">{{ $header['branch_details']->BusName }}</div>
            <div style="font-style: italic;">{{ $header['period_covered'] }}</div>
        </div>
    </header>

    @foreach ($types as $type)
        @include('Finance.Gardens.PrintingForms.CRM.CRMPrint3.body.table-container', $type)
        @php
            $count++;
            if ($count < count($types)) {
                echo '<div class="page_break"></div>';
            }
        @endphp
    @endforeach

    <table class="table-container">
        <tbody>
            <tr>
                <td width='57mm'><b><u>{{ $header['employee_details']?->cName }}</u></b></td>
                <td></td>
            </tr>
            <tr>
                <td><i>{{ $header['employee_details']?->Positn }}</i></td>
                <td></td>
            </tr>
        </tbody>
    </table>
</body>

</html>
