</table>

@include('Finance.components.page-footer', ['footer_details' => (array) $header])

<div style="page-break-after: always; "></div>

<div style="position:relative; width:100%; left:0mm; top:8mm; height:7mm; font-size:11px;">

    <table border="1" style='border:1px solid black; font-size:12px; font-weight:600;'>
        <tr style='background-color:#9E9E9E; color:#000; font-size:15px; font-weight:800; text-align:center;'>
            <td width=60>PCV#</td>
            <td width=80>AMOUNT</td>
            <td width=140>PAYEE</td>
            <td width=230>PARTICULARS</td>
            <td width=120>ACCOUNT CODE</td>
            <td width=80>DEBIT</td>
            <td width=80>CREDIT</td>
        </tr>
    </table>

</div>

<table border="1"
    style="font-size:12px; position:relative; width:100%; height:7mm; left:0mm; top:27mm; border-collapse: collapse;">
