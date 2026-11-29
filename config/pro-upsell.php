<?php
/**
 * PRO upsell content, generated from the plogins.com registry by
 * scripts/gen-pro-upsell.mjs. The admin upsell renders this; curate the
 * feature list to fit this plugin's settings screen (do not invent features).
 *
 * @package sekvo-pro
 */

defined('ABSPATH') || exit;

return [
    'name'       => 'Sekvo Pro',
    'url'        => 'https://plogins.com/sekvo-pro/pricing/',
    'sellable'   => true,
    'price_from' => 29,
    'currency'   => 'EUR',
    'lead'       => [
        'en' => 'Branded HTML, custom sequences, coupons, reporting, scheduling and open/click tracking are available today.',
        'pl' => 'Markowe HTML, własne sekwencje, kupony, raporty, harmonogram i śledzenie otwarć/kliknięć są już dostępne.',
    ],
    'features'   => [
        [
            'en' => ['title' => 'Branded HTML emails', 'desc' => 'Wrap Sekvo messages in a responsive HTML template with your accent colour and logo; web addresses in the text become links.'],
            'pl' => ['title' => 'Markowe e-maile HTML', 'desc' => 'Wiadomości Sekvo w responsywnym szablonie HTML z kolorem akcentu i logo; adresy w treści stają się linkami.'],
        ],
        [
            'en' => ['title' => 'Custom post-purchase sequences', 'desc' => 'Build up to eight post-purchase email steps with their own status, delay, subject and body on WooCommerce > Sekvo Sequence.'],
            'pl' => ['title' => 'Własne sekwencje po zakupie', 'desc' => 'Zbuduj do ośmiu kroków e-mail z własnym statusem, opóźnieniem, tematem i treścią na WooCommerce > Sekvo Sequence.'],
        ],
        [
            'en' => ['title' => 'Coupon blocks', 'desc' => 'Create single-use WooCommerce coupons per order. Use the {coupon} placeholder or auto-append the offer to every email.'],
            'pl' => ['title' => 'Bloki kuponów', 'desc' => 'Jednorazowy kupon WooCommerce do każdego zamówienia. Użyj zmiennej {coupon} albo dopisuj ofertę automatycznie w każdym e-mailu.'],
        ],
        [
            'en' => ['title' => 'Send reporting', 'desc' => 'Track how many follow-ups were sent per sequence step on WooCommerce > Sekvo Reports.'],
            'pl' => ['title' => 'Raporty wysyłek', 'desc' => 'Śledź liczbę wysłanych wiadomości na każdym kroku sekwencji na stronie WooCommerce > Sekvo Reports.'],
        ],
        [
            'en' => ['title' => 'Send-time scheduling', 'desc' => 'Send at a chosen store-timezone hour or on chosen weekdays via WooCommerce > Sekvo Schedule.'],
            'pl' => ['title' => 'Harmonogram godzin wysyłki', 'desc' => 'Wysyłka o wybranej godzinie lub w wybrane dni tygodnia w strefie czasowej sklepu.'],
        ],
        [
            'en' => ['title' => 'Open and click reporting', 'desc' => 'Count opens (HTML emails) and link clicks per sequence step on WooCommerce > Sekvo Reports.'],
            'pl' => ['title' => 'Raporty otwarć i kliknięć', 'desc' => 'Zliczaj otwarcia (w e-mailach HTML) i kliknięcia w linki dla każdego kroku sekwencji na stronie WooCommerce > Sekvo Reports.'],
        ],
    ],
];
