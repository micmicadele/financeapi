{{-- add footer --}}

@include('Finance.components.page-footer')

<div style="page-break-after: always; "></div>


<div
    style="text-align:left; position:absolute; width:100%; height:8mm; left:16mm; top:-15mm; border:solid 0px; font-size:20px;">
    &nbsp;&nbsp;&nbsp;<b> {{ $header['title'] }}</b>
</div>

<br />

<div style="position:absolute; width:100%; height:5mm; text-align:right; right:5mm; top:-5mm; font-size:12px;">
    <b>{{ strtoupper($header['branch_details']->BrLoc) }}</b> <br />
</div>

<div style='position:absolute; width:100mm; height:5mm; left:0mm; top: 8mm; font-size:12px;'>
    <b>{{ $mother_key }}</b>
</div>

<div style="position:absolute; width:100%; height:5mm; text-align:right; right:5mm; top:5mm; font-size:12px;">
    <b>{{ $header['period_covered'] }}</b>
</div>

<div style=" position:relative; width:100%; left:0mm; top:8mm; height:7mm; font-size:11px;">

    <table width="100%" cellspacing='0' border='1' bordercolor='#333333' style='border-top-style:none'>
        <tr>
            <th width="20mm" rowspan="2" style="text-align:center" bgcolor="#f2f2f2">
                Date
            </th>
            <th width="30mm" rowspan="2" style="text-align:center" bgcolor="#f2f2f2">
                Contract No.
            </th>
            <th width="65mm" rowspan="2" style="text-align:center" bgcolor="#f2f2f2">
                Buyer's Name
            </th>
            <th width="15mm" rowspan="2" style="text-align:center" bgcolor="#f2f2f2">
                Category
            </th>
            <th width="15mm" rowspan="2" style="text-align:center" bgcolor="#f2f2f2">
                # of <br />Lots
            </th>
            <th colspan="2" style="text-align:center" bgcolor="#f2f2f2">
                Contract Receivable
            </th>
            <th width="25mm" rowspan="2" style="text-align:center" bgcolor="#f2f2f2">
                PCF
            </th>
            <th width="25mm" rowspan="2" style="text-align:center" bgcolor="#f2f2f2">
                Misc Income
            </th>
            <th width="25mm" rowspan="2" style="text-align:center" bgcolor="#f2f2f2">
                Due to EPI
            </th>
            <th width="30mm" rowspan="2" style="text-align:center" bgcolor="#f2f2f2">
                Remarks
            </th>
        </tr>

        <tr>
            <th width="25mm" height="15" style="text-align:center" bgcolor="#f2f2f2">
                Lot Price
            </th>
            <th width="25mm" height="15" style="text-align:center" bgcolor="#f2f2f2">
                Doc Fee
            </th>
        </tr>
    </table>
</div>
<table style="font-size:9px; position:relative; width:100%; height:7mm; left:0mm; top:15mm; font-size:12px;">
