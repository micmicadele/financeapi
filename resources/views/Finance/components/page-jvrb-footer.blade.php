<table style="width:100%; border-top: solid 1px #000;">
    <tr>
        <td style="text-align: left; width: 90%; font-size:9px;">
            <b>
                Finance v2 | Run Date:<?php echo date('j — F Y h:i A'); ?> | {{ $footer['print_name'] }} |
                {{ strtoupper(date('F', strtotime($footer['covered_period']))) }}
            </b>
        </td>
        <td style="text-align: right; width: 10%; font-size:9px;">
            <strong class="page-number"></strong>
        </td>
    </tr>
</table>
