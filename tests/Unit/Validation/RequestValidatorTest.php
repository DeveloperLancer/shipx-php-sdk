<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Validation;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Validation\RequestValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequestValidatorTest extends TestCase
{
    public function testIntegerRangeAcceptsBoundaries(): void
    {
        RequestValidator::integerRange(0, 0, 60, 'days');
        RequestValidator::integerRange(60, 0, 60, 'days');
        self::addToAssertionCount(2);
    }

    #[DataProvider('invalidIntegerRangeProvider')]
    public function testIntegerRangeRejectsOutsideBoundaries(int $value): void
    {
        $this->expectException(InvalidRequestException::class);
        RequestValidator::integerRange($value, 0, 60, 'days');
    }

    /** @return iterable<string, array{int}> */
    public static function invalidIntegerRangeProvider(): iterable
    {
        yield 'below' => [-1];
        yield 'above' => [61];
    }

    public function testIntegerMinRejectsBelow(): void
    {
        $this->expectException(InvalidRequestException::class);
        RequestValidator::integerMin(0, 1, 'Page.page');
    }

    public function testStringLengthAcceptsUnicodeCharacters(): void
    {
        RequestValidator::stringLength('zażółć', 3, 100, 'reference');
        self::addToAssertionCount(1);
    }

    public function testStringLengthRejectsTooShort(): void
    {
        $this->expectException(InvalidRequestException::class);
        RequestValidator::stringLength('ab', 3, 100, 'reference');
    }

    public function testItemLimitRejectsOverMaximum(): void
    {
        RequestValidator::itemLimit(range(1, 3), 3, 'items');
        $this->expectException(InvalidRequestException::class);
        RequestValidator::itemLimit(range(1, 4), 3, 'items');
    }

    public function testNonEmptyListRejectsEmpty(): void
    {
        $this->expectException(InvalidRequestException::class);
        RequestValidator::nonEmptyList([], 'parcels');
    }

    public function testRequiredRejectsNull(): void
    {
        $this->expectException(InvalidRequestException::class);
        RequestValidator::required(null, 'receiver', 'required unless is_return is true');
    }

    public function testNonEmptyStringRejectsEmpty(): void
    {
        $this->expectException(InvalidRequestException::class);
        RequestValidator::nonEmptyString('', 'PointName', 64);
    }
}
