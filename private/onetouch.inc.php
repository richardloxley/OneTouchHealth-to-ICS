<?php

require_once("config.inc.php");
require_once("time.inc.php");


// inspired by https://webscraping.ai/faq/php/how-can-i-scrape-data-from-a-website-that-requires-login-using-php


function extractCsrfToken($html)
{
	if (preg_match('/<body[^>]*data-token=["\']([^"\']+)["\']/', $html, $matches))
	{
		return $matches[1];
	}

	return null;
}


function onetouch_getEvents()
{
	global $USERNAME;
	global $PASSWORD;
	global $LOGIN_URL;
	global $POST_LOGIN_URL;
	global $CALENDAR_URL;

	$cookieFile = tempnam(sys_get_temp_dir(), 'cookies_');
	$ch = curl_init();

	// debugging
	// $fp = fopen('/tmp/curl_debug', 'w');
	// curl_setopt($ch, CURLOPT_VERBOSE, 1);
	// curl_setopt($ch, CURLOPT_STDERR, $fp);

	curl_setopt_array($ch,
	[
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_COOKIEJAR => $cookieFile,
		CURLOPT_COOKIEFILE => $cookieFile,
		CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
		CURLOPT_SSL_VERIFYPEER => false,
		CURLOPT_TIMEOUT => 30
	]);


	// first, get the login page to extract any CSRF tokens
	curl_setopt($ch, CURLOPT_URL, $LOGIN_URL);
	curl_setopt($ch, CURLOPT_HTTPGET, true);
	$loginPage = curl_exec($ch);

	if ($loginPage === false)
	{
		error_log('Failed to fetch login page: ' . curl_error($ch));
		http_response_code(500);
		exit(0);
	}

	// extract CSRF token
	$csrfToken = extractCsrfToken($loginPage);

	// Prepare login data
	$postData =
	[
		"username" => $USERNAME,
		"password" => $PASSWORD,
		"remember" => "false",
		"action" => "login",
	];

	// Send login request
	curl_setopt_array($ch,
	[
		CURLOPT_URL => $POST_LOGIN_URL,
		CURLOPT_POST => true,
		CURLOPT_POSTFIELDS => http_build_query($postData),
		CURLOPT_HTTPHEADER => ["X-Csrf-Token: $csrfToken"],
	]);

	$response = curl_exec($ch);

	if ($response === false)
	{
		error_log('Login request failed: ' . curl_error($ch));
		http_response_code(500);
		exit(0);
	}

	$json = json_decode($response, true);
	if (!isset($json["status"]) || $json["status"] !== "success")
	{
		error_log("Login rejected: $response");
		http_response_code(500);
		exit(0);
	}


	// get the content

	curl_setopt_array($ch,
	[
		CURLOPT_URL => $CALENDAR_URL,
		CURLOPT_HTTPGET => true
	]);

	$calendarHtml = curl_exec($ch);

	if ($calendarHtml === false)
	{
		error_log('Failed to fetch calendar page: ' . curl_error($ch));
		http_response_code(500);
		exit(0);
	}

	return onetouch_parseEvents($calendarHtml);
}


function onetouch_parseEvents($html)
{
	global $TIMEZONE;

	if (preg_match('/var events = (\[[^]]+])/', $html, $matches))
	{
		$eventText = $matches[1];

		// replace straight single quotes with curly ones (to cope with e.g. O\'Sullivan)
		$eventText = str_replace("\\'", "’", $eventText);

		// remove multiple whitespace
		$eventText = preg_replace('/\s+/', ' ', $eventText);

		if (preg_match_all('/{[^}]+}/', $eventText, $eventMatches))
		{
			$events = [];

			foreach($eventMatches[0] as $event)
			{
				$title = "Unknown";

				if (preg_match('/title:[^\'"]["\']([^"\'"]*)/', $event, $titleMatch))
				{
					$title = $titleMatch[1];
				}

				// ignore -1 expressions in dates (as the returned text can have an expression to change
				// 1-indexed values to 0-indexed values)
				// e.g. start: new Date(2025, (12-1), 20, 11, 15),

				if (preg_match('/start:[^(]+\(([^,]*),[ (]*([^-,]*)[^,]*,[ (]*([^-,]*)[^,]*,[ (]*([^-,]*)[^,]*,[ (]*([^-,)]*)[^),]*/', $event, $startMatch))
				{
					$startYear = $startMatch[1];
					$startMonth = $startMatch[2];
					$startDay = $startMatch[3];
					$startHour = $startMatch[4];
					$startMinute = $startMatch[5];
					$start = date_create("$startYear/$startMonth/$startDay $startHour:$startMinute:00", timezone_open($TIMEZONE));

					if (preg_match('/end:[^(]+\(([^,]*),[ (]*([^-,]*)[^,]*,[ (]*([^-,]*)[^,]*,[ (]*([^-,]*)[^,]*,[ (]*([^-,)]*)[^),]*/', $event, $endMatch))
					{
						$endYear = $endMatch[1];
						$endMonth = $endMatch[2];
						$endDay = $endMatch[3];
						$endHour = $endMatch[4];
						$endMinute = $endMatch[5];
						$end = date_create("$endYear/$endMonth/$endDay $endHour:$endMinute:00", timezone_open($TIMEZONE));

						$events[] =
						[
							"title" => $title,
							"start" => $start,
							"end" => $end,
						];
					}
					else
					{
						error_log('Missing end time, skipping');
					}
				}
				else
				{
					error_log('Missing start time, skipping');
				}
			}

			return $events;
		}
		else
		{
			error_log('Failed to parse events');
			http_response_code(500);
			exit(0);
		}
	}
	else
	{
		error_log('Failed to parse calendar HTML');
		http_response_code(500);
		exit(0);
	}
}
