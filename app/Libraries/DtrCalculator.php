<?php

namespace App\Libraries;

/**
 * Pure-PHP Daily Time Record (DTR) calculator for Job Order (JO) employees.
 *
 * Standard Philippine LGU 8-hour workday:
 *   AM: 08:00:00 - 12:00:00 (14,400 seconds)
 *   PM: 13:00:00 - 17:00:00 (14,400 seconds)
 *   Full day: 8 hours = 480 minutes = 28,800 seconds
 *
 * Early arrival and post-shift overtime are clamped to session bounds so they
 * never offset tardiness or undertime.
 */
class DtrCalculator
{
    public const AM_START        = 28800; // 08:00:00
    public const AM_END          = 43200; // 12:00:00
    public const PM_START        = 46800; // 13:00:00
    public const PM_END          = 61200; // 17:00:00
    public const SESSION_SECONDS = 14400; // 4 hours
    public const WORKDAY_SECONDS = 28800; // 8 hours

    public static function normalizeTime(?string $time): ?string
    {
        $secs = self::parseTimeToSeconds($time);
        if ($secs === null) {
            return null;
        }
        $h = intdiv($secs, 3600);
        $m = intdiv($secs % 3600, 60);
        $s = $secs % 60;
        return sprintf('%02d:%02d:%02d', $h, $m, $s);
    }

