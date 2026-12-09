<?php

declare(strict_types=1);

namespace AKAWAKA\SyliusSEOPlugin\Enum;

/** Who pays the return shipping, mapped to the schema.org `returnFees` of a MerchantReturnPolicy. */
enum ReturnFees: string
{
    case Free = 'free';
    case OriginalShipping = 'original_shipping';

    public function schemaUrl(): string
    {
        return 'https://schema.org/' . match ($this) {
            self::Free => 'FreeReturn',
            self::OriginalShipping => 'OriginalShippingFees',
        };
    }

    public function label(): string
    {
        return 'akawaka_seo.channel_settings.return_fees.' . $this->value;
    }
}
