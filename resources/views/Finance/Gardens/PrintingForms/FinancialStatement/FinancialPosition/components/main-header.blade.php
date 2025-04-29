<table class="w-full border-bottom" style="font-size: 18px">
    {{-- <td width="6%">
        <img src="eg_icon.png" width=70 height=70 />
    </td> --}}
    <td>
        <div class="font-bold">{{ $header['branch_location'] }}</div>
        <div class="uppercase">{{ $header['title'] }}</div>
        <div style="font-style: italic;">For the period ended
            {{ date_format(date_create($header['endcutoff']), 'F d,Y') }}
        </div>
    </td>
</table>
