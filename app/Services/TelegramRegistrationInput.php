<?php

namespace App\Services;

class TelegramRegistrationInput
{
    /**
     * @return array{phone: string, block: string}|null
     */
    public function parse(string $text): ?array
    {
        $lines = preg_split('/\R/', trim($text));

        if (count($lines) === 2) {
            $phoneLine = preg_replace('/^No\s*HP\s*:\s*/i', '', trim($lines[0]));
            $blockLine = preg_replace('/^Blok\s*:\s*/i', '', trim($lines[1]));
            $text = trim($phoneLine).' '.trim($blockLine);
        }

        if (! preg_match('/^(08[0-9]{8,11})\s+([A-Z][0-9]{2}\/[0-9]{2})$/i', $text, $matches)) {
            return null;
        }

        return [
            'phone' => $matches[1],
            'block' => strtoupper($matches[2]),
        ];
    }
}
