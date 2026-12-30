<?php

namespace App\Enums;

/** Who takes the customer's money for the orders of a sales channel. */
enum ChannelCollector: string
{
    case Restaurant = 'restaurant';
    case Channel = 'channel';
    case Either = 'either';

    public function label(): string
    {
        return match ($this) {
            self::Restaurant => 'المطعم يقبض من الزبون',
            self::Channel => 'القناة تقبض وتحاسبنا',
            self::Either => 'حسب الطلب: الكاشير يحدد',
        };
    }
}
