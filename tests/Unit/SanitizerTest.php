<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Sanitizer;
use PHPUnit\Framework\TestCase;

final class SanitizerTest extends TestCase
{
    public function testFormatRuPhoneNormalizesEightAndSeven(): void
    {
        self::assertSame('+7 (999) 123-45-67', Sanitizer::formatRuPhone('8 (999) 123-45-67'));
        self::assertSame('+7 (999) 123-45-67', Sanitizer::formatRuPhone('+79991234567'));
        self::assertNull(Sanitizer::formatRuPhone('12345'));
        self::assertNull(Sanitizer::formatRuPhone(''));
    }

    public function testSanitizeCsvCellPreventsFormulaInjection(): void
    {
        self::assertSame("'=CMD|' /C calc'!A0", Sanitizer::sanitizeCsvCell("=CMD|' /C calc'!A0"));
        self::assertSame("'+1+1", Sanitizer::sanitizeCsvCell('+1+1'));
        self::assertSame("'-2+3", Sanitizer::sanitizeCsvCell('-2+3'));
        self::assertSame("'@SUM(1,2)", Sanitizer::sanitizeCsvCell('@SUM(1,2)'));
        self::assertSame('Иван Петров', Sanitizer::sanitizeCsvCell('Иван Петров'));
    }

    public function testSanitizeImagePathBlocksTraversalAndJavascript(): void
    {
        self::assertSame('assets/img/hero-kitchen.jpg', Sanitizer::sanitizeImagePath('assets/img/hero-kitchen.jpg'));
        self::assertSame('https://cdn.example.com/kitchen.webp', Sanitizer::sanitizeImagePath('https://cdn.example.com/kitchen.webp'));
        self::assertSame('', Sanitizer::sanitizeImagePath('../api/config.php'));
        self::assertSame('', Sanitizer::sanitizeImagePath('javascript:alert(1)'));
        self::assertSame('', Sanitizer::sanitizeImagePath('//evil.com/x.png'));
        self::assertSame('', Sanitizer::sanitizeImagePath('img/<script>.jpg'));
    }

    public function testStripNewlinesRemovesHeaderInjectionChars(): void
    {
        self::assertSame('Hello World', Sanitizer::stripNewlines("Hello\r\nWorld\n"));
    }
}
