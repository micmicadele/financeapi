<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;

class StringHelperCtrl extends Controller
{
    private static array $TO_HTML_MAP = [
        '&'  => 'and',
        'Š'  => 'S',
        'š'  => 's',
        'Ð'  => 'Dj',
        'Ž'  => 'Z',
        'ž'  => 'z',
        'C'  => 'C',
        'c'  => 'c',
        'C'  => 'C',
        'c'  => 'c',
        'À'  => 'A',
        'Á'  => 'A',
        'Â'  => 'A',
        'Ã'  => 'A',
        'Ä'  => 'A',
        'Å'  => 'A',
        'Æ'  => 'AE',
        'Ç'  => 'C',
        'È'  => 'E',
        'É'  => 'E',
        'Ê'  => 'E',
        'Ë'  => 'E',
        'Ì'  => 'I',
        'Í'  => 'I',
        'Î'  => 'I',
        'Ï'  => 'I',
        'Ñ'  => '&Ntilde;',
        'Ò' => 'O',
        'Ó' => 'O',
        'Ô'  => 'O',
        'Õ'  => 'O',
        'Ö'  => 'O',
        'Ø'  => 'O',
        'Ù'  => 'U',
        'Ú'  => 'U',
        'Û'  => 'U',
        'Ü'  => 'U',
        'Ý'  => 'Y',
        'Þ'  => 'B',
        'ß'  => 'Ss',
        'à'  => 'a',
        'á'  => 'a',
        'â'  => 'a',
        'ã'  => 'a',
        'ä'  => 'a',
        'å'  => 'a',
        'æ'  => 'a',
        'ç'  => 'c',
        'è'  => 'e',
        'é'  => 'e',
        'ê'  => 'e',
        'ë'  => 'e',
        'ì'  => 'i',
        'í'  => 'i',
        'î'  => 'i',
        'ï'  => 'i',
        'ð'  => 'o',
        'ñ'  => '&ntilde;',
        'ò' => 'o',
        'ó' => 'o',
        'ô'  => 'o',
        'õ'  => 'o',
        'ö'  => 'o',
        'ø'  => 'o',
        'ù'  => 'u',
        'ú'  => 'u',
        'û'  => 'u',
        'ý'  => 'y',
        'þ'  => 'b',
        "\r" => '',
        "\n" => '',
        'ÿ'  => 'y',
        'R'  => 'R',
        'r'  => 'r',
        "'"  => '',
        '`'  => '',
        '„'  => ',',
        '"'  => '&quot;',
        '#' => '',
        '/'  => '|',
    ];

    private static array $FROM_HTML_MAP = [
        '&'        => 'and',
        'Š'  => 'S',
        'š'  => 's',
        'Ð'  => 'Dj',
        'Ž'  => 'Z',
        'ž'        => 'z',
        'C'  => 'C',
        'c'  => 'c',
        'C'  => 'C',
        'c'  => 'c',
        'À'        => 'A',
        'Á'  => 'A',
        'Â'  => 'A',
        'Ã'  => 'A',
        'Ä'  => 'A',
        'Å'        => 'A',
        'Æ'  => 'AE',
        'Ç'  => 'C',
        'È'  => 'E',
        'É'  => 'E',
        'Ê'        => 'E',
        'Ë'  => 'E',
        'Ì'  => 'I',
        'Í'  => 'I',
        'Î'  => 'I',
        'Ï'        => 'I',
        '&Ntilde;' => 'Ñ',
        'Ò' => 'O',
        'Ó' => 'O',
        'Ô'  => 'O',
        'Õ'        => 'O',
        'Ö'  => 'O',
        'Ø'  => 'O',
        'Ù'  => 'U',
        'Ú'  => 'U',
        'Û'        => 'U',
        'Ü'  => 'U',
        'Ý'  => 'Y',
        'Þ'  => 'B',
        'ß'  => 'Ss',
        'à'        => 'a',
        'á'  => 'a',
        'â'  => 'a',
        'ã'  => 'a',
        'ä'  => 'a',
        'å'        => 'a',
        'æ'  => 'a',
        'ç'  => 'c',
        'è'  => 'e',
        'é'  => 'e',
        'ê'        => 'e',
        'ë'  => 'e',
        'ì'  => 'i',
        'í'  => 'i',
        'î'  => 'i',
        'ï'        => 'i',
        'ð'  => 'o',
        '&ntilde;' => 'ñ',
        'ò' => 'o',
        'ó' => 'o',
        'ô'        => 'o',
        'õ'  => 'o',
        'ö'  => 'o',
        'ø'  => 'o',
        'ù'  => 'u',
        'ú'        => 'u',
        'û'  => 'u',
        'ý'  => 'y',
        'þ'  => 'b',
        "\r"       => '',
        "\n" => '',
        'ÿ'  => 'y',
        'R'  => 'R',
        'r'  => 'r',
        "'"        => '',
        '`'  => '',
        '„'  => ',',
        '"'  => '&quot;',
        '#' => '',
        '/'        => '|',
    ];

