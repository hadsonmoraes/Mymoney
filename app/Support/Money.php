<?php

namespace App\Support;

/**
 * Parser e formatador de valores monetários.
 *
 * Aceita os formatos mais comuns digitados/colados por usuários:
 * "1.234,56", "1234,56", "1234.56", "1,234.56", "R$ 1.234,56" e números simples.
 *
 * Em caso de ambiguidade (ex.: "1.234"), adota a convenção brasileira
 * (ponto como separador de milhar).
 */
class Money
{
    /**
     * Converte um valor monetário texto/número para float.
     *
     * @return float|null Null quando o valor é vazio ou não numérico.
     */
    public static function parse(mixed $value): ?float
    {
        $clean = trim((string) $value);
        if ($clean === '') {
            return null;
        }

        // Remove símbolos de moeda e espaços (incluindo espaço não quebrável)
        $clean = preg_replace('/[^\d,\.]/u', '', $clean);
        if ($clean === null || $clean === '') {
            return null;
        }

        $lastComma = strrpos($clean, ',');
        $lastDot = strrpos($clean, '.');

        if ($lastComma !== false && $lastDot !== false) {
            // O separador que aparece por último é o decimal
            if ($lastComma > $lastDot) {
                $clean = str_replace('.', '', $clean); // 1.234,56
            } else {
                $clean = str_replace(',', '', $clean); // 1,234.56
            }
            $clean = str_replace(',', '.', $clean);
        } elseif ($lastComma !== false) {
            // Só vírgula: decimal quando há 1-2 dígitos após ela, caso contrário milhar
            $decimals = strlen($clean) - $lastComma - 1;
            $clean = $decimals <= 2
                ? str_replace(',', '.', $clean) // 1234,56
                : str_replace(',', '', $clean); // 1,234,567
        } elseif ($lastDot !== false) {
            $dotCount = substr_count($clean, '.');
            $decimals = strlen($clean) - $lastDot - 1;
            $integerPart = substr($clean, 0, $lastDot);

            if ($dotCount > 1) {
                // 1.234.567 — todos os pontos são separadores de milhar
                $clean = str_replace('.', '', $clean);
            } else {
                // Milhar apenas com padrão inequívoco: 1-3 dígitos antes e exatamente 3 depois
                $isThousands = strlen($integerPart) >= 1
                    && strlen($integerPart) <= 3
                    && $decimals === 3
                    && $integerPart !== '0';

                if ($isThousands) {
                    $clean = str_replace('.', '', $clean);
                }
            }
        }

        if (! is_numeric($clean)) {
            return null;
        }

        return (float) $clean;
    }

    /**
     * Formata um valor no padrão brasileiro (1234.5 -> "1.234,50").
     */
    public static function format(mixed $value, int $decimals = 2): string
    {
        return number_format((float) $value, $decimals, ',', '.');
    }
}
