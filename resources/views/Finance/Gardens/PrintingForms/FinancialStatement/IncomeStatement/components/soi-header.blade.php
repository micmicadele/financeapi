<table class="w-full border-bottom" style="font-size: 18px">
    <td>
        <div class="font-bold uppercase">{{ $header->title }}</div>
        <div class="uppercase">{{ $header->brloc }}</div>
        <div style="font-style: italic;">For the period ended {{ date_format(date_create($header->endcutoff), 'F d,Y') }}
        </div>
    </td>
</table>
