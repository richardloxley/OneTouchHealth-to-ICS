<?php

require_once("private/config.inc.php");
require_once("private/onetouch.inc.php");
require_once("private/icalendar.inc.php");

$events = onetouch_getEvents();

icalendar_outputIcs($events, $PRODID, $CALENDAR_NAME, $TITLE_PREFIX);
