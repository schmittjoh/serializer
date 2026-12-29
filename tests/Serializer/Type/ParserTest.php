<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Serializer\Type;

use JMS\Serializer\Type\Exception\SyntaxError;
use JMS\Serializer\Type\Parser;
use JMS\Serializer\Type\ParserInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ParserTest extends TestCase
{
    /** @var ParserInterface */
    private $parser;

    protected function setUp(): void
    {
        $this->parser = new Parser();
    }

    /**
     * @dataProvider validTypesProvider
     */
    #[DataProvider('validTypesProvider')]
    public function testParse(string $sourceType, array $expectedType): void
    {
        self::assertSame(
            $expectedType,
            $this->parser->parse($sourceType),
        );
    }

    public function testParserCanBeReusedAfterParsingCompoundType(): void
    {
        $this->parser->parse('Foo<int>');

        $this->expectException(SyntaxError::class);
        $this->parser->parse('[int]');
    }

    public function testRepeatedParseGivesEqualResult(): void
    {
        $expected = ['name' => 'array', 'params' => [['name' => 'Foo', 'params' => []]]];

        self::assertSame($expected, $this->parser->parse('array<Foo>'));
        self::assertSame($expected, $this->parser->parse('array<Foo>'));
    }

    public function testDifferentTypesDoNotInterfere(): void
    {
        $foo = ['name' => 'Foo', 'params' => []];
        $fooWithParam = ['name' => 'Foo', 'params' => [5]];

        self::assertSame($foo, $this->parser->parse('Foo'));
        self::assertSame($fooWithParam, $this->parser->parse('Foo<5>'));
        self::assertSame($foo, $this->parser->parse('Foo'));
        self::assertSame($fooWithParam, $this->parser->parse('Foo<5>'));
    }

    public function testInvalidTypeThrowsOnEveryCall(): void
    {
        $failures = 0;
        for ($i = 0; $i < 2; $i++) {
            try {
                $this->parser->parse('array<int> string');
            } catch (SyntaxError $e) {
                $failures++;
            }
        }

        self::assertSame(2, $failures);
        self::assertSame(
            ['name' => 'array', 'params' => [['name' => 'int', 'params' => []]]],
            $this->parser->parse('array<int>'),
        );
    }

    /**
     * @return mixed[][]
     */
    public static function validTypesProvider(): iterable
    {
        $type = static function (string $name, array $params = []): array {
            return ['name' => $name, 'params' => $params];
        };

        yield [
            'string',
            $type('string'),
        ];

        yield [
            ' array<Foo> ',
            $type('array', [['name' => 'Foo', 'params' => []]]),
        ];

        yield [
            'NULL',
            $type('NULL'),
        ];

        yield [
            'Foo<\'a\'>',
            $type('Foo', ['a']),
        ];

        yield [
            'Foo<>',
            $type('Foo', []),
        ];

        yield [
            'Foo<5>',
            $type('Foo', [5]),
        ];

        yield [
            'Foo<5.5>',
            $type('Foo', [5.5]),
        ];

        yield [
            'Foo<-5>',
            $type('Foo', [-5]),
        ];

        yield [
            'Foo<+5>',
            $type('Foo', [5]),
        ];

        yield [
            'Foo<-5.5>',
            $type('Foo', [-5.5]),
        ];

        yield [
            'float<-2,\'HALF_UP\'>',
            $type('float', [-2, 'HALF_UP']),
        ];

        yield [
            'Foo<null>',
            $type('Foo', [null]),
        ];

        yield [
            'Foo<\'a\',\'b\',\'c\'>',
            $type('Foo', ['a', 'b', 'c']),
        ];

        yield [
            'Foo<\'a\',\'\'>',
            $type('Foo', ['a', '']),
        ];

        yield [
            'array<Foo,Bar>',
            $type('array', [['name' => 'Foo', 'params' => []], ['name' => 'Bar', 'params' => []]]),
        ];

        yield [
            'array<Foo\Bar, Baz\Boo>',
            $type('array', [['name' => 'Foo\Bar', 'params' => []], ['name' => 'Baz\Boo', 'params' => []]]),
        ];

        yield [
            'a<b<c,d>,e>',
            $type('a', [['name' => 'b', 'params' => [['name' => 'c', 'params' => []], ['name' => 'd', 'params' => []]]], ['name' => 'e', 'params' => []]]),

        ];

        yield [
            'Foo',
            $type('Foo'),
        ];

        yield [
            'Foo\Bar',
            $type('Foo\Bar'),
        ];

        yield [
            'Foo<"asdf asdf">',
            $type('Foo', ['asdf asdf']),
        ];

        yield [
            'Foo<[]>',
            $type('Foo', [[]]),
        ];

        yield [
            'Foo<[[]]>',
            $type('Foo', [[[]]]),
        ];

        yield [
            'Foo<[123]>',
            $type('Foo', [[123]]),
        ];

        yield [
            'Foo<[123, 456]>',
            $type('Foo', [[123, 456]]),
        ];

        yield [
            'Foo<[[123], 456, "bar"]>',
            $type('Foo', [[[123], 456, 'bar']]),
        ];

        yield [
            'DateTime<null, null, [\'Y-m-d\TH:i:s\', \'Y-m-d\TH:i:sP\']>',
            $type('DateTime', [null, null, ['Y-m-d\TH:i:s', 'Y-m-d\TH:i:sP']]),
        ];
    }

    /**
     * @dataProvider wrongSyntax
     */
    #[DataProvider('wrongSyntax')]
    public function testSyntaxError($value): void
    {
        $this->expectException(SyntaxError::class);
        $this->parser->parse($value);
    }

    public static function wrongSyntax()
    {
        return [
            ['array<int> string'],
            ['Foo<\Bar>]'],
            ['Foo<aa,>'],
            ['Foo<bar'],
            [''],
            [','],
            ['[]'],
            ['[int]'],
            ['123'],
            ['1.5'],
            ['null'],
            ['"value"'],
            ['<>'],
        ];
    }
}
