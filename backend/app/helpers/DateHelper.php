<?php
namespace App\Helpers;

class DateHelper {
    
    /**
     * Format date to human readable format
     */
    public static function format($date, $format = 'Y-m-d H:i:s') {
        if (!$date) {
            return '';
        }
        
        $dt = new \DateTime($date);
        return $dt->format($format);
    }
    
    /**
     * Format date for display
     */
    public static function display($date, $withTime = false) {
        if (!$date) {
            return '';
        }
        
        $dt = new \DateTime($date);
        
        if ($withTime) {
            return $dt->format('M d, Y h:i A');
        }
        
        return $dt->format('M d, Y');
    }
    
    /**
     * Get date difference in days
     */
    public static function diffInDays($date1, $date2 = null) {
        if ($date2 === null) {
            $date2 = date('Y-m-d H:i:s');
        }
        
        $dt1 = new \DateTime($date1);
        $dt2 = new \DateTime($date2);
        
        $diff = $dt1->diff($dt2);
        return $diff->days;
    }
    
    /**
     * Get date difference in hours
     */
    public static function diffInHours($date1, $date2 = null) {
        if ($date2 === null) {
            $date2 = date('Y-m-d H:i:s');
        }
        
        $dt1 = new \DateTime($date1);
        $dt2 = new \DateTime($date2);
        
        $diff = $dt1->diff($dt2);
        return ($diff->days * 24) + $diff->h;
    }
    
    /**
     * Get date difference in minutes
     */
    public static function diffInMinutes($date1, $date2 = null) {
        if ($date2 === null) {
            $date2 = date('Y-m-d H:i:s');
        }
        
        $dt1 = new \DateTime($date1);
        $dt2 = new \DateTime($date2);
        
        $diff = $dt1->diff($dt2);
        return ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i;
    }
    
    /**
     * Get date difference in seconds
     */
    public static function diffInSeconds($date1, $date2 = null) {
        if ($date2 === null) {
            $date2 = date('Y-m-d H:i:s');
        }
        
        $dt1 = new \DateTime($date1);
        $dt2 = new \DateTime($date2);
        
        $diff = $dt1->diff($dt2);
        return ($diff->days * 24 * 60 * 60) + ($diff->h * 60 * 60) + ($diff->i * 60) + $diff->s;
    }
    
    /**
     * Check if date is today
     */
    public static function isToday($date) {
        $dt = new \DateTime($date);
        $today = new \DateTime('today');
        
        return $dt->format('Y-m-d') === $today->format('Y-m-d');
    }
    
    /**
     * Check if date is yesterday
     */
    public static function isYesterday($date) {
        $dt = new \DateTime($date);
        $yesterday = new \DateTime('yesterday');
        
        return $dt->format('Y-m-d') === $yesterday->format('Y-m-d');
    }
    
    /**
     * Check if date is tomorrow
     */
    public static function isTomorrow($date) {
        $dt = new \DateTime($date);
        $tomorrow = new \DateTime('tomorrow');
        
        return $dt->format('Y-m-d') === $tomorrow->format('Y-m-d');
    }
    
    /**
     * Check if date is in the past
     */
    public static function isPast($date) {
        $dt = new \DateTime($date);
        $now = new \DateTime();
        
        return $dt < $now;
    }
    
    /**
     * Check if date is in the future
     */
    public static function isFuture($date) {
        $dt = new \DateTime($date);
        $now = new \DateTime();
        
        return $dt > $now;
    }
    
    /**
     * Get start of day
     */
    public static function startOfDay($date = null) {
        if ($date === null) {
            $date = date('Y-m-d H:i:s');
        }
        
        $dt = new \DateTime($date);
        return $dt->format('Y-m-d 00:00:00');
    }
    
    /**
     * Get end of day
     */
    public static function endOfDay($date = null) {
        if ($date === null) {
            $date = date('Y-m-d H:i:s');
        }
        
        $dt = new \DateTime($date);
        return $dt->format('Y-m-d 23:59:59');
    }
    
