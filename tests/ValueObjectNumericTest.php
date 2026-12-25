<?php

use PHPUnit\Framework\TestCase;
use voku\ValueObjects\InterfaceValueObject;
use voku\ValueObjects\utils\MathUtils;
use voku\ValueObjects\ValueObjectNumeric;

/**
 * @internal
 */
final class ValueObjectNumericTest extends TestCase
{
    private int $scale = 10;

    public function testSimple(): void
    {
        $numeric = ValueObjectNumeric::create(1);
        static::assertSame('4.1400000000', $numeric->add(3.14)->value());

        // --

        $numeric = ValueObjectNumeric::create(MathUtils::i18n_number_parse('1.3'));
        static::assertSame('1.0000000000', $numeric->sub(0.3)->value());
    }

    /**
     * @return array<string, array{0: float, 1: string}>
     */
    public static function nonFiniteProvider(): array
    {
        return [
            'INF'   => [\INF, 'INF'],
            '-INF'  => [-\INF, '-INF'],
            'NAN'   => [\NAN, 'NAN'],
            '1e400' => [(float) '1e400', 'INF'],
        ];
    }

    /**
     * @dataProvider nonFiniteProvider
     */
    public function testFilterNumericRejectsNonFiniteFloats(float $value, string $text): void
    {
        $this->expectException('voku\ValueObjects\exceptions\InvalidValueObjectException');
        $this->expectExceptionMessage('The value "' . $text . '" is not correct for: voku\ValueObjects\ValueObjectNumeric');

        ValueObjectNumeric::filterNumeric($value);
    }

    /**
     * @dataProvider nonFiniteProvider
     */
    public function testOperationsRejectNonFiniteFloats(float $value, string $text): void
    {
        $this->expectException('voku\ValueObjects\exceptions\InvalidValueObjectException');
        $this->expectExceptionMessage('The value "' . $text . '" is not correct for: voku\ValueObjects\ValueObjectNumeric');

        ValueObjectNumeric::create(1)->add($value);
    }

    public function testSimpleFail(): void
    {
        $this->expectException('voku\ValueObjects\exceptions\InvalidValueObjectException');
        $this->expectExceptionMessage('The value "test" is not correct for: voku\ValueObjects\ValueObjectNumeric');

        ValueObjectNumeric::create('test');
    }

    /**
     * @dataProvider scientificNotationExamples
     *
     * @param mixed $scientificNotationExamples0
     * @param mixed $scientificNotationExamples1
     */
    public function itSupportsScientificNotation($scientificNotationExamples0, $scientificNotationExamples1): void
    {
        static::assertSame($scientificNotationExamples1, ValueObjectNumeric::create($scientificNotationExamples0)->value());
    }

    public function scientificNotationExamples(): array
    {
        return [
            ['-6.232E-6', '-0.000006232'],
            ['-6.232E6', '-6232000'],
            ['-0.25E5', '-25000'],
            ['-0.254345466766E-5', '-0.00000254345466766'],
            ['12.322', '12.322'],
            ['-12.322', '-12.322'],
        ];
    }

    /**
     * @dataProvider twoFloatsAndScale
     *
     * @param mixed $number1
     * @param mixed $number2
     */
    public function testAdd($number1, $number2, ?int $scale): void
    {
        $bcScale = $scale ?? $this->scale;
        static::assertSame(
            bcadd($number1, $number2, $bcScale),
            (string) ValueObjectNumeric::create($number1)->add($number2, $scale)
        );
    }

    /**
     * @dataProvider twoFloatsAndScale
     *
     * @param mixed $number1
     * @param mixed $number2
     */
    public function testSub($number1, $number2, ?int $scale): void
    {
        $bcScale = $scale ?? $this->scale;
        static::assertSame(
            bcsub($number1, $number2, $bcScale),
            (string) ValueObjectNumeric::create($number1)->sub($number2, $scale)
        );
    }

