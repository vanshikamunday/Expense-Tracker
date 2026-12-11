
<?php

function displayCurrency($amount)
{
    $currency = $_SESSION['currency'] ?? 'INR';

    $symbols = [
        'INR' => '₹',
        'USD' => '$',
        'EUR' => '€'
    ];

    $symbol = $symbols[$currency] ?? '₹';

    if ($currency === 'INR') {
        $amount = number_format((float)$amount, 2, '.', '');
        $parts = explode('.', $amount);

        $number = $parts[0];
        $decimal = $parts[1];

        if (strlen($number) > 3) {
            $lastThree = substr($number, -3);
            $remaining = substr($number, 0, -3);

            $remaining = preg_replace(
                '/\B(?=(\d{2})+(?!\d))/',
                ',',
                $remaining
            );

            $number = $remaining . ',' . $lastThree;
        }

        return $symbol . $number . '.' . $decimal;
    }

    return $symbol . number_format((float)$amount, 2);
}