    /**
     * Get start of week
     */
    public static function startOfWeek($date = null) {
        if ($date === null) {
            $date = date('Y-m-d H:i:s');
        }
        
        $dt = new \DateTime($date);
        $dt->modify('monday this week');
        return $dt->format('Y-m-d 00:00:00');
    }
    
    /**
     * Get end of week
     */
    public static function endOfWeek($date = null) {
        if ($date === null) {
            $date = date('Y-m-d H:i:s');
        }
        
        $dt = new \DateTime($date);
        $dt->modify('sunday this week');
        return $dt->format('Y-m-d 23:59:59');
    }
    
    /**
     * Get start of month
     */
    public static function startOfMonth($date = null) {
        if ($date === null) {
            $date = date('Y-m-d H:i:s');
        }
        
        $dt = new \DateTime($date);
        return $dt->format('Y-m-01 00:00:00');
    }
    
    /**
     * Get end of month
     */
    public static function endOfMonth($date = null) {
        if ($date === null) {
            $date = date('Y-m-d H:i:s');
        }
        
        $dt = new \DateTime($date);
        return $dt->format('Y-m-t 23:59:59');
    }
    
    /**
     * Get start of year
     */
    public static function startOfYear($date = null) {
        if ($date === null) {
            $date = date('Y-m-d H:i:s');
        }
        
        $dt = new \DateTime($date);
        return $dt->format('Y-01-01 00:00:00');
    }
    
    /**
     * Get end of year
     */
    public static function endOfYear($date = null) {
        if ($date === null) {
            $date = date('Y-m-d H:i:s');
        }
        
        $dt = new \DateTime($date);
        return $dt->format('Y-12-31 23:59:59');
    }
    
    /**
     * Add days to date
     */
    public static function addDays($date, $days) {
        $dt = new \DateTime($date);
        $dt->modify("+{$days} days");
        return $dt->format('Y-m-d H:i:s');
    }
    
    /**
     * Subtract days from date
     */
    public static function subDays($date, $days) {
        $dt = new \DateTime($date);
        $dt->modify("-{$days} days");
        return $dt->format('Y-m-d H:i:s');
    }
    
    /**
     * Add months to date
     */
    public static function addMonths($date, $months) {
        $dt = new \DateTime($date);
        $dt->modify("+{$months} months");
        return $dt->format('Y-m-d H:i:s');
    }
    
    /**
     * Subtract months from date
     */
    public static function subMonths($date, $months) {
        $dt = new \DateTime($date);
        $dt->modify("-{$months} months");
        return $dt->format('Y-m-d H:i:s');
    }
    
    /**
     * Add years to date
     */
    public static function addYears($date, $years) {
        $dt = new \DateTime($date);
        $dt->modify("+{$years} years");
        return $dt->format('Y-m-d H:i:s');
    }
    
    /**
     * Subtract years from date
     */
    public static function subYears($date, $years) {
        $dt = new \DateTime($date);
        $dt->modify("-{$years} years");
        return $dt->format('Y-m-d H:i:s');
    }
    
    /**
     * Convert timezone
     */
    public static function convertTimezone($date, $fromTimezone, $toTimezone) {
        $dt = new \DateTime($date, new \DateTimeZone($fromTimezone));
        $dt->setTimezone(new \DateTimeZone($toTimezone));
        return $dt->format('Y-m-d H:i:s');
    }
    
    /**
     * Get age from birth date
     */
    public static function getAge($birthDate) {
        $birth = new \DateTime($birthDate);
        $now = new \DateTime();
        $age = $now->diff($birth);
        return $age->y;
    }
    
    /**
     * Get Indonesian date format
     */
    public static function formatIndonesian($date, $withTime = false) {
        if (!$date) {
            return '';
        }
        
        $dt = new \DateTime($date);
        
        $months = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        
        $day = $dt->format('d');
        $month = $months[(int)$dt->format('m') - 1];
        $year = $dt->format('Y');
        
        if ($withTime) {
            $time = $dt->format('H:i');
            return "{$day} {$month} {$year}, {$time} WIB";
        }
        
        return "{$day} {$month} {$year}";
    }
}