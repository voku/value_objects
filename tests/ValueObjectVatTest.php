<?php

use PHPUnit\Framework\TestCase;
use voku\ValueObjects\ValueObjectVatPercentage;

/**
 * @internal
 */
final class ValueObjectVatTest extends TestCase
{
    public function testSimple(): void
    {
        $vat = ValueObjectVatPercentage::create('16.0');

        static::assertSame('16.0', $vat . '');
        static::assertSame('11.6', $vat->getGross(10.0));
    }

    /**
     * @return array<string, array{0: float}>
     */
    public static function nonFiniteProvider(): array
    {
        return [
            'NAN'  => [\NAN],
            'INF'  => [\INF],
            '-INF' => [-\INF],
        ];
    }

    /**
     * NAN passed the range checks before ("NAN < 0" and "NAN > 100" are both false).
     *
     * @dataProvider nonFiniteProvider
     */
    public function testNonFiniteFloatsAreRejected(float $value): void
    {
        $this->expectException('voku\ValueObjects\exceptions\InvalidValueObjectException');

        ValueObjectVatPercentage::create($value);
    }

    public function testValueAsNumericValueObject(): void
    {
        static::assertSame('16', ValueObjectVatPercentage::create(16)->valueAsNumericValueObject()->value());
        static::assertSame('7.25', ValueObjectVatPercentage::create(7.25)->valueAsNumericValueObject()->value());
        static::assertSame('16.0', ValueObjectVatPercentage::create('16.0')->valueAsNumericValueObject()->value());
    }
}
