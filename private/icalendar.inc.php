<?php

require_once("config.inc.php");


function escapeText($text)
{
	$search = array
	(
		"/\\\/",
		"/\n/",
		"/,/",
		"/;/"
	);

	$replace = array
	(
		"\\\\\\",
		"\\n",
		"\\,",
		"\\;"
	); 

	// escape characters that need escaping
	$text = preg_replace($search, $replace, $text);

	// remove any remaining control characters
	$text = preg_replace('/[[:cntrl:]]/', '', $text);

	return $text;
}


function icalendar_outputIcs($events, $prodid, $calendarName, $titlePrefix)
{
	$dtstamp = time_formatIcsDateTime(time_nowInUtc());

	header("Content-type:text/calendar");
	header("Content-Disposition: attachment; filename=calendar.ics");

	echo "BEGIN:VCALENDAR\r\n";
	echo "VERSION:2.0\r\n";
	echo "PRODID:$prodid\r\n";
	echo "METHOD:PUBLISH\r\n";
	echo "X-WR-CALNAME:$calendarName\r\n";

	// suggest clients look for updates every hour - ignored by most calendars!
	echo "X-PUBLISHED-TTL:PT1H\r\n";
	echo "REFRESH-INTERVAL;VALUE=DURATION:PT1H\r\n";

	foreach ($events as $event)
	{
		echo "BEGIN:VEVENT\r\n";

		echo "DTSTAMP:" . $dtstamp . "\r\n";

		echo "DTSTART:" . time_formatIcsDateTime($event["start"]) . "\r\n";
		echo "DTEND:" . time_formatIcsDateTime($event["end"]) . "\r\n";

		echo "SUMMARY:" . $titlePrefix . escapeText($event["title"]) . "\r\n";

		// we don't have any unique identifiers, so fake one using PRODID, calendar name,
		// event title, and start & end times

		$uid = md5($prodid . $calendarName . $event["title"] . time_formatIsoDateTime($event["start"]) . time_formatIsoDateTime($event["end"]));

		echo "UID:" . $uid . "\r\n";

		echo "TRANSP:TRANSPARENT\r\n";

		echo "END:VEVENT\r\n";
	}

	echo "END:VCALENDAR\r\n";
}
