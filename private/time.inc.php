<?php

function time_nowInUtc()
{
	return date_create("now", timezone_open("UTC"));
}


function time_formatIcsDateTime($datetimeLocal)
{
	$datetimeUtc = time_convertToUtc($datetimeLocal);
	return date_format($datetimeUtc, "Ymd") . "T" . date_format($datetimeUtc, "His") . "Z";
}


function time_convertToUtc($datetime)
{
	$utcDatetime = clone $datetime;
	date_timezone_set($utcDatetime, timezone_open("UTC"));
	return $utcDatetime;
}


function time_formatIsoDateTime($datetime)
{
	return date_format($datetime, "c");
}
