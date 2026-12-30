<?php

/*
 | عملات العرض. Prices are kept and charged in USD (PayPal does not process SAR, AED, EGP and most others here);
 | the visitor also sees an approximate amount in their own currency.
 | `rate` is units per dollar: exact for `pegged` currencies, otherwise only the yardstick a fetched rate is checked against.
 */
$euro = ['AT', 'BE', 'CY', 'DE', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PT', 'SI', 'SK'];

return [
    'source' => 'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.json',
    'max_age_days' => 14,
    'list' => [
        'USD' => ['ar' => 'دولار أمريكي', 'en' => 'US dollar', 'rate' => 1, 'pegged' => true, 'countries' => ['US']],
        'SAR' => ['ar' => 'ريال سعودي', 'en' => 'Saudi riyal', 'rate' => 3.75, 'pegged' => true, 'countries' => ['SA']],
        'AED' => ['ar' => 'درهم إماراتي', 'en' => 'UAE dirham', 'rate' => 3.6725, 'pegged' => true, 'countries' => ['AE']],
        'QAR' => ['ar' => 'ريال قطري', 'en' => 'Qatari riyal', 'rate' => 3.64, 'pegged' => true, 'countries' => ['QA']],
        'KWD' => ['ar' => 'دينار كويتي', 'en' => 'Kuwaiti dinar', 'rate' => 0.31, 'decimals' => 1, 'countries' => ['KW']],
        'BHD' => ['ar' => 'دينار بحريني', 'en' => 'Bahraini dinar', 'rate' => 0.376, 'pegged' => true, 'decimals' => 1, 'countries' => ['BH']],
        'OMR' => ['ar' => 'ريال عُماني', 'en' => 'Omani rial', 'rate' => 0.3845, 'pegged' => true, 'decimals' => 1, 'countries' => ['OM']],
        'JOD' => ['ar' => 'دينار أردني', 'en' => 'Jordanian dinar', 'rate' => 0.709, 'pegged' => true, 'decimals' => 1, 'countries' => ['JO']],
        'EGP' => ['ar' => 'جنيه مصري', 'en' => 'Egyptian pound', 'rate' => 53.8, 'countries' => ['EG']],
        'MAD' => ['ar' => 'درهم مغربي', 'en' => 'Moroccan dirham', 'rate' => 10.3, 'countries' => ['MA']],
        'TND' => ['ar' => 'دينار تونسي', 'en' => 'Tunisian dinar', 'rate' => 3.1, 'countries' => ['TN']],
        'TRY' => ['ar' => 'ليرة تركية', 'en' => 'Turkish lira', 'rate' => 51.7, 'countries' => ['TR']],
        'EUR' => ['ar' => 'يورو', 'en' => 'Euro', 'rate' => 0.94, 'countries' => $euro],
        'GBP' => ['ar' => 'جنيه إسترليني', 'en' => 'British pound', 'rate' => 0.79, 'countries' => ['GB']],
        'CAD' => ['ar' => 'دولار كندي', 'en' => 'Canadian dollar', 'rate' => 1.44, 'countries' => ['CA']],
        'AUD' => ['ar' => 'دولار أسترالي', 'en' => 'Australian dollar', 'rate' => 1.54, 'countries' => ['AU']],
        'CHF' => ['ar' => 'فرنك سويسري', 'en' => 'Swiss franc', 'rate' => 0.87, 'countries' => ['CH']],
        'SEK' => ['ar' => 'كرونة سويدية', 'en' => 'Swedish krona', 'rate' => 10.6, 'countries' => ['SE']],
        'NOK' => ['ar' => 'كرونة نرويجية', 'en' => 'Norwegian krone', 'rate' => 10, 'countries' => ['NO']],
        'DKK' => ['ar' => 'كرونة دنماركية', 'en' => 'Danish krone', 'rate' => 7, 'countries' => ['DK']],
        'INR' => ['ar' => 'روبية هندية', 'en' => 'Indian rupee', 'rate' => 93.6, 'countries' => ['IN']],
        'MYR' => ['ar' => 'رينغيت ماليزي', 'en' => 'Malaysian ringgit', 'rate' => 4.16, 'countries' => ['MY']],
    ],
];