    public static function parseTimeToSeconds(?string $time): ?int
    {
        $time = trim((string) $time);
        if ($time === '') {
            return null;
        }
        if (!preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $time, $m)) {
            return null;
        }
        $h = (int) $m[1];
        $min = (int) $m[2];
        $sec = isset($m[3]) ? (int) $m[3] : 0;
        if ($h > 23 || $min > 59 || $sec > 59) {
            return null;
        }
        return ($h * 3600) + ($min * 60) + $sec;
    }

    public static function ratesForDaily(float $dailyRate): array
    {
        $dailyRate = max(0.0, round($dailyRate, 2));
        return [
            'daily_rate'      => $dailyRate,
            'hourly_rate'     => $dailyRate / 8.0,
            'per_minute_rate' => $dailyRate / 480.0,
            'per_second_rate' => $dailyRate / self::WORKDAY_SECONDS,
        ];
    }

    public static function calculateDay(
        ?string $amIn,
        ?string $amOut,
        ?string $pmIn,
        ?string $pmOut,
        float $dailyRate
    ): array {
        $dailyRate = max(0.0, round($dailyRate, 2));
        $am = self::calculateSession($amIn, $amOut, self::AM_START, self::AM_END);
        $pm = self::calculateSession($pmIn, $pmOut, self::PM_START, self::PM_END);

        $renderedSeconds  = $am['rendered'] + $pm['rendered'];
        $lateSeconds      = $am['late'] + $pm['late'];
        $undertimeSeconds = $am['undertime'] + $pm['undertime'];
        $perSecond        = $dailyRate / self::WORKDAY_SECONDS;

        return [
            'am_in'               => self::normalizeTime($amIn),
            'am_out'              => self::normalizeTime($amOut),
            'pm_in'               => self::normalizeTime($pmIn),
            'pm_out'              => self::normalizeTime($pmOut),
            'rendered_seconds'    => $renderedSeconds,
            'late_seconds'        => $lateSeconds,
            'undertime_seconds'   => $undertimeSeconds,
            'days_equivalent'     => round($renderedSeconds / self::WORKDAY_SECONDS, 6),
            'earned_pay'          => round($renderedSeconds * $perSecond, 2),
            'late_deduction'      => round($lateSeconds * $perSecond, 2),
            'undertime_deduction' => round($undertimeSeconds * $perSecond, 2),
        ];
    }

    /**
     * Aggregates daily logs for a month, computing exact cumulative per-second
     * earnings and splitting 1st Quincena (days 1-15) vs 2nd Quincena (days 16-end).
     *
     * @param array<int, array<string, mixed>> $dayRows Each row may have work_date and either precomputed *_seconds or am_in/am_out/pm_in/pm_out.
     */
    public static function summarizePeriod(array $dayRows, float $dailyRate): array
    {
        $rates = self::ratesForDaily($dailyRate);
        $dailyRate = $rates['daily_rate'];
        $perSecond = $rates['per_second_rate'];

        $daysWithLogs     = 0;
        $totalRendered    = 0;
        $totalLate        = 0;
        $totalUndertime   = 0;
        $q1Rendered       = 0;
        $q2Rendered       = 0;

        foreach ($dayRows as $row) {
            if (isset($row['rendered_seconds'], $row['late_seconds'], $row['undertime_seconds'])
                && !isset($row['_recalculate'])) {
                $rSec = max(0, (int) $row['rendered_seconds']);
                $lSec = max(0, (int) $row['late_seconds']);
                $uSec = max(0, (int) $row['undertime_seconds']);
            } else {
                $calc = self::calculateDay(
                    $row['am_in'] ?? null,
                    $row['am_out'] ?? null,
                    $row['pm_in'] ?? null,
                    $row['pm_out'] ?? null,
                    $dailyRate
                );
                $rSec = $calc['rendered_seconds'];
                $lSec = $calc['late_seconds'];
                $uSec = $calc['undertime_seconds'];
            }

            if ($rSec > 0 || $lSec > 0 || $uSec > 0) {
                $daysWithLogs++;
            }

            $totalRendered  += $rSec;
            $totalLate      += $lSec;
            $totalUndertime += $uSec;

            $dayOfMonth = isset($row['work_date']) ? (int) substr((string) $row['work_date'], 8, 2) : 1;
            if ($dayOfMonth <= 15) {
                $q1Rendered += $rSec;
            } else {
                $q2Rendered += $rSec;
            }
        }

        $grossEarned        = round($totalRendered * $perSecond, 2);
        $q1Earned           = round($q1Rendered * $perSecond, 2);
        // Keep q1 + q2 equal to grossEarned to the centavo
        $q2Earned           = round($grossEarned - $q1Earned, 2);
        $lateDeduction      = round($totalLate * $perSecond, 2);
        $undertimeDeduction = round($totalUndertime * $perSecond, 2);

        $summary = [
            'daily_rate'               => $dailyRate,
            'hourly_rate'              => round($rates['hourly_rate'], 4),
            'per_minute_rate'          => round($rates['per_minute_rate'], 6),
            'per_second_rate'          => round($rates['per_second_rate'], 8),
            'days_with_logs'           => $daysWithLogs,
            'rendered_seconds'         => $totalRendered,
            'late_seconds'             => $totalLate,
            'undertime_seconds'        => $totalUndertime,
            'rendered_days_equivalent' => round($totalRendered / self::WORKDAY_SECONDS, 6),
            'rendered_formatted'       => self::formatDuration($totalRendered, true),
            'late_formatted'           => self::formatDuration($totalLate, false),
            'undertime_formatted'      => self::formatDuration($totalUndertime, false),
            'gross_earned'             => $grossEarned,
            'late_deduction'           => $lateDeduction,
            'undertime_deduction'      => $undertimeDeduction,
            'q1_rendered_seconds'      => $q1Rendered,
            'q2_rendered_seconds'      => $q2Rendered,
            'first_quincena_earned'    => $q1Earned,
            'second_quincena_earned'   => $q2Earned,
        ];
        $summary['dtr_snapshot'] = json_encode($summary);

        return $summary;
    }

    public static function formatDuration(int $seconds, bool $includeDays = false): string
    {
        $seconds = max(0, $seconds);
        if ($includeDays) {
            $days = intdiv($seconds, self::WORKDAY_SECONDS);
            $rem  = $seconds % self::WORKDAY_SECONDS;
            $h    = intdiv($rem, 3600);
            $m    = intdiv($rem % 3600, 60);
            $s    = $rem % 60;
            return sprintf('%dd %02dh %02dm %02ds', $days, $h, $m, $s);
        }
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;
        return sprintf('%02dh %02dm %02ds', $h, $m, $s);
    }

    private static function calculateSession(?string $inStr, ?string $outStr, int $start, int $end): array
    {
        $in  = self::parseTimeToSeconds($inStr);
        $out = self::parseTimeToSeconds($outStr);

        if ($in === null || $out === null) {
            return ['rendered' => 0, 'late' => 0, 'undertime' => 0];
        }

        $effIn  = max($in, $start);
        $effOut = min($out, $end);

        if ($effOut <= $effIn) {
            return ['rendered' => 0, 'late' => $end - $start, 'undertime' => 0];
        }

        return [
            'rendered'  => $effOut - $effIn,
            'late'      => max(0, min($in, $end) - $start),
            'undertime' => max(0, $end - max($out, $start)),
        ];
    }
}
