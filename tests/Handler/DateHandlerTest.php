<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Handler;

use JMS\Serializer\Exception\NonVisitableTypeException;
use JMS\Serializer\Handler\DateHandler;
use JMS\Serializer\JsonDeserializationVisitor;
use JMS\Serializer\SerializationContext;
use JMS\Serializer\SerializerBuilder;
use JMS\Serializer\Visitor\DeserializationVisitorInterface;
use JMS\Serializer\Visitor\SerializationVisitorInterface;
use JMS\Serializer\XmlDeserializationVisitor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\DatePoint;

class DateHandlerTest extends TestCase
{
    /**
     * @var DateHandler
     */
    private $handler;
    /**
     * @var \DateTimeZone
     */
    private $timezone;

    protected function setUp(): void
    {
        $this->handler = new DateHandler();
        $this->timezone = new \DateTimeZone('UTC');
    }

    public static function getParams()
    {
        return [
            [['Y-m-d']],
            [['Y-m-d', '', 'Y-m-d|']],
            [['Y-m-d', '', 'Y']],
            [['Y-m-d', '', ['Y-m-d', 'Y/m/d']]],
        ];
    }

    /**
     * @doesNotPerformAssertions
     * @dataProvider getParams
     */
    #[DataProvider('getParams')]
    #[DoesNotPerformAssertions]
    public function testSerializeDate(array $params)
    {
        $context = $this->getMockBuilder(SerializationContext::class)->getMock();

        $visitor = $this->getMockBuilder(SerializationVisitorInterface::class)->getMock();
        $visitor->method('visitString')->with('2017-06-18');

        $datetime = new \DateTime('2017-06-18 14:30:59', $this->timezone);
        $type = ['name' => 'DateTime', 'params' => $params];
        $this->handler->serializeDateTime($visitor, $datetime, $type, $context);
    }

    /**
     * @dataProvider getDeserializeDateInterval
     */
    #[DataProvider('getDeserializeDateInterval')]
    public function testDeserializeDateInterval(string $dateInterval, array $expected)
    {
        $visitor = $this->getMockBuilder(DeserializationVisitorInterface::class)->getMock();
        $visitor->method('visitString')->with('2017-06-18');

        $deserialized = $this->handler->deserializeDateIntervalFromJson($visitor, $dateInterval, []);
        if (isset($deserialized->f)) {
            self::assertEquals($expected['f'], $deserialized->f);
        }

        self::assertEquals($expected['s'], $deserialized->s);
    }

    public static function getDeserializeDateInterval()
    {
        return [
            ['P0Y0M0DT3H5M7.520S', ['s' => 7, 'f' => 0.52]],
            ['P0Y0M0DT3H5M7S', ['s' => 7, 'f' => 0]],
        ];
    }

    public function testGetEmptyDateStringReturnsNull()
    {
        $visitor = new JsonDeserializationVisitor();

        $type = ['name' => 'DateTime', 'params' => ['Y-m-d', '', 'Y-m-d|']];
        self::assertNull($this->handler->deserializeDateTimeFromJson($visitor, '', $type));
    }

    /**
     * @return iterable<string, array{string, class-string}>
     */
    public static function getJsonDeserializationMethods(): iterable
    {
        yield 'DateTime' => ['deserializeDateTimeFromJson', \DateTime::class];
        yield 'DateTimeImmutable' => ['deserializeDateTimeImmutableFromJson', \DateTimeImmutable::class];
        yield 'DateInterval' => ['deserializeDateIntervalFromJson', \DateInterval::class];
        yield 'DatePoint' => ['deserializeSymfonyComponentClockDatePointFromJson', DatePoint::class];
    }

    /**
     * @param class-string $typeName
     *
     * @dataProvider getJsonDeserializationMethods
     */
    #[DataProvider('getJsonDeserializationMethods')]
    public function testNonEmptyArrayIsRejected(string $method, string $typeName): void
    {
        if (DatePoint::class === $typeName && !class_exists(DatePoint::class)) {
            self::markTestSkipped('Symfony Clock component is not available');
        }

        $visitor = new JsonDeserializationVisitor();

        $this->expectException(NonVisitableTypeException::class);
        $this->expectExceptionMessage(sprintf('Type array cannot be visited as %s', $typeName));

        $this->handler->{$method}($visitor, ['x'], ['name' => $typeName, 'params' => []]);
    }