    private static array $ONES  = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine'];
    private static array $TEENS = ['', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
    private static array $TENS  = ['', 'ten', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];

    public static function toHtml(string $str): string
    {
        return str_replace(array_keys(self::$TO_HTML_MAP), array_values(self::$TO_HTML_MAP), $str);
    }

    public static function fromHtml(string $str): string
    {
        return str_replace(array_keys(self::$FROM_HTML_MAP), array_values(self::$FROM_HTML_MAP), $str);
    }

    public static function numberToText(float|string $number): string
    {
        $num = round((float) $number, 2);

        if ($num > 9999999999.99) {
            return 'Number is too large to convert!';
        }

        $numberstring = '';
        $prevnumber   = 0;
        $word         = ['', ''];

        $decimal    = round($num - floor($num), 2);
        $strinteger = strval((int) floor($num));
        $lenme      = strlen($strinteger);

        for ($i = 0; $i < $lenme; $i++) {
            $char = (int) substr($strinteger, $i, 1);
            $pos  = $lenme - $i;

            if ($pos === 10 && $char > 0) {
                $numberstring .= self::$ONES[$char] . ' billion';
            }

            if (in_array($pos, [3, 6, 9]) && $char > 0) {
                $numberstring .= ' ' . self::$ONES[$char] . ' hundred';
                if ($pos === 6) {
                    $word[0] .= $char;
                }
                if ($pos === 9) {
                    $word[1] .= $char;
                }
            }

            if (in_array($pos, [5, 8])) {
                $prevnumber = $char;
                if ($pos === 5 && $char > 0) {
                    $word[0] .= $char;
                }
                if ($pos === 8 && $char > 0) {
                    $word[1] .= $char;
                }
            }

            if (in_array($pos, [1, 4, 7])) {
                if ($char === 0 && $prevnumber === 1) {
                    $numberstring .= ' ' . self::$TENS[$prevnumber];
                } else {
                    if ($prevnumber === 1 && $char > 0) {
                        $numberstring .= ' ' . self::$TEENS[$char];
                    }
                    if ($prevnumber > 1  && $char > 0) {
                        $numberstring .= ' ' . self::$TENS[$prevnumber] . ' ' . self::$ONES[$char];
                    }
                    if ($prevnumber === 0 && $char > 0) {
                        $numberstring .= ' ' . self::$ONES[$char];
                    }
                    if ($prevnumber > 1  && $char === 0) {
                        $numberstring .= ' ' . self::$TENS[$prevnumber];
                    }
                }

                if ($pos === 4 && ($word[0] || $char > 0)) {
                    $numberstring .= ' thousand';
                }
                if ($pos === 7 && ($word[1] || $char > 0)) {
                    $numberstring .= ' million';
                }

                $prevnumber = 0;
            }

            if ($pos === 2) {
                $prevnumber = $char;
            }
        }

        $numberstring = trim(str_replace('  ', ' ', $numberstring));
        $result       = ucfirst($numberstring) . ' pesos';

        if ($decimal > 0) {
            $result .= ' and ' . ($decimal * 100) . '/100';
        }

        return $result;
    }

    public static function toProperCase(string $str): string
    {
        $str = ucwords(strtolower($str));

        foreach (['-', "'"] as $delimiter) {
            if (strpos($str, $delimiter) !== false) {
                $str = implode($delimiter, array_map('ucfirst', explode($delimiter, $str)));
            }
        }

        return $str;
    }
}
