<?php

namespace Tests\Unit;

use App\Services\TelegramRegistrationInput;
use PHPUnit\Framework\TestCase;

class TelegramRegistrationInputTest extends TestCase
{
    public function test_it_parses_labeled_phone_and_block_on_separate_lines(): void
    {
        $input = new TelegramRegistrationInput;

        $this->assertSame([
            'phone' => '081234567890',
            'block' => 'A00/00',
        ], $input->parse("No HP: 081234567890\nBlok: a00/00"));
    }

    public function test_it_still_parses_the_previous_single_line_format(): void
    {
        $input = new TelegramRegistrationInput;

        $this->assertSame([
            'phone' => '081234567890',
            'block' => 'A00/00',
        ], $input->parse('081234567890 A00/00'));
    }

    public function test_it_rejects_invalid_phone_or_block_formats(): void
    {
        $input = new TelegramRegistrationInput;

        $this->assertNull($input->parse("No HP: 123\nBlok: A00/00"));
        $this->assertNull($input->parse("No HP: 081234567890\nBlok: wrong"));
    }
}