    /**
     * @dataProvider twoFloatsAndScale
     *
     * @param mixed $number1
     * @param mixed $number2
     */
    public function testMul($number1, $number2, ?int $scale): void
    {
        $bcScale = $scale ?? $this->scale;
        static::assertSame(
            bcmul($number1, $number2, $bcScale),
            (string) ValueObjectNumeric::create($number1)->mul($number2, $scale)
        );
    }

    /**
     * @dataProvider twoFloatsAndScale
     *
     * @param mixed $number1
     * @param mixed $number2
     */
    public function testDiv($number1, $number2, ?int $scale): void
    {
        $bcScale = $scale ?? $this->scale;
        static::assertSame(
            bcdiv($number1, $number2, $bcScale),
            (string) ValueObjectNumeric::create($number1)->div($number2, $scale)
        );
    }

    /**
     * @dataProvider twoFloatsAndScale
     *
     * @param mixed $number1
     * @param mixed $number2
     * @param mixed $scale
     */
    public function testDivAgain($number1, $number2, $scale): void
    {
        $bcScale = $scale ?? $this->scale;
        static::assertSame(
            bcdiv($number1, $number2, $bcScale),
            (string) ValueObjectNumeric::create($number1, $bcScale)->div($number2)
        );

        // ---

        static::assertSame(
            bcadd(bcdiv($number1, $number2, 5), $number2, 1),
            (string) ValueObjectNumeric::create($number1, 1)->div($number2, 5)->add($number2)
        );
    }

    /**
     * @dataProvider powData
     *
     * @param mixed $number1
     * @param mixed $number2
     */
    public function testPow($number1, $number2, ?int $scale): void
    {
        $bcScale = $scale ?? $this->scale;
        static::assertSame(
            bcpow($number1, $number2, $bcScale),
            (string) ValueObjectNumeric::create($number1)->pow($number2, $scale)
        );
    }

    /**
     * @dataProvider modData
     *
     * @param mixed $number1
     * @param mixed $number2
     */
    public function testMod($number1, $number2): void
    {
        static::assertSame(
            bcmod($number1, $number2),
            (string) ValueObjectNumeric::create($number1)->mod($number2)
        );
    }

    /**
     * @dataProvider twoFloatsAndScale
     *
     * @param mixed $number1
     * @param mixed $number2
     */
    public function testSqrt($number1, $number2, ?int $scale): void
    {
        $bcScale = $scale ?? $this->scale;
        static::assertSame(
            bcsqrt($number1, $bcScale),
            (string) ValueObjectNumeric::create($number1)->sqrt($scale)
        );
    }

    /**
     * @dataProvider powModData
     *
     * @param mixed $number1
     * @param mixed $number2
     * @param mixed $number3
     */
    public function testPowMod($number1, $number2, $number3, ?int $scale): void
    {
        $bcScale = $scale ?? $this->scale;
        static::assertSame(
            bcpowmod($number1, $number2, $number3, $bcScale),
            (string) ValueObjectNumeric::create($number1)->powmod($number2, $number3, $scale)
        );
    }

    public function twoFloatsAndScale(): array
    {
        return [
            'non-empty scale' => [
                $this->randomFloat(),
                $this->randomFloat(),
                3,
            ],
            'null scale' => [
                $this->randomFloat(),
                $this->randomFloat(),
                null,
            ],
            'scale 0' => [
                $this->randomFloat(),
                $this->randomFloat(),
                0,
            ],
        ];
    }

    private function randomFloat(): string
    {
        return (string) (random_int(1, mt_getrandmax()) / 1000);
    }

    public function modData(): array
    {
        return [
            'non-empty scale' => [
                $this->randomFloat(),
                random_int(1, 100),
            ],
            'null scale' => [
                $this->randomFloat(),
                random_int(1, 100),
            ],
            'scale 0' => [
                $this->randomFloat(),
                random_int(1, 100),
            ],
        ];
    }

    public function powData(): array
    {
        return [
            'non-empty scale' => [
                $this->randomFloat(),
                random_int(1, 100),
                3,
            ],
            'null scale' => [
                $this->randomFloat(),
                random_int(1, 100),
                null,
            ],
            'scale 0' => [
                $this->randomFloat(),
                random_int(1, 100),
                0,
            ],
        ];
    }

    public function powModData(): array
    {
        return [
            'non-empty scale' => [
                random_int(1, 100),
                random_int(1, 100),
                random_int(1, 100),
                3,
            ],
            'null scale' => [
                random_int(1, 100),
                random_int(1, 100),
                random_int(1, 100),
                null,
            ],
            'scale 0' => [
                random_int(1, 100),
                random_int(1, 100),
                random_int(1, 100),
                0,
            ],
        ];
    }

    /**
     * @dataProvider provideNumberFormatKeepsTheValueCases
     *
     * @param float|int|string $value
     */
    public function testNumberFormatKeepsTheValue($value, string $default, string $auto, string $showMore): void
    {
        static::assertSame($default, MathUtils::i18n_number_format($value));
        static::assertSame($auto, MathUtils::i18n_number_format($value, 'en-US', -1));
        static::assertSame($showMore, MathUtils::i18n_number_format($value, 'en-US', 2, true));

        if (\is_string($value)) {
            $numeric = ValueObjectNumeric::create($value);
            static::assertSame($default, $numeric->i18n_number_format());
            static::assertSame($auto, $numeric->i18n_number_format('en-US', -1));
            static::assertSame($showMore, $numeric->i18n_number_format('en-US', 2, true));
        }
    }

    /**
     * @return iterable<string, array{float|int|string, string, string, string}>
     */
    public static function provideNumberFormatKeepsTheValueCases(): iterable
    {
        yield 'larger than PHP_INT_MAX' => ['100000000000000000000', '100,000,000,000,000,000,000.00', '100,000,000,000,000,000,000', '100,000,000,000,000,000,000.00'];
        yield 'smaller than PHP_INT_MIN' => ['-100000000000000000000', '-100,000,000,000,000,000,000.00', '-100,000,000,000,000,000,000', '-100,000,000,000,000,000,000.00'];
        yield 'large float' => [1e25, '10,000,000,000,000,000,000,000,000.00', '10,000,000,000,000,000,000,000,000', '10,000,000,000,000,000,000,000,000.00'];
        yield 'small string' => ['0.00000123', '0.00', '0.00000123', '0.00000123'];
        yield 'small float' => [0.0000001, '0.00', '0.0000001', '0.0000001'];
        yield 'small negative float' => [-0.00000123, '-0.00', '-0.00000123', '-0.00000123'];
        yield 'negative' => ['-1.5', '-1.50', '-1.5', '-1.50'];
        yield 'thousands' => ['1234.56', '1,234.56', '1,234.56', '1,234.56'];
        yield 'thousands as float' => [123456.789, '123,456.79', '123,456.789', '123,456.789'];
        yield 'more digits than a float has' => ['0.3333333333333333333333', '0.33', '0.3333333333333333', '0.3333333333333333'];
        yield 'float with a rounding error' => [0.1 + 0.2, '0.30', '0.3', '0.30'];
        yield 'larger float with a rounding error' => [33.3 * 3, '99.90', '99.9', '99.90'];
        yield 'float with 15 digits' => [1234567890123.45, '1,234,567,890,123.45', '1,234,567,890,123.45', '1,234,567,890,123.45'];
        yield 'negative float with 15 digits' => [-123456789012.345, '-123,456,789,012.34', '-123,456,789,012.345', '-123,456,789,012.345'];
        yield 'small float with 15 digits' => [0.00123456789012345, '0.00', '0.00123456789012345', '0.00123456789012345'];
        yield 'float with 15 digits, just below a power of ten' => [9999999999999.98, '9,999,999,999,999.98', '9,999,999,999,999.98', '9,999,999,999,999.98'];
        yield 'float with 15 digits and zeros' => [1000000000000.05, '1,000,000,000,000.05', '1,000,000,000,000.05', '1,000,000,000,000.05'];
        yield 'sum with a rounding error in the 15th digit' => [\array_sum(\array_fill(0, 100, 0.1)), '10.00', '10', '10.00'];
        yield 'string with an exponent' => ['1.5e-7', '0.00', '0.00000015', '0.00000015'];
        yield 'float zero' => [0.0, '0.00', '0', '0.00'];
        yield 'integer' => [5, '5.00', '5', '5.00'];
        yield 'negative zero' => ['-0', '0.00', '0', '0.00'];
    }

    /**
     * @dataProvider provideCreateKeepsTheDigitsOfAFloatCases
     */
    public function testCreateKeepsTheDigitsOfAFloat(float $float, string $expected): void
    {
        static::assertSame($expected, ValueObjectNumeric::create($float)->value());
        static::assertSame('-' . $expected, ValueObjectNumeric::create(-$float)->value());
        static::assertSame($expected, MathUtils::numericToNumericString($float));
    }

    /**
     * @return iterable<string, array{float, string}>
     */
    public static function provideCreateKeepsTheDigitsOfAFloatCases(): iterable
    {
        yield '15 digits' => [1234567890123.45, '1234567890123.45'];
        yield '15 digits, three decimals' => [123456789012.345, '123456789012.345'];
        yield '15 digits, one decimal' => [12345678901234.5, '12345678901234.5'];
        yield '15 digits, no decimals' => [123456789012345.0, '123456789012345'];
        yield '15 digits, small' => [0.00000123456789012345, '0.00000123456789012345'];
        yield '15 digits, just below a power of ten' => [9999999999999.98, '9999999999999.98'];
        yield '15 digits, with zeros' => [1000000000000.05, '1000000000000.05'];
        yield 'more than 15 digits' => [1 / 3, '0.33333333333333'];
        yield 'rounding error in the 17th digit' => [0.1 + 0.2, '0.3'];
        yield 'rounding error in the 15th digit' => [\array_sum(\array_fill(0, 100, 0.1)), '10'];
        yield 'short' => [1234.56, '1234.56'];
        yield 'large' => [1e20, '100000000000000000000'];
    }

    public function testNumberFormatOfInfinity(): void
    {
        static::assertSame('∞', MathUtils::i18n_number_format(\INF, 'en-US', -1));
        static::assertSame('∞', MathUtils::i18n_number_format(\INF, 'en-US', 2, true));
    }

    public function testNumberFormatWithOwnImplementationOfTheInterface(): void
    {
        $value = new class () implements InterfaceValueObject {
            public static function create($value): InterfaceValueObject
            {
                return new static();
            }

            public static function createByDecrypt(string $password, string $data): InterfaceValueObject
            {
                return new static();
            }

            public function encrypt(string $password): string
            {
                return '';
            }

            public function value()
            {
                return '1234.5';
            }

            public function valueForDatabase()
            {
                return '1234.5';
            }

            public function equals(InterfaceValueObject $other): bool
            {
                return false;
            }

            public function same(InterfaceValueObject $other): bool
            {
                return false;
            }
        };

        static::assertSame('1.234,50', MathUtils::i18n_number_format($value, 'de-DE'));
        static::assertSame('1.234,5', MathUtils::i18n_number_format($value, 'de-DE', -1));
    }

    public function testNumberFormatDe(): void
    {
        $testArray = [
            '0.0'     => '0,00',
            ''        => '0,00',
            '0.000'   => '0,00',
            0         => '0,00',
            11        => '11,00',
            '12'      => '12,00',
            '0.0100'  => '0,01',
            '1.0000'  => '1,00',
            '-1.0000' => '-1,00',
            '16.5'    => '16,50',
            '1.000'   => '1,00',
            '-0.010'  => '-0,01',
            '0.010'   => '0,01',
            '15.000'  => '15,00',
        ];

        foreach ($testArray as $input => $testResult) {
            static::assertSame($testResult, ValueObjectNumeric::create($input)->i18n_number_format('de-DE', 2, false, false), 'tested: ' . $input);
        }

        static::assertSame('0,00', MathUtils::i18n_number_format(null, 'de-DE'));

        static::assertFalse(@MathUtils::i18n_number_format('385.207.00', 'de-DE', 2, false, false));          // wrong input (non-numeric) => wrong output
        static::assertSame('385,21', MathUtils::i18n_number_format((float) '385.207.00', 'de-DE', 2, false, false)); // non-numeric can not be correctly cast to float

        static::assertSame('0,00', MathUtils::i18n_number_format(0.0000, 'de-DE'));
        static::assertSame('1,00', MathUtils::i18n_number_format(1.000, 'de-DE'));
        static::assertSame('1,10', MathUtils::i18n_number_format(1.10, 'de-DE'));
        static::assertSame('1,10', MathUtils::i18n_number_format(1.100, 'de-DE'));

        // -------------------------------------------------------------------------

        static::assertSame('1,12345', MathUtils::i18n_number_format(1.12345, 'de-DE', -1)); // auto
        static::assertSame('1,13', MathUtils::i18n_number_format(1.1294500003, 'de-DE', 2));
        static::assertSame('1,1294500003', MathUtils::i18n_number_format(1.129450000300, 'de-DE', 2, true));
        static::assertSame('1', MathUtils::i18n_number_format(1.12345, 'de-DE', 0));
        static::assertSame('1,1', MathUtils::i18n_number_format(1.12345, 'de-DE', 1));
        static::assertSame('1,12', MathUtils::i18n_number_format(1.12345, 'de-DE', 2));
        static::assertSame('1,123', MathUtils::i18n_number_format(1.12345, 'de-DE', 3));
    }

    public function testNumberFormatEn(): void
    {
        $testArray = [
            '0.0'     => '0.00',
            ''        => '0.00',
            '0.000'   => '0.00',
            0         => '0.00',
            11        => '11.00',
            '12'      => '12.00',
            '0.0100'  => '0.01',
            '1.0000'  => '1.00',
            '-1.0000' => '-1.00',
            '16.5'    => '16.50',
            '1.000'   => '1.00',
            '-0.010'  => '-0.01',
            '0.010'   => '0.01',
            '15.000'  => '15.00',
            '15,500'  => false,
        ];

        foreach ($testArray as $input => $testResult) {
            static::assertSame($testResult, MathUtils::i18n_number_format($input, 'en-US', 2, false, false), 'tested: ' . $input);
        }

        static::assertSame('0.00', MathUtils::i18n_number_format(null));

        static::assertFalse(MathUtils::i18n_number_format('385.207.00', 'en-US', 2, false, false));           // wrong input (non-numeric) => wrong output
        static::assertSame('385.21', MathUtils::i18n_number_format((float) '385.207.00', 'en-US', 2, false, false)); // non-numeric can not be correctly cast to float

        static::assertSame('0.00', MathUtils::i18n_number_format(0.0000));
        static::assertSame('1.00', MathUtils::i18n_number_format(1.000));
        static::assertSame('1.10', MathUtils::i18n_number_format(1.10));
        static::assertSame('1.10', MathUtils::i18n_number_format(1.100));

        // -------------------------------------------------------------------------

        static::assertSame('1.12345', MathUtils::i18n_number_format(1.12345, 'en-US', -1)); // auto
        static::assertSame('1', MathUtils::i18n_number_format(1.12345, 'en-US', 0));
        static::assertSame('1.1', MathUtils::i18n_number_format(1.12345, 'en-US', 1));
        static::assertSame('1.12', MathUtils::i18n_number_format(1.12345, 'en-US', 2));
        static::assertSame('1.123', MathUtils::i18n_number_format(1.12345, 'en-US', 3));
    }

    public function testParseNumberDe(): void
    {
        $testArray = [
            'test'     => null,
            null       => null,
            0          => '0',
            11         => '11',
            '12'       => '12',
            '16,5'     => '16.5',
            '16,'      => '16',
            '16.'      => '16',
            '16,0 €'   => '16',
            '^16,0'    => '16',
            '16,50'    => '16.5',
            '0,0100'   => '0.01',
            '1,0000'   => '1',
            '0,290'    => '0.29',
            '1.000,0'  => '1000',
            '-1.000,0' => '-1000',
            '29.87752' => null,
            'x'        => null,
            '2.500'    => '2500',
            // --------------------
            '18,988' => '18.988',
            '18.988' => '18988', // wrong value, if we call it twice
            // --------------------
        ];

        foreach ($testArray as $input => $testResult) {
            static::assertSame($testResult, MathUtils::i18n_number_parse($input, 'de-DE', null, false), 'tested: ' . $input);
        }

        $testArray = [
            '0.000'     => '0',
            'test'      => null,
            null        => null,
            0           => '0',
            11          => '11',
            '0.0100'    => null,
            '1.0000'    => null,
            '-1.0000'   => null,
            '16.5'      => null,
            '16,5'      => '16.5',
            '1.000'     => '1000',
            '-0.010'    => '-10',
            '0.010'     => '10',
            '0,0100'    => '0.01',
            '1,0000'    => '1',
            '0,290'     => '0.29',
            '1.000,0'   => '1000',
            '-1.000,0'  => '-1000',
            ' 0,290'    => '0.29',
            '1.000,0 '  => '1000',
            ' 1.000,0 ' => '1000',
        ];

        foreach ($testArray as $input => $testResult) {
            static::assertSame($testResult, MathUtils::i18n_number_parse((string) $input, 'de-DE', null, false), 'tested: ' . $input);
        }

        static::assertNull(MathUtils::i18n_number_parse('', 'de-DE', null, false));
        static::assertSame('1', MathUtils::i18n_number_parse((string) 1.000, 'de-DE'));
        static::assertSame('1000', MathUtils::i18n_number_parse((string) '1.000', 'de-DE'));
        static::assertNull(MathUtils::i18n_number_parse((string) 0.1, 'de-DE', null, false));
        static::assertSame('0', MathUtils::i18n_number_parse((string) 0.0000, 'de-DE'));
        static::assertSame('1', MathUtils::i18n_number_parse((string) 1.000, 'de-DE'));
        static::assertNull(MathUtils::i18n_number_parse((string) 1.10, 'de-DE', null, false));
        static::assertNull(MathUtils::i18n_number_parse((string) 1.100, 'de-DE', null, false));
    }

    public function testParseNumberEn(): void
    {
        $testArray = [
            'test'     => null,
            null       => null,
            0          => '0',
            11         => '11',
            '12'       => '12',
            '16.5'     => '16.5',
            '16,'      => '16',
            '16.'      => '16',
            '16.0 €'   => '16',
            '^16.0'    => '16',
            '16.50'    => '16.5',
            '0.0100'   => '0.01',
            '1.0000'   => '1',
            '0.290'    => '0.29',
            '1,000.0'  => '1000',
            '-1,000.0' => '-1000',
            '29,87752' => null,
            'x'        => null,
            '2,500'    => '2500',
            // --------------------
            '18.988' => '18.988',
            '18,988' => '18988', // wrong value, if we call it twice
            // --------------------
        ];

        foreach ($testArray as $input => $testResult) {
            static::assertSame($testResult, MathUtils::i18n_number_parse($input, 'en-US', null, false), 'tested: ' . $input);
        }

        $testArray = [
            '0.000'     => '0',
            'test'      => null,
            null        => null,
            0           => '0',
            11          => '11',
            '0.0100'    => '0.01',
            '1.0000'    => '1',
            '-1.0000'   => '-1',
            '16.5'      => '16.5',
            '16,5'      => null,
            '1.000'     => '1',
            '-0.010'    => '-0.01',
            '0.010'     => '0.01',
            '0,0100'    => null,
            '1,0000'    => null,
            '0,290'     => '290',
            '1.000,0'   => '1',
            '-1.000,0'  => '-1',
            ' 0,290'    => '290',
            '1.000,0 '  => '1',
            ' 1.000,0 ' => '1',
        ];

        foreach ($testArray as $input => $testResult) {
            static::assertSame($testResult, MathUtils::i18n_number_parse((string) $input, 'en-US', null, false), 'tested: ' . $input);
        }

        static::assertNull(MathUtils::i18n_number_parse('', 'en-US', null, false));
        static::assertSame('1', MathUtils::i18n_number_parse((string) 1.000));
        static::assertSame('1', MathUtils::i18n_number_parse((string) '1.000'));
        static::assertSame('0.1', MathUtils::i18n_number_parse((string) 0.1));
        static::assertSame('0', MathUtils::i18n_number_parse((string) 0.0000));
        static::assertSame('1', MathUtils::i18n_number_parse((string) 1.000));
        static::assertSame('1.1', MathUtils::i18n_number_parse((string) 1.10));
        static::assertSame('1.1', MathUtils::i18n_number_parse((string) 1.100));
    }

    public function testComparisons(): void
    {
        $num = ValueObjectNumeric::create('10.5');

        static::assertTrue($num->isEquals('10.5'));
        static::assertFalse($num->isEquals('10.6'));
        static::assertTrue($num->isGreaterThan('10.4'));
        static::assertFalse($num->isGreaterThan('10.6'));
        static::assertTrue($num->isLessThan('10.6'));
        static::assertFalse($num->isLessThan('10.4'));
        static::assertTrue($num->isGreaterOrEquals('10.5'));
        static::assertTrue($num->isGreaterOrEquals('10.4'));
        static::assertFalse($num->isGreaterOrEquals('10.6'));
        static::assertTrue($num->isLessOrEquals('10.5'));
        static::assertTrue($num->isLessOrEquals('10.6'));
        static::assertFalse($num->isLessOrEquals('10.4'));
        static::assertSame(10.5, $num->toFloat());
    }

    public function testI18nNumberParse(): void
    {
        $num = ValueObjectNumeric::i18n_number_parse('16.5', 'en-US');
        static::assertSame('16.5', $num->value());

        $this->expectException('voku\ValueObjects\exceptions\InvalidValueObjectException');
        ValueObjectNumeric::i18n_number_parse('notanumber', 'en-US');
    }

    public function testNegativeScaleFail(): void
    {
        $this->expectException('voku\ValueObjects\exceptions\InvalidValueObjectException');
        $this->expectExceptionMessage('$scale can\'t be less than 0');
        ValueObjectNumeric::create('1.5', -1);
    }

    public function testIsNumeric(): void
    {
        static::assertTrue(MathUtils::is_numeric('1.5'));
        static::assertFalse(MathUtils::is_numeric('abc'));
        static::assertFalse(MathUtils::is_numeric(' 1.5', true));
        static::assertTrue(MathUtils::is_numeric(' 1.5', false));
    }

    public function testIsNumericInt(): void
    {
        static::assertTrue(MathUtils::is_numeric_int('42'));
        static::assertTrue(MathUtils::is_numeric_int('-42'));
        static::assertFalse(MathUtils::is_numeric_int('42.5'));
        static::assertFalse(MathUtils::is_numeric_int('abc'));
        static::assertTrue(MathUtils::is_numeric_int(' 42', false));
        static::assertFalse(MathUtils::is_numeric_int(' 42', true));
    }

    public function testAntiXss(): void
    {
        static::assertSame('Hello World', MathUtils::anti_xss('Hello World'));
        static::assertSame('Hello &amp; World', MathUtils::anti_xss('Hello & World', true));
        static::assertSame('Hello & World', MathUtils::anti_xss('Hello & World', false));
        static::assertSame('', MathUtils::anti_xss('<script>alert(1)</script>', true));
    }

    public function testNumberOfDecimals(): void
    {
        static::assertSame(0, MathUtils::numberOfDecimals(42));
        static::assertSame(2, MathUtils::numberOfDecimals('1.50'));
        static::assertSame(1, MathUtils::numberOfDecimals('1.50', true));
        static::assertSame(0, @MathUtils::numberOfDecimals('notanumber'));

        $int = \voku\ValueObjects\ValueObjectInt::create(5);
        static::assertSame(0, MathUtils::numberOfDecimals($int));

        $numericObj = ValueObjectNumeric::create('1.50');
        static::assertSame(2, MathUtils::numberOfDecimals($numericObj));
    }
}
