</table>

{{-- add footer --}}
@include('Finance.Gardens.PrintingForms.FinancialStatement.FinancialPosition.components.footer', [
    'footer' => $header,
])

<div style="page-break-after: always; "></div>

<table style="font-size: 14px; border-bottom: solid 1px black; width: 100%;">
    <td>
        <div style="font-weight: bold; text-transform: uppercase;">{{ $header['title'] }}</div>
    </td>
</table>

<div style=" position:relative; width:100%; left:0mm; top:3mm; height:7mm; ">

    <table style='border: 1px solid black; width:100%; font-size:12px; color:#222;'>
        @if ($disacctcode == '100 200' || $disacctcode == '200 400')
            <th width='450' height='20' style='text-align: center'>AREA</th>
            <th width='130' height='20' style='text-align: center'>CONTRACT YEAR</th>
            <th width='130' height='20' style='text-align: center'>CURRENT</th>
            <th width='130' height='20' style='text-align: center'>NON-CURRENT</th>
            <th width='130' height='20' style='text-align: center'>TOTAL</th>
        @elseif($disacctcode == '100 300')
            <th width='145' height='20' style='text-align: center'>EMPLOYEES NAME</th>
            <th width='150' height='20' style='text-align: center'>PARTICULARS</th>
            <th width='90' height='20' style='text-align: center'>
                {{ $header['date_print1'] }}
            </th>
            <th width='90' height='20' style='text-align: center'>
                {{ $header['date_print2'] }}
            </th>
            <th width='90' height='20' style='text-align: center'>
                INCREASE<br />(DECREASE)
            </th>
        @elseif($disacctcode == '100 1000')
            <th width='585' height='20' style='text-align: center'>PAYEE</th>
            <th width='130' height='20' style='text-align: center'>
                {{ $header['date_print1'] }}</th>
            <th width='130' height='20' style='text-align: center'>
                {{ $header['date_print2'] }}</th>
            <th width='130' height='20' style='text-align: center'>
                INCREASE<br />(DECREASE)
            </th>
        @elseif($disacctcode == '200 100')
            <th width='70' height='20' style='text-align: center'>DATE</th>
            <th width='70' height='20' style='text-align: center'>DV NO.</th>
            <th width='200' height='20' style='text-align: center'>PAYEE</th>
            <th width='60' height='20' style='text-align: center'>
                {{ $header['date_print1'] }}
            </th>
            <th width='60' height='20' style='text-align: center'>
                {{ $header['date_print2'] }}
            </th>
            <th width='60' height='20' style='text-align: center'>
                INCREASE<br />(DECREASE)
            </th>
        @else
            <th width='180' height='20' style='text-align: center'>PARTICULARS</th>
            <th width='145' height='20' style='text-align: center'>
                {{ $header['date_print1'] }}
            </th>
            <th width='100' height='20' style='text-align: center'>
                {{ $header['date_print2'] }}
            </th>
            <th width='100' height='20' style='text-align: center'>
                INCREASE<br />(DECREASE)
            </th>
        @endif
    </table>
</div>

<table
    style="border: 1px solid black; font-size:12px; position:relative; width:100%; height:7mm; left:0mm; top:7mm; color:#222;">
