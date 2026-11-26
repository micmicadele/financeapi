<!-- Define header and footer blocks before your content -->
<header>

    <div style="font-weight: bold; text-transform: uppercase;">{{ strtoupper($header['title']) }}</div>
    <div style="text-transform: uppercase;">{{ strtoupper($header['branch_details']->BrLoc) }}</div>
    <div style="font-style: italic;">{{ strtoupper($header['cut_off_date']) }}</div>

    <div style="position:relative; width:100%; height:7mm; top:13mm;">
        <table border='1' style='font-size:11px; color:#222;'>
            <tr>
                <th width='15mm' height='8' style='text-align:center; '>No.</th>
                <th width='25mm' height='8' style='text-align:center; '>Account Code</th>
                <th width='95mm' height='8' style='text-align:center; '>Account Name</th>
                <th width='30mm' height='8' style='text-align:center; '>Debit</th>
                <th width='30mm' height='8' style='text-align:center; '>Credit</th>
            </tr>
        </table>
    </div>
</header>
