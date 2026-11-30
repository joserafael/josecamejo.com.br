<?php

namespace Tests\Unit;

use App\Libraries\MathChallenge;
use CodeIgniter\Test\CIUnitTestCase;

final class MathChallengeTest extends CIUnitTestCase
{
    public function testGenerateAndVerifyValidAnswer(): void
    {
        $challenge = MathChallenge::generate();

        $this->assertArrayHasKey('question', $challenge);
        $this->assertArrayHasKey('token', $challenge);
        $this->assertArrayHasKey('expires_in', $challenge);
        $this->assertMatchesRegularExpression('/^\d+\s*\+\s*\d+\s*=\s*\?$/', $challenge['question']);

        preg_match('/(\d+)\s*\+\s*(\d+)/', $challenge['question'], $matches);
        $expected = (int) $matches[1] + (int) $matches[2];

        $this->assertTrue(MathChallenge::verify($challenge['token'], $expected));
        $this->assertTrue(MathChallenge::verify($challenge['token'], (string) $expected));
    }

    public function testRejectsWrongOrTamperedChallenge(): void
    {
        $challenge = MathChallenge::generate();
        preg_match('/(\d+)\s*\+\s*(\d+)/', $challenge['question'], $matches);
        $expected = (int) $matches[1] + (int) $matches[2];

        $this->assertFalse(MathChallenge::verify($challenge['token'], $expected + 1));
        $this->assertFalse(MathChallenge::verify($challenge['token'], ''));
        $this->assertFalse(MathChallenge::verify($challenge['token'], null));
        $this->assertFalse(MathChallenge::verify('invalid-token', $expected));
        $this->assertFalse(MathChallenge::verify($challenge['token'] . 'tampered', $expected));
    }
}
