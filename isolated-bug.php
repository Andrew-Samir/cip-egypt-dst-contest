<?php
/**
 * CIP Contest Isolate — Egypt Summer Time / Clock Display Bug
 *
 * Extracted & simplified from Softxpert CIP (legacy time-tracking portal).
 * These snippets mirror the real clock-in → GMT store → local display path.
 *
 * DO NOT treat this as a drop-in CIP patch file — it is a contest harness.
 */

// ---------------------------------------------------------------------------
// Seed data (from CIP timezone seed)
// ---------------------------------------------------------------------------
// id=48, name='(GMT+02:00) Cairo', code='Africa/Cairo', difference_from_gmt=2
// (difference_from_gmt column was later dropped; the display name remained.)

final class ContestTimezone
{
    public $id;
    public $name;
    public $code;

    public function __construct($id, $name, $code)
    {
        $this->id = $id;
        $this->name = $name;
        $this->code = $code;
    }

    /** Mirrors Timezone::getOffset() — numeric hours from IANA zone "now". */
    public function getOffset()
    {
        $dateTimeZone = new DateTimeZone($this->code);
        return $dateTimeZone->getOffset(new DateTime('now')) / 3600;
    }

    /**
     * Mirrors Timezone::getTimezoneValue().
     * Must NOT parse the stale "(GMT+02:00)" label — Egypt DST makes summer UTC+3.
     * Derive from IANA zone so winter stays +2 and summer is +3.
     */
    public function getTimezoneValue()
    {
        $offset = $this->getOffset();
        $sign = $offset >= 0 ? '+' : '-';
        $abs = abs($offset);
        $hours = (int) floor($abs);
        $minutes = (int) round(($abs - $hours) * 60);
        return sprintf('GMT%s%02d:%02d', $sign, $hours, $minutes);
    }
}

// ---------------------------------------------------------------------------
// Mirrors CompanyNameFilter — sets PHP default TZ from person/company
// ---------------------------------------------------------------------------
function cip_set_request_timezone($ianaCode)
{
    date_default_timezone_set($ianaCode);
}

// ---------------------------------------------------------------------------
// Mirrors Timesheet::setClockInInfo — captures "now" as local wall string
// ---------------------------------------------------------------------------
const TIMESHEET_SAVING_FORMAT = 'Y-m-d H:i';

function cip_capture_clock_in_local_string()
{
    return date(TIMESHEET_SAVING_FORMAT);
}

// ---------------------------------------------------------------------------
// Mirrors clockPortalRecord::_set — stores timestamp/time columns as GMT
// ---------------------------------------------------------------------------
function cip_store_as_gmt($localWallString)
{
    // Interpret wall time in the request IANA zone, then persist GMT-at-rest.
    $localTz = new DateTimeZone(date_default_timezone_get());
    $dt = DateTime::createFromFormat('Y-m-d H:i', $localWallString, $localTz);
    if (!$dt) {
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $localWallString, $localTz);
    }
    if (!$dt) {
        return null;
    }
    $dt->setTimezone(new DateTimeZone('GMT'));
    return $dt->format('Y-m-d H:i:s');
}

// ---------------------------------------------------------------------------
// Mirrors clockPortalRecord::convertTimeToCurrentTimezone
// ---------------------------------------------------------------------------
function cip_convert_gmt_string_to_current_timezone($gmtValueFromDb)
{
    // DB value is GMT; do not strtotime() it in the local zone first.
    $dateTimeObject = new DateTime($gmtValueFromDb, new DateTimeZone('GMT'));
    $dateTimeObject->setTimezone(new DateTimeZone(date_default_timezone_get()));
    return $dateTimeObject;
}

// ---------------------------------------------------------------------------
// Mirrors Timesheet::getClockInView
// ---------------------------------------------------------------------------
function cip_get_clock_in_view($gmtValueFromDb, $format = TIMESHEET_SAVING_FORMAT)
{
    $dt = cip_convert_gmt_string_to_current_timezone($gmtValueFromDb);
    return $dt->format($format);
}

// ---------------------------------------------------------------------------
// Mirrors CIPCalendar.js calcTZDate — prefer IANA; fixed offset ignores DST.
// ---------------------------------------------------------------------------
function cip_calc_tz_date_from_offset($utcTimestamp, $offsetHours)
{
    // JS: utc = d.getTime() + (d.getTimezoneOffset()*60000)
    //     nd  = new Date(utc + (3600000 * offset))
    return $utcTimestamp + (int) round($offsetHours * 3600);
}

/** DST-safe replacement: apply Africa/Cairo (or any IANA) offset at that instant. */
function cip_calc_tz_date_from_iana($utcTimestamp, $ianaCode)
{
    $at = new DateTime('@' . $utcTimestamp);
    $offsetHours = (new DateTimeZone($ianaCode))->getOffset($at) / 3600;
    return cip_calc_tz_date_from_offset($utcTimestamp, $offsetHours);
}

// ---------------------------------------------------------------------------
// Mirrors DateTimeUtil fragment — do not resolve Cairo via static UTC offset.
// Always use person timezone IANA code (e.g. Africa/Cairo).
// ---------------------------------------------------------------------------
$CIP_ZONE_LIST = array(
    'Europe/Minsk' => 2.00,
    'Asia/Kuwait'  => 3.00,
    // Africa/Cairo omitted on purpose: its offset is seasonal (+2/+3).
);