    /**
     * @return iterable<string, array{string, class-string, array{}|int|string|null}>
     */
    public static function getEmptyJsonValues(): iterable
    {
        foreach (self::getJsonDeserializationMethods() as $name => [$method, $typeName]) {
            yield $name . ' empty array' => [$method, $typeName, []];
            yield $name . ' null' => [$method, $typeName, null];
            yield $name . ' empty string' => [$method, $typeName, ''];
            yield $name . ' string zero' => [$method, $typeName, '0'];
            yield $name . ' integer zero' => [$method, $typeName, 0];
        }
    }

    /**
     * @param class-string $typeName
     * @param array{}|int|string|null $data
     *
     * @dataProvider getEmptyJsonValues
     */
    #[DataProvider('getEmptyJsonValues')]
    public function testEmptyValueReturnsNull(string $method, string $typeName, $data): void
    {
        $visitor = new JsonDeserializationVisitor();

        self::assertNull($this->handler->{$method}($visitor, $data, ['name' => $typeName, 'params' => []]));
    }

    public function testDeserializingArrayAsDateThroughSerializerIsRejected(): void
    {
        $serializer = SerializerBuilder::create()->build();

        $this->expectException(NonVisitableTypeException::class);
        $this->expectExceptionMessage('Type array cannot be visited as DateTime');

        $serializer->deserialize('{"date": ["x"]}', 'array<string, DateTime>', 'json');
    }

    public function testXmlElementIsStillAccepted()
    {
        $visitor = new XmlDeserializationVisitor();
        $type = ['name' => 'DateTime', 'params' => ['Y-m-d', '', 'Y-m-d|']];

        $element = new \SimpleXMLElement('<date>2017-06-18</date>');

        self::assertEquals(
            new \DateTime('2017-06-18', $this->timezone),
            $this->handler->deserializeDateTimeFromXml($visitor, $element, $type),
        );
    }

    public function testTimePartGetsRemoved()
    {
        $visitor = new JsonDeserializationVisitor();

        $type = ['name' => 'DateTime', 'params' => ['Y-m-d', '', 'Y-m-d|']];
        self::assertEquals(
            \DateTime::createFromFormat('Y-m-d|', '2017-06-18', $this->timezone),
            $this->handler->deserializeDateTimeFromJson($visitor, '2017-06-18', $type),
        );
    }

    public function testMultiFormatCase()
    {
        $visitor = new JsonDeserializationVisitor();

        $type = ['name' => 'DateTime', 'params' => ['Y-m-d', '', ['Y-m-d|', 'Y/m/d']]];
        self::assertEquals(
            \DateTime::createFromFormat('Y/m/d', '2017/06/18', $this->timezone),
            $this->handler->deserializeDateTimeFromJson($visitor, '2017/06/18', $type),
        );
    }

    public function testTimePartGetsPreserved()
    {
        $visitor = new JsonDeserializationVisitor();

        $expectedDateTime = \DateTime::createFromFormat('Y-m-d', '2017-06-18', $this->timezone);
        // if the test is executed exactly at midnight, it might not detect a possible failure since the time component will be "00:00:00
        // I know, this is a bit paranoid
        if ('00:00:00' === $expectedDateTime->format('H:i:s')) {
            sleep(1);
            $expectedDateTime = \DateTime::createFromFormat('Y-m-d', '2017-06-18', $this->timezone);
        }

        // no custom deserialization format specified
        $type = ['name' => 'DateTime', 'params' => ['Y-m-d']];
        self::assertEquals(
            $expectedDateTime,
            $this->handler->deserializeDateTimeFromJson($visitor, '2017-06-18', $type),
        );

        // custom deserialization format specified
        $type = ['name' => 'DateTime', 'params' => ['Y-m-d', '', 'Y-m-d']];
        self::assertEquals(
            $expectedDateTime,
            $this->handler->deserializeDateTimeFromJson($visitor, '2017-06-18', $type),
        );
    }

