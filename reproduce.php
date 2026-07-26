<?php
/**
 * Quick reproduction (run: php reproduce.php)
 *
 * Scenario: Wall clock in Cairo summer is 09:00 (UTC+3).
 * Fix: use IANA Africa/Cairo (DST-aware) for capture/store/display — not fixed +2.
 */

require __DIR__ . '/isolated-bug.php';

echo "=== CIP Egypt summer-time bug reproduction ===\n\n";

$cairo = new ContestTimezone(48, '(GMT+02:00) Cairo', 'Africa/Cairo');
echo "DB label: {$cairo->name}\n";
echo "IANA code: {$cairo->code}\n";
echo "IANA-derived value: {$cairo->getTimezoneValue()}\n\n";

// True instant: 2026-07-20 06:00:00 UTC == 09:00 Cairo summer (EEST, +3)
$utcInstant = new DateTime('2026-07-20 06:00:00', new DateTimeZone('UTC'));
echo "True UTC instant: " . $utcInstant->format('Y-m-d H:i:s') . " UTC\n";
echo "True Cairo summer wall: " . (clone $utcInstant)->setTimezone(new DateTimeZone('Africa/Cairo'))->format('Y-m-d H:i:s T') . "\n\n";

// --- Path A: Africa/Cairo summer (must show 09:00) ---
cip_set_request_timezone($cairo->code);
$localSummer = (new DateTime('2026-07-20 06:00:00', new DateTimeZone('UTC')))
    ->setTimezone(new DateTimeZone('Africa/Cairo'))
    ->format('Y-m-d H:i');
$storedSummer = cip_store_as_gmt($localSummer);
$viewSummer = cip_get_clock_in_view($storedSummer);
echo "[Africa/Cairo summer]\n";
echo "  capture local: $localSummer\n";
echo "  stored GMT:    $storedSummer\n";
echo "  displayed:     $viewSummer\n\n";

// --- Path B: Africa/Cairo winter (must stay 08:00 for UTC 06:00 — not forced +3) ---
$localWinter = (new DateTime('2026-01-15 06:00:00', new DateTimeZone('UTC')))
    ->setTimezone(new DateTimeZone('Africa/Cairo'))
    ->format('Y-m-d H:i');
$storedWinter = cip_store_as_gmt($localWinter);
$viewWinter = cip_get_clock_in_view($storedWinter);
echo "[Africa/Cairo winter]\n";
echo "  capture local: $localWinter\n";
echo "  stored GMT:    $storedWinter\n";
echo "  displayed:     $viewWinter\n\n";

$utcTs = (new DateTime('2026-07-20 06:00:00', new DateTimeZone('UTC')))->getTimestamp();
$jsStyle = cip_calc_tz_date_from_iana($utcTs, $cairo->code);
echo "IANA calcTZDate-style summer wall: " . gmdate('H:i', $jsStyle) . "\n";
echo "Timezone::getOffset() now: " . $cairo->getOffset() . "\n";
