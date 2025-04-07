</table>

<div style="page-break-after: always; "></div>
<div style=" position:absolute; width:100%; height:6mm; top: -15mm">
    <table border='1' style='font-size:9px; color:#222;'>
        <tr>
            <td colspan="4" class="no-border">
                <table
                    style="font-size:11px; position:absolute; top: 38mm; height:70mm; left:0mm; color:#222; width: 100%; border-collapse: collapse; ">
                    <tr>
                        <th style="text-align: left; border: none; border-bottom: 1px solid #ccc;">
                            <strong>No. {{ $data['dvnumber'] }}</strong>
                        </th>
                    </tr>
                    <tr>
                        <td style="border: none; border-bottom: 1px solid #ccc;"><b>Date Prepared:
                            </b>{{$data['dvdate']}}
                        </td>
                        <td rowspan="4"
                            style=" padding-left: 50px; border: none; text-align: left; word-wrap: break-word;">
                            <u><b>PARTICULARS: </b></u>
                            {{  $data['particulars'] }}

                        </td>
                    </tr>
                    <tr>
                        <td style="width: 30%; border: none; border-bottom: 1px solid #ccc; word-wrap: break-word;">
                            <b>Payee:</b>
                            {{ $data['payee'] }}
                        </td>
                    </tr>
                    <tr>
                        <td style="border: none; border-bottom: 1px solid #ccc;"><b>Due Date:</b>
                            {{ $data['duedate'] }}
                        </td>
                    </tr>
                    <tr>
                        <td style="border: none; border-bottom: 1px solid #ccc;"><b>Terms:</b> {{ $data['terms'] }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>