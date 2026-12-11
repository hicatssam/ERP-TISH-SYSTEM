<?php

namespace App\Support;

final class SmartNumber
{
    public static function format(
        ?float $num,
        int $decimals = 0,
        ?string $decimal_separator = '.',
        ?string $thousands_separator = ','
    ): string {

        $formatted = number_format(
            $num ?? 0,
            $decimals,
            $decimal_separator,
            $thousands_separator
        );

        if (
            $decimals <= 0
            || $decimals > 3
            || $decimal_separator === null
            || $decimal_separator === ''
        ) {
            return $formatted;
        }

        $at = strrpos(
            $formatted,
            $decimal_separator
        );

        if ($at === false) {
            return $formatted;
        }

        $whole = substr($formatted, 0, $at);

        $fraction = rtrim(
            substr(
                $formatted,
                $at + strlen($decimal_separator)
            ),
            '0'
        );

        return $fraction === ''
            ? $whole
            : $whole.$decimal_separator.$fraction;
    }
}