    public function testTimeZoneGetsPreservedWithUnixTimestamp()
    {
        $visitor = new JsonDeserializationVisitor();

        $timestamp = (string) time();
        $timezone = 'Europe/Brussels';
        $type = ['name' => 'DateTime', 'params' => ['U', $timezone]];

        $expectedDateTime = \DateTime::createFromFormat('U', $timestamp);
        $expectedDateTime->setTimezone(new \DateTimeZone($timezone));

        $actualDateTime = $this->handler->deserializeDateTimeFromJson($visitor, $timestamp, $type);

        self::assertEquals(
            $expectedDateTime->format(\DateTime::RFC3339),
            $actualDateTime->format(\DateTime::RFC3339),
        );
    }

    public function testImmutableTimeZoneGetsPreservedWithUnixTimestamp()
    {
        $visitor = new JsonDeserializationVisitor();

        $timestamp = (string) time();
        $timezone = 'Europe/Brussels';
        $type = ['name' => 'DateTimeImmutable', 'params' => ['U', $timezone]];

        $expectedDateTime = \DateTime::createFromFormat('U', $timestamp);
        $expectedDateTime->setTimezone(new \DateTimeZone($timezone));

        $actualDateTime = $this->handler->deserializeDateTimeImmutableFromJson($visitor, $timestamp, $type);

        self::assertEquals(
            $expectedDateTime->format(\DateTime::RFC3339),
            $actualDateTime->format(\DateTime::RFC3339),
        );
    }

    public function testDefaultFormat()
    {
        $visitor = new JsonDeserializationVisitor();

        $type = ['name' => 'DateTime'];
        self::assertEquals(
            \DateTime::createFromFormat('Y/m/d H:i:s', '2017/06/18 17:32:11', $this->timezone),
            $this->handler->deserializeDateTimeFromJson($visitor, '2017-06-18T17:32:11Z', $type),
        );
    }

    public function testDatePointSerializationJson()
    {
        if (!class_exists(DatePoint::class)) {
            self::markTestSkipped('Symfony Clock component is not available');
        }

        $context = $this->getMockBuilder(SerializationContext::class)->getMock();

        $visitor = $this->getMockBuilder(SerializationVisitorInterface::class)->getMock();
        $visitor->method('visitString')->with('2017-06-18');

        $datePoint = new DatePoint('2017-06-18 14:30:59', $this->timezone);
        $type = ['name' => DatePoint::class, 'params' => ['Y-m-d']];
        $this->handler->serializeSymfonyComponentClockDatePoint($visitor, $datePoint, $type, $context);
    }

    public function testDatePointDeserializationJson()
    {
        if (!class_exists(DatePoint::class)) {
            self::markTestSkipped('Symfony Clock component is not available');
        }

        $visitor = new JsonDeserializationVisitor();

        $type = ['name' => DatePoint::class, 'params' => ['Y-m-d', '', 'Y-m-d|']];
        $result = $this->handler->deserializeSymfonyComponentClockDatePointFromJson($visitor, '2017-06-18', $type);

        self::assertInstanceOf(DatePoint::class, $result);
        self::assertEquals('2017-06-18', $result->format('Y-m-d'));
    }

    public function testDatePointDeserializationReturnsNullForEmptyString()
    {
        if (!class_exists(DatePoint::class)) {
            self::markTestSkipped('Symfony Clock component is not available');
        }

        $visitor = new JsonDeserializationVisitor();

        $type = ['name' => DatePoint::class, 'params' => ['Y-m-d']];
        self::assertNull($this->handler->deserializeSymfonyComponentClockDatePointFromJson($visitor, '', $type));
    }

    public function testDatePointWithTimezone()
    {
        if (!class_exists(DatePoint::class)) {
            self::markTestSkipped('Symfony Clock component is not available');
        }

        $visitor = new JsonDeserializationVisitor();

        $timestamp = (string) time();
        $timezone = 'Europe/Brussels';
        $type = ['name' => DatePoint::class, 'params' => ['U', $timezone]];

        $result = $this->handler->deserializeSymfonyComponentClockDatePointFromJson($visitor, $timestamp, $type);

        self::assertInstanceOf(DatePoint::class, $result);
        self::assertEquals($timezone, $result->getTimezone()->getName());
    }

    public function testSubscribingMethodsExistOnClass(): void
    {
        $methods = DateHandler::getSubscribingMethods();

        foreach ($methods as $method) {
            if (!isset($method['method'])) {
                continue;
            }

            $this->assertTrue(
                method_exists(DateHandler::class, $method['method']),
                sprintf('Method %s referenced in getSubscribingMethods() does not exist on DateHandler', $method['method']),
            );
        }
    }
}
