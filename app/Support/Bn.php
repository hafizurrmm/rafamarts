<?php

namespace App\Support;

use Carbon\Carbon;

/** বাংলা সংখ্যা ও তারিখ-সময় দেখানোর ছোট সহায়ক */
class Bn
{
    public static function num(mixed $v): string
    {
        return strtr((string) $v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }

    public static function taka(mixed $v): string
    {
        return '৳' . self::num(number_format((float) $v, 0));
    }

    private const MONTHS = ['', 'জানু.', 'ফেব্রু.', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টে.', 'অক্টো.', 'নভে.', 'ডিসে.'];

    /** আজ, সকাল ৮:২০ / গতকাল, বিকাল ৪:১৫ / ২৭ নভে. */
    public static function when(?Carbon $t): string
    {
        if (! $t) {
            return '—';
        }

        $t = $t->copy()->timezone('Asia/Dhaka');
        $now = now('Asia/Dhaka');

        if ($t->isSameDay($now) || $t->isSameDay($now->copy()->subDay())) {
            $h = (int) $t->format('G');
            $period = match (true) {
                $h < 4 => 'রাত', $h < 12 => 'সকাল', $h < 16 => 'দুপুর', $h < 18 => 'বিকাল', $h < 20 => 'সন্ধ্যা', default => 'রাত',
            };

            return ($t->isSameDay($now) ? 'আজ' : 'গতকাল') . ', ' . $period . ' ' . self::num($t->format('g:i'));
        }

        return self::num($t->format('j')) . ' ' . self::MONTHS[(int) $t->format('n')];
    }
}
