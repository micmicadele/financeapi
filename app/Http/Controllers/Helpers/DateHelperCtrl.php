<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use DateTime;

class DateHelperCtrl extends Controller
{
    //
    public function dateRangeHandler(object $data)
    {
        //define post data
        $year = (int) $data->yr;
        $month = $data->mnth;

        //date range (start and end) on chosen month
        $start_period = date('Y-m-01', strtotime($year . '-' . $month . '-' . '01'));
        $end_period = date('Y-m-t', strtotime($start_period));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }

    public function getInfoBetweenDate(object $data)
    {
        $start_date = new DateTime($data->start_period);
        $end_date = new DateTime($data->end_period);

        $date_data = $start_date->diff($end_date);

        return $date_data;
    }

    public function getDateFormats($date)
    {
        $parse_date = Carbon::parse($this->fixDateFormat($date));

        return response()->json((object)  [
            "month" => (clone $parse_date)->format("m"),
            "month_long" => (clone $parse_date)->format("F"),
            "month_short" => (clone $parse_date)->format("M"),
            "year" => (clone $parse_date)->format("Y"),
            "day" => (clone $parse_date)->format("d"),
            "day_long" => (clone $parse_date)->format("l"),
            "day_short" => (clone $parse_date)->format("D"),
        ]);
    }

    public function fixDateFormat($date)
    {
        return str_replace([
            ':AM',
            ':PM'
        ], '', $date);
    }

    public function getDates($from, $to)
    {
        $date_from = Carbon::parse($this->fixDateFormat($from))->format("m/d/Y");
        $date_to = Carbon::parse($this->fixDateFormat($to))->format("m/d/Y");
        $nextmonth = Carbon::parse($this->fixDateFormat($to))->addDay()->format("m/d/Y");
        $nextmonth1 = Carbon::parse($this->fixDateFormat($to))->addDay()->format("m/t/Y");
        $last_month = Carbon::parse($this->fixDateFormat($from))->subMonth()->format("m/d/Y");
        $curr_month = Carbon::parse($this->fixDateFormat($from))->format("n");
        $curr_year = Carbon::parse($this->fixDateFormat($from))->format("Y");
        $prev_year = Carbon::parse($this->fixDateFormat($from))->subYear()->format("Y");
        $bookdate = Carbon::parse($this->fixDateFormat($from))->format("m/t/Y");
        $yearmonth = Carbon::parse($this->fixDateFormat($from))->format("Y-m");

        return ["date_from" => $date_from, "date_to" => $date_to, "last_month" => $last_month, "nextmonth" => $nextmonth, "nextmonth1" => $nextmonth1, "curr_month" => $curr_month, "curr_year" => $curr_year, "prev_year" => $prev_year, "bookdate" => $bookdate, "yearmonth" => $yearmonth];
    }
}
