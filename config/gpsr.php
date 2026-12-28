<?php

return [

    /*
     * A manufacturer established outside these countries needs a responsible person, and the
     * responsible person has to be established in one of them. ISO 3166-1 codes of the EU
     * countries, with the parts of the EU that have a code of their own.
     *
     * The README explains when to add the EEA countries (IS, LI, NO) or Northern Ireland (XI).
     */
    'countries' => [
        'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'HU',
        'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK',
        'AX', 'GF', 'GP', 'MF', 'MQ', 'RE', 'YT',
    ],

    /*
     * The languages in which your customers have to be able to read warnings, for example
     * ['sk', 'cs']. Each country where you sell decides its language. null means the current
     * language of your app.
     */
    'languages' => null,

    /*
     * Shown when there is no warning in the language of the page. null means the fallback
     * language of your app.
     */
    'fallback_language' => null,

];
