<?php

namespace App\Services;

use App\Models\SchoolHoliday;
use App\Models\Setting;
use Carbon\Carbon;

class AcademicCalendar
{
    public static function dayOfWeekIndonesian(string $date): string
    {
        return match (Carbon::parse($date)->dayOfWeek) {
            Carbon::SUNDAY => 'ahad',
            Carbon::MONDAY => 'senin',
            Carbon::TUESDAY => 'selasa',
            Carbon::WEDNESDAY => 'rabu',
            Carbon::THURSDAY => 'kamis',
            Carbon::FRIDAY => 'jumat',
            Carbon::SATURDAY => 'sabtu',
        };
    }

    /**
     * @return array{is_holiday: bool, reason: string, type: string}|null
     */
    public static function holidayInfoForDate(string $date): ?array
    {
        $specific = SchoolHoliday::findForDate($date);
        if ($specific) {
            return [
                'is_holiday' => true,
                'reason' => $specific->title,
                'type' => $specific->type,
            ];
        }

        $weeklyRaw = Setting::getAllCached()['weekly_holidays'] ?? 'jumat';
        $weeklyDays = array_filter(array_map('trim', explode(',', strtolower($weeklyRaw))));
        $dayName = self::dayOfWeekIndonesian($date);

        if (in_array($dayName, $weeklyDays, true)) {
            return [
                'is_holiday' => true,
                'reason' => 'Hari Libur Mingguan ('.ucfirst($dayName).')',
                'type' => 'weekly',
            ];
        }

        return null;
    }

    public static function dayOrderSql(string $column = 'day_of_week'): string
    {
        return "CASE {$column} WHEN 'sabtu' THEN 1 WHEN 'ahad' THEN 2 WHEN 'senin' THEN 3 WHEN 'selasa' THEN 4 WHEN 'rabu' THEN 5 WHEN 'kamis' THEN 6 WHEN 'jumat' THEN 7 ELSE 8 END";
    }
}
