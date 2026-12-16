<?php

use App\Models\Setting;

if (!function_exists('setting')) {
    /**
     * Get a setting value
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    function setting(string $key, $default = null)
    {
        return Setting::get($key, $default);
    }
}

if (!function_exists('currency')) {
    /**
     * Format a number as currency based on settings
     *
     * @param float $amount
     * @param bool $showSymbol
     * @return string
     */
    function currency($amount, bool $showSymbol = true)
    {
        $symbol = setting('currency_symbol', '$') ?: '$';
        $decimals = intval(setting('currency_decimals') ?: 2);
        $decimalSeparator = (string) (setting('decimal_separator') ?: '.');
        $thousandsSeparator = (string) (setting('thousands_separator') ?? ',');
        $position = setting('currency_position', 'before') ?: 'before'; // before or after
        
        $formatted = number_format(floatval($amount), $decimals, $decimalSeparator, $thousandsSeparator);
        
        if (!$showSymbol) {
            return $formatted;
        }
        
        return $position === 'before' 
            ? $symbol . $formatted 
            : $formatted . ' ' . $symbol;
    }
}

if (!function_exists('formatDate')) {
    /**
     * Format a date based on settings
     *
     * @param \Carbon\Carbon|string $date
     * @return string
     */
    function formatDate($date)
    {
        if (is_string($date)) {
            $date = \Carbon\Carbon::parse($date);
        }
        
        $format = setting('date_format', 'Y-m-d');
        return $date->format($format);
    }
}

if (!function_exists('formatDateTime')) {
    /**
     * Format a datetime based on settings
     *
     * @param \Carbon\Carbon|string $datetime
     * @return string
     */
    function formatDateTime($datetime)
    {
        if (is_string($datetime)) {
            $datetime = \Carbon\Carbon::parse($datetime);
        }
        
        $dateFormat = setting('date_format', 'Y-m-d');
        $timeFormat = setting('time_format', 'H:i');
        return $datetime->format($dateFormat . ' ' . $timeFormat);
    }
}

if (!function_exists('phone_display')) {
    /**
     * Format a Moroccan phone number for display: +212661987654 becomes 06 61 98 76 54.
     * Any other number is returned unchanged.
     */
    function phone_display(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if (preg_match('/^(?:00)?212(\d{9})$/', $digits, $m)) {
            $digits = '0' . $m[1];
        }

        return preg_match('/^0\d{9}$/', $digits)
            ? trim(chunk_split($digits, 2, ' '))
            : (string) $phone;
    }
}
