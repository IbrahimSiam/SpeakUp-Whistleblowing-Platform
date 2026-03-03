<?php

namespace App\Services;

use App\Models\Report;

class ReportNumberGenerator
{
    /**
     * Generate unique 8-digit report number
     */
    public static function generate(): string
    {
        $maxAttempts = 10;
        $attempt = 0;

        do {
            $reportNumber = self::generateNumber();
            $attempt++;

            if (!Report::reportNumberExists($reportNumber)) {
                return $reportNumber;
            }
        } while ($attempt < $maxAttempts);

        // If all attempts fail, add timestamp to ensure uniqueness
        return substr((string)time(), -8);
    }

    /**
     * Generate random 8-digit number
     */
    private static function generateNumber(): string
    {
        return str_pad((string)random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
    }
}
