<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Check Preparation</title>
</head>

<body>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:144mm; top:2mm; font-size:12px; font-style:Courier New'>
        {{ $month1 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:149mm; top:2mm; font-size:12px; font-style:Courier New'>
        {{ $month2 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:156mm; top:2mm; font-size:12px; font-style:Courier New'>
        {{ $day1 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:161mm; top:2mm; font-size:12px; font-style:Courier New'>
        {{ $day2 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:168mm; top:2mm; font-size:12px; font-style:Courier New'>
        {{ $year1 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:173mm; top:2mm; font-size:12px; font-style:Courier New'>
        {{ $year2 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:178mm; top:2mm; font-size:12px; font-style:Courier New'>
        {{ $year3 }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:183mm; top:2mm; font-size:12px; font-style:Courier New'>
        {{ $year4 }}
    </div>
    <div
        style='position:absolute; width:110mm; height:6.35mm; left:31mm; top:9mm; font-size:12px; font-style:Courier New'>
        &nbsp; {{ str_replace('enyesign1', 'Ñ', trim($payee)) }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:152mm; top:10mm; font-size:12px; font-style:Courier New'>
        &nbsp;{{ $amount }}&nbsp;
    </div>
    <div
        style='position:absolute; width:200mm; height:6.35mm; left:25mm; top:18mm; font-size:12px; font-style:Courier New'>
        {{ $str_amount }}
    </div>
    <div
        style='position:absolute; width:100mm; height:6.35mm; left:14mm; top:46mm; font-size:10px; font-style:Courier New'>
        {{ $misc }}
    </div>
</body>

</html>
