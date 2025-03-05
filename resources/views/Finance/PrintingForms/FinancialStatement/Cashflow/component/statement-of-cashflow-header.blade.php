<header>
    <div style='text-align:left; position:absolute; width:205mm; height:3mm; left:0mm; top:0mm; border:solid 0px;'>
        <img style="margin: 2px;" src='Elogo.jpg' height=75 width=75 />
    </div>
    <div style='text-align:left; position:absolute; width:205mm; height:3mm; left:25mm; top:0mm; border:solid 0px;'>
        <b style="font-size:17px;">{{ strtoupper(strtolower($header->business_name)) }}</b> <br />
        <b style="font-size:17px;">STATEMENT OF CASHFLOW</b><br />
        <b style="margin-top:0mm; font-size:13px;">FOR THE PERIOD ENDING
            {{ strtoupper(strtolower(date('F Y', strtotime($header->start_period)))) }}</b><br />
    </div>
    <table style='width:100%; top:22mm; left:3mm; position:absolute;'>
        <tr>
            <th width="20%"
                style="border-right: 1px solid #7e7e7e; height:2mm; text-align:center; color:#222222;  font-size: 11px;">
                &nbsp;
            </th>
            <th width="11.42%"
                style="border: 1px solid #7e7e7e;height:2mm; text-align:center; color:#222222;  font-size: 11px;">
                <b>As of {{ date('F Y', strtotime($header->prev_end_period)) }}</b>
            </th>
            <th width="11.42%"
                style="border: 1px solid #7e7e7e;height:2mm; text-align:center; color:#222222;  font-size: 11px;">
                <b>DV</b>
            </th>
            <th width="11.42%"
                style="border: 1px solid #7e7e7e; height:2mm; text-align:center; color:#222222;  font-size: 11px;">
                <b>CRJ</b>
            </th>
            <th width="11.42%"
                style="border: 1px solid #7e7e7e;height:2mm; text-align:center; color:#222222;  font-size: 11px;">
                <b>CRB</b>
            </th>
            <th width="11.42%"
                style="border: 1px solid #7e7e7e; height:2mm; text-align:center; color:#222222;  font-size: 11px;">
                <b>J.V</b>
            </th>
            <th width="11.42%"
                style="border: 1px solid #7e7e7e; height:2mm; text-align:center; color:#222222;  font-size: 11px;">
                <b>{{ date('F Y', strtotime($header->start_period)) }}</b>
            </th>
            <th width="11.42%"
                style="border: 1px solid #7e7e7e; height:2mm; text-align:center; color:#222222;  font-size: 11px;">
                <b>As of {{ date('F Y', strtotime($header->start_period)) }}</b>
            </th>
        </tr>
    </table>
</header>


<footer class="signatory-footer">
    <table class='page_footer' style='width: 100%; font-size:12px; '>
        <tr style="border-top: solid 1px #A7A7A7;">
            <td style='text-align: left; width: 75%; font-size:9px;'><b> Finance V2 | Run
                    date:<?php echo date('j-F Y h:i a'); ?> | Statement of Cashflow ({{ $header->branch_code }}) -
                    {{ date('F Y', strtotime($header->start_period)) }}</b>
            </td>
            <td style='text-align: right; width: 25%; font-size:9px;'><strong class="page-number"></strong>
            </td>
        </tr>
    </table>
</footer>
