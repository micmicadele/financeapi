{{-- add footer --}}
@include('Finance.components.page-footer', ['footer_remarks' => ''])

<div style="page-break-after: always; "></div>

<div
    style="position:absolute; width:15mm; height:8mm; left:0mm; top:-15mm; border:solid 0px #A7A7A7; background:#A7A7A7; font-size:20px;">
</div>

<div
    style="text-align:left; position:absolute; width:300mm; height:8mm; left:16mm; top:-15mm; border:solid 0px #E3E3E3; background:#E3E3E3; font-size:20px;">
    &nbsp;&nbsp;&nbsp;<b>TRIAL BALANCE</b>
</div>

<br />

<div style="position:absolute; width:150mm; height:5mm; text-align:right; right:5mm; top:-5mm; font-size:12px;">
    <b>{{ strtoupper($header['branch_details']->BrLoc) }}</b> <br />
    <p style="font-size:8px!important;">{{ strtoupper($header['branch_details']->BrAddress) }}</p>
</div>

<div style="position:absolute; width:150mm; height:5mm; text-align:left; left:5mm; top:-3mm; font-size:12px;">
    <b>{{ $header['period_covered'] }}</b>
</div>

<div style=" position:relative; width:100%; left:0mm; top:3mm; height:7mm; ">

    <table border='1' style='font-size:9px; color:#222;'>
        <tr>
            <th width='40mm' height='8' rowspan='2' style='text-align:center' bgcolor='#f2f2f2'>
                Accounting Title
            </th>
            <th height='8' colspan='2' style='text-align:center' bgcolor='#f2f2f2'>
                Beginning Balance
            </th>
            <th height='8' colspan='2' style='text-align:center' bgcolor='#f2f2f2'>
                CRJ
            </th>
            <th height='8' colspan='2' style='text-align:center' bgcolor='#f2f2f2'>
                CRB
            <th height='8' colspan='2' style='text-align:center' bgcolor='#f2f2f2'>
                SJ
            <th height='8' colspan='2' style='text-align:center' bgcolor='#f2f2f2'>
                VRB
            <th height='8' colspan='2' style='text-align:center' bgcolor='#f2f2f2'>
                JV
            <th height='8' colspan='2' style='text-align:center' bgcolor='#f2f2f2'>
                ENDING<br />BALANCE
            </th>
        </tr>
        <tr>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Debit</th>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Credit</th>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Debit</th>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Credit</th>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Debit</th>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Credit</th>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Debit</th>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Credit
            </th>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Debit
            </th>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Credit
            </th>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Debit
            </th>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Credit
            </th>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Debit
            </th>
            <th width='19mm' height='8' style='text-align:center' bgcolor='#f2f2f2'>Credit
            </th>
        </tr>
    </table>
</div>

<table style="font-size:9px; position:relative; width:100%; height:7mm; left:0mm; top:15mm; ">
