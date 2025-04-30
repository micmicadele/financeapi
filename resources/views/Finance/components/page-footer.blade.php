@php

    if (isset($footer_details)) {
        $is_draft = $footer_details['draft']
            ? $footer_details['draft'] . date('j-F Y h:i a')
            : 'Run Date: ' . date('j-F Y h:i a');
        $print_name = $footer_details['print_name'];
        $covered_period = $footer_details['covered_period'];
        $content = 'Finance v2 | ' . $is_draft . ' | ' . $print_name . ' | ' . $covered_period;
    } else {
        $is_draft = 'Run Date: ' . date('j-F Y h:i a');
        $content = 'Finance v2 | ' . $is_draft;
    }

@endphp
<footer>
    <table style="width:100%; border-top: solid 1px #000;">
        <tr>
            <td style="text-align: left; width: 80%; font-size:9px;">
                <b>

                    {{ $content }}
                </b>
            </td>
            <td style="text-align: right; width: 20%; font-size:9px;">
                <strong class="page-number"></strong>
            </td>
        </tr>
    </table>
</footer>
