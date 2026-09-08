<!-- Define header and footer blocks before your content -->
<header>
    <div style=" position:absolute; width:100%; height:6mm; top:-15mm;">
        <table border='1' style='font-size:12px; color:black;'>
            <tr>
                <td colspan="4" class="no-border">
                    <!-- Header Section -->
                    <div style="font-weight: bold; text-transform: uppercase;">{{ strtoupper($header['title']) }}</div>
                    <div style="text-transform: uppercase;">{{ strtoupper($header['branch_details']->BrLoc) }}</div>
                    <div style="font-style: italic;">{{ strtoupper($header['cut_off_date']) }}</div>


                    <!-- Header Details -->
                    <table
                        style="font-size:11px; position:absolute; top: 15mm; height:70mm; left:0mm; color:black; width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width:240px; border: none; border-bottom: 1px solid black;">
                                <b>Date Prepared:</b> {{$data['dvdate']}}
                            </td>
                        </tr>
                        <tr>
                            <td
                                style="width: 30%; border: none; border-bottom: 1px solid black; word-wrap: break-word;">
                                <b>Payee:</b> {{ $data['payee'] }}
                            </td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 1px solid black;">
                                <b>Due Date:</b> {{ $data['duedate'] }}
                            </td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 1px solid black;">
                                <b>Terms:</b> {{ $data['terms'] }}
                            </td>
                        </tr>
                        <tr>
                            <td
                                style="padding-right: 20px;border: none; border-bottom: 1px solid black; text-align: left; word-wrap: break-word; ">
                                <b>PARTICULARS:</b>
                                < {{ $data['particulars'] }}
                            </td>
                        </tr>
                    </table>

                </td>
            </tr>
        </table>
    </div>
</header>