<?php
/**
 * Calendar logic for the Today page and block.
 *
 * Works on plain event rows (see mod_library_EventHandler::getAllWithPublications()) so that it can
 * be tested without a database.
 *
 * @package		library
 */

defined("ICMS_ROOT_PATH") or die("ICMS root path not defined");

/**
 * Easter Sunday (Gregorian), as a UTC DateTimeImmutable
 */
function library_easter($year)
{
	$a = $year % 19;
	$b = intdiv($year, 100);
	$c = $year % 100;
	$h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
	$l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
	$m = intdiv($a + 11 * $h + 22 * $l, 451);
	$n = $h + $l - 7 * $m + 114;

	return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, intdiv($n, 31), $n % 31 + 1), new DateTimeZone('UTC'));
}

/**
 * Ascension Day (Easter + 39 days)
 */
function library_ascension($year)
{
	return library_easter($year)->modify('+39 days');
}

/**
 * Signed difference in whole days between two UTC dates (to - from)
 */
function library_days_between(DateTimeImmutable $from, DateTimeImmutable $to)
{
	return (int)round(($to->getTimestamp() - $from->getTimestamp()) / 86400);
}

/**
 * Builds a UTC date, clamping 29 February to 28 February in non-leap years
 */
function library_make_date($year, $month, $day)
{
	if ($month == 2 && $day == 29 && !checkdate(2, 29, $year)) {
		$day = 28;
	}

	return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day), new DateTimeZone('UTC'));
}

/**
 * Returns the event row that is closest to $now (its yearly recurrence nearest to the date,
 * also across New Year), annotated with 'occurrence' (DateTimeImmutable), 'diff' (days, negative
 * = past) and 'age' (years since the event).
 *
 * @param array $events
 * @param DateTimeImmutable $now
 * @return array|NULL
 */
function library_closest_event(array $events, DateTimeImmutable $now)
{
	$best = NULL;
	$year = (int)$now->format('Y');
	foreach ($events as $event) {
		foreach ([-1, 0, 1] as $k) {
			$occurrence = library_make_date($year + $k, (int)$event['event_month'], (int)$event['event_day']);
			$diff = library_days_between($now, $occurrence);
			// prefer the smaller distance, and on a tie the upcoming one
			if ($best === NULL || abs($diff) < abs($best['diff']) || (abs($diff) == abs($best['diff']) && $diff > $best['diff'])) {
				$best = $event + ['occurrence' => $occurrence, 'diff' => $diff,
					'age' => $event['event_year'] ? (int)$occurrence->format('Y') - (int)$event['event_year'] : NULL];
			}
		}
	}

	return $best;
}

/**
 * Events with a round anniversary in the year of $now (every 25 years), oldest first
 *
 * @return array rows with 'age' and 'occurrence'
 */
function library_anniversaries(array $events, DateTimeImmutable $now)
{
	$year = (int)$now->format('Y');
	$result = [];
	foreach ($events as $event) {
		$age = $event['event_year'] ? $year - (int)$event['event_year'] : 0;
		if ($age > 0 && $age % 25 == 0) {
			$result[] = $event + ['age' => $age, 'occurrence' => library_make_date($year, (int)$event['event_month'], (int)$event['event_day'])];
		}
	}
	usort($result, function ($a, $b) { return $a['occurrence'] <=> $b['occurrence']; });

	return $result;
}

/**
 * The next $limit events after $now (excluding the closest one if given), soonest first
 *
 * @return array rows with 'occurrence', 'diff'
 */
function library_upcoming_events(array $events, DateTimeImmutable $now, $limit = 3, $exclude_id = NULL)
{
	$year = (int)$now->format('Y');
	$result = [];
	foreach ($events as $event) {
		if ($exclude_id !== NULL && $event['event_id'] == $exclude_id) {
			continue;
		}
		$occurrence = library_make_date($year, (int)$event['event_month'], (int)$event['event_day']);
		if ($occurrence < $now) {
			$occurrence = library_make_date($year + 1, (int)$event['event_month'], (int)$event['event_day']);
		}
		$result[] = $event + ['occurrence' => $occurrence, 'diff' => library_days_between($now, $occurrence),
			'age' => $event['event_year'] ? (int)$occurrence->format('Y') - (int)$event['event_year'] : NULL];
	}
	usort($result, function ($a, $b) { return $a['diff'] <=> $b['diff']; });

	return array_slice($result, 0, $limit);
}

/**
 * Human readable distance in days
 */
function library_days_label($diff)
{
	if ($diff == 0) {
		return _CO_LIBRARY_TODAY_SAME_DAY;
	}
	if ($diff == 1) {
		return _CO_LIBRARY_TODAY_TOMORROW;
	}
	if ($diff == -1) {
		return _CO_LIBRARY_TODAY_YESTERDAY;
	}

	return $diff > 0 ? sprintf(_CO_LIBRARY_TODAY_IN_DAYS, $diff) : sprintf(_CO_LIBRARY_TODAY_DAYS_AGO_N, -$diff);
}

/**
 * Formats a date like "27 March 1482" or "27 March" (English month names)
 */
function library_format_date(DateTimeImmutable $date, $with_year = TRUE)
{
	return $date->format($with_year ? 'j F Y' : 'j F');
}

/**
 * Prepares an event row for the templates
 */
function library_event_for_display(array $event, $now_year)
{
	$link = ICMS_URL . '/modules/library/publication.php?publication_id=' . (int)$event['publication_id'];
	if (!empty($event['short_url'])) {
		$link .= '&amp;title=' . $event['short_url'];
	}

	return [
		'description' => $event['event_description'],
		'day_month' => library_format_date($event['occurrence'], FALSE),
		'full_date' => $event['event_year']
			? library_format_date(library_make_date((int)$event['event_year'], (int)$event['event_month'], (int)$event['event_day']))
			: library_format_date($event['occurrence'], FALSE),
		'year' => (int)$event['event_year'],
		'age' => $event['age'],
		'when' => library_days_label($event['diff']),
		'iso' => $event['occurrence']->format('Y-m-d'),
		'article_title' => $event['title'],
		'article_url' => $link];
}
