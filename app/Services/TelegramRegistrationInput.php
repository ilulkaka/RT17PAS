<?php

namespace App\Services;

class TelegramRegistrationInput
{
    /**
     * @return array{phone: string, block: string}|null
     */
    public function parse(string $text): ?array
    {
        $text = trim($text);
        $pattern = '/^(08[0-9]{8,11})(?:\h*-\h*|\h+)([A-Z][0-9]{2}\/[0-9]{2})$/i';

        if (! preg_match($pattern, $text, $matches)) {
            return null;
        }

        return [
            'phone' => $matches[1],
            'block' => strtoupper($matches[2]),
        ];
    }
}
