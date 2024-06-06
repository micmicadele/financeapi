</table>

@include('Finance.components.page-footer', ['footer_remarks' => $header['footer_remarks']])

<div style="page-break-after: always; "></div>

<div style=" position:relative; width:255mm; left:0mm; top:8mm; height:7mm; font-size:11px;">

    <table width="100%" cellspacing='0' border='1' bordercolor='#333333' style='border-top-style:none'>
        <tr>
            <th width="20mm" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                Date
            </th>
            <th width="30mm" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                Contract No.
            </th>
            <th width="65mm" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                Buyer's Name
            </th>
            <th width="15mm" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                # of <br />Lots
            </th>
            <th colspan="2" style="text-align:center" bgcolor="#C0C0C0">
                Contract Receivable
            </th>
            <th width="25mm" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                PCF
            </th>
            <th width="25mm" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                Sales
            </th>
            <th width="30mm" rowspan="2" style="text-align:center" bgcolor="#C0C0C0">
                Remarks
            </th>
        </tr>

        <tr>
            <th width="25mm" height="15" style="text-align:center" bgcolor="#C0C0C0">
                Lot Price
            </th>
            <th width="25mm" height="15" style="text-align:center" bgcolor="#C0C0C0">
                Doc Fee
            </th>
        </tr>
    </table>
</div>

<table style="font-size:9px; position:relative; width:255mm; height:7mm; left:0mm; top:15mm; font-size:12px;">
