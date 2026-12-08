<?php
if (! function_exists('format_kg')) {
    function format_kg(int $grams): string
    {
        return number_format($grams / 1000, 2, ',', '.') . ' kg';
    }
}