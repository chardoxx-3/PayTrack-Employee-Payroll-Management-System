<?php

use App\Libraries\DtrCalculator;
use CodeIgniter\Test\CIUnitTestCase;

final class DtrCalculatorTest extends CIUnitTestCase
{
    public function testFullWorkdayRendersExactly28800SecondsWithZeroLate(): void
    {
        $day = DtrCalculator::calculateDay('08:00:00', '12:00:00', '13:00:00', '17:00:00', 500.00);

        $this->assertSame(28800, $day['rendered_seconds']);
        $this->assertSame(0, $day['late_seconds']);
        $this->assertSame(0, $day['undertime_seconds']);
        $this->assertSame(1.0, $day['days_equivalent']);
        $this->assertSame(500.00, $day['earned_pay']);
        $this->assertSame(0.0, $day['late_deduction']);
    }

    public function testPerMinuteAndPerSecondTardinessDeductionIsExact(): void
    {
        // Arrived 08:15:30 -> 15m 30s = 930 seconds late; rendered = 27,870 seconds
        $day = DtrCalculator::calculateDay('08:15:30', '12:00:00', '13:00:00', '17:00:00', 576.00);

        // Daily rate 576 => 72/hr, 1.20/min, 0.02/sec (exact decimals for clean assertions)
        $this->assertSame(930, $day['late_seconds']);
        $this->assertSame(27870, $day['rendered_seconds']);
        $this->assertSame(0, $day['undertime_seconds']);
        $this->assertSame(18.60, $day['late_deduction']);
        $this->assertSame(557.40, $day['earned_pay']);
    }

    public function testEarlyArrivalAndOvertimeClampedSoTheyNeverOffsetTardiness(): void
    {
        // Arrived 07:30:00 (clamped to 08:00:00), left AM 12:15:00 (clamped to 12:00:00),
        // PM arrived 13:10:00 (600s late), PM left 17:30:00 (clamped to 17:00:00)
        $day = DtrCalculator::calculateDay('07:30:00', '12:15:00', '13:10:00', '17:30:00', 576.00);

        $this->assertSame(28200, $day['rendered_seconds']);
        $this->assertSame(600, $day['late_seconds']);
        $this->assertSame(0, $day['undertime_seconds']);
        $this->assertSame(12.00, $day['late_deduction']);
        $this->assertSame(564.00, $day['earned_pay']);
    }

    public function testHalfDayAndUndertimeCalculation(): void
    {
        // AM only, left 30 minutes early (11:30:00) -> rendered 3h30m = 12,600s, undertime = 1,800s
        $half = DtrCalculator::calculateDay('08:00:00', '11:30:00', '', '', 576.00);
        $this->assertSame(12600, $half['rendered_seconds']);
        $this->assertSame(0, $half['late_seconds']);
        $this->assertSame(1800, $half['undertime_seconds']);
        $this->assertSame(252.00, $half['earned_pay']);
        $this->assertSame(36.00, $half['undertime_deduction']);

        // Absent day -> all zeros
        $absent = DtrCalculator::calculateDay('', '', '', '', 576.00);
        $this->assertSame(0, $absent['rendered_seconds']);
        $this->assertSame(0.0, $absent['earned_pay']);
    }

    public function testPeriodSummarySplitsQuincenasByRenderedTime(): void
    {
        $rows = [
            // 1st half (day 5): full day = 28,800s => 576.00
            ['work_date' => '2026-11-05', 'am_in' => '08:00:00', 'am_out' => '12:00:00', 'pm_in' => '13:00:00', 'pm_out' => '17:00:00', '_recalculate' => true],
            // 2nd half (day 16): 10m 30s late (630s) => 28,170s => 563.40
            ['work_date' => '2026-11-16', 'am_in' => '08:10:30', 'am_out' => '12:00:00', 'pm_in' => '13:00:00', 'pm_out' => '17:00:00', '_recalculate' => true],
        ];

        $sum = DtrCalculator::summarizePeriod($rows, 576.00);
        $this->assertSame(2, $sum['days_with_logs']);
        $this->assertSame(56970, $sum['rendered_seconds']);
        $this->assertSame(630, $sum['late_seconds']);
        $this->assertSame('1d 07h 49m 30s', $sum['rendered_formatted']);
        $this->assertSame('00h 10m 30s', $sum['late_formatted']);
        $this->assertSame(576.00, $sum['first_quincena_earned']);
        $this->assertSame(563.40, $sum['second_quincena_earned']);
        $this->assertSame(1139.40, $sum['gross_earned']);
        $this->assertSame(12.60, $sum['late_deduction']);
    }
}
