<?php
/**
 * Formato de dinero sin decimales (pesos enteros)
 */
function format_money($amount, ?string $symbol = null): string {
    $sym = $symbol ?? '$';
    return $sym . number_format((int) round((float) $amount), 0, ',', '.');
}

function round_money($amount): float {
    return (float) (int) round((float) $amount);
}

function csrf_token(): string {
    return $_SESSION['csrf_token'] ?? '';
}

function csrf_input(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}
