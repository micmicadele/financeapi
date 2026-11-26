@php
    $tempyear = '';
@endphp
@foreach ($data as $info)
    @php
        $columns = ['BegBal','CaBegBal','ReBegBal','TrBegBal','UpBegBal','DwBegBal','SJ','CrjCs','CrjFp','CrjDp','CrjInst','AdjEntry','CaBalAmt','EndBal'];
        $addcss = $fortotal == 1 ? "font-bold" : "";
        if (isset($info->Others) && $tempyear != $info->Others) {
            echo '<tr><td colspan="16">' . $info->Others . '</td></tr>';
            $tempyear = $info->Others;
        }
    @endphp
    <tr>
        <td class="pa-xs {{ $addcss }}">{{ $info->ContactGroup }}</td>
        <td class="text-center {{ $addcss }}">{{ $info->Type }}</td>
        @foreach ($columns as $column)
            <td class="text-right pa-xs {{ $addcss }}">{{ convertNum($info->$column, $fortotal) }}</td>
        @endforeach
    </tr>
@endforeach
