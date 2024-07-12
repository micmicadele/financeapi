@php
    date_default_timezone_set('Asia/Hong_Kong');

    if ($footer_remarks) {
        $footer_remarks = $footer_remarks . date('j-F Y h:i a');
    } else {
        $footer_remarks = 'Run Date: ' . date('j-F Y h:i a');
    }
@endphp
<footer>
    <table style="width:100%; border-top: solid 1px #000;">
        <tr>
            <td style="text-align: left; width: 50%; font-size:9px;">
                <b>
                    Finance v2 | @php echo $footer_remarks; @endphp
                </b>
            </td>
            <td style="text-align: right; width: 50%; font-size:9px;">
                <strong class="page-number"></strong>
            </td>
        </tr>
    </table>
</footer>
