<?php

declare(strict_types=1);

namespace JMS\Serializer\Tests\Serializer\Doctrine;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Doctrine\ORM\Proxy\ProxyFactory;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\Reflection\RuntimeReflectionProperty;
use JMS\Serializer\Context;
use JMS\Serializer\EventDispatcher\EventDispatcher;
use JMS\Serializer\EventDispatcher\ObjectEvent;
use JMS\Serializer\Exclusion\ExclusionStrategyInterface;
use JMS\Serializer\Metadata\ClassMetadata;
use JMS\Serializer\Metadata\PropertyMetadata;
use JMS\Serializer\Naming\IdenticalPropertyNamingStrategy;
use JMS\Serializer\SerializationContext;
use JMS\Serializer\Serializer;
use JMS\Serializer\SerializerBuilder;
use JMS\Serializer\Tests\Fixtures\Doctrine\LazyObject\Author;
use JMS\Serializer\Tests\Fixtures\Doctrine\LazyObject\Book;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\VarExporter\LazyGhostTrait;

/**
 * Serialization of real, uninitialized Doctrine ORM references, for both kinds of lazy objects.
 *
 * Each test case is skipped when the installed dependencies do not support its kind of lazy object.
 *
 * @phpstan-type LazyMode 'ghost'|'native'
 */
class LazyObjectTest extends TestCase
{
    private const AUTHOR = ['id' => 1, 'inherited' => 'inherited', 'typed' => 'typed', 'untyped' => 'untyped', 'visible' => 'public'];

    /** @var list<array{string, string}> Event name and type name, as seen by the listeners of Author */
    private array $authorEvents = [];

    /**
     * @return array<string, array{LazyMode}>
     */
    public static function provideLazyModes(): array
    {
        return [
            'lazy ghost objects' => ['ghost'],
            'native lazy objects' => ['native'],
        ];
    }

    /**
     * @param LazyMode $mode
     *
     * @dataProvider provideLazyModes
     */
    #[DataProvider('provideLazyModes')]
    public function testSerializesUninitializedReference(string $mode): void
    {
        $em = $this->createEntityManager($mode);
        $author = $em->getReference(Author::class, 1);
        self::assertTrue($em->getUnitOfWork()->isUninitializedObject($author));

        $json = $this->createSerializer()->serialize($author, 'json');

        self::assertEquals(self::AUTHOR, json_decode($json, true));
        self::assertSame(
            [['serializer.pre_serialize', Author::class], ['serializer.post_serialize', Author::class]],
            $this->authorEvents,
        );
    }

    /**
     * @param LazyMode $mode
     *
     * @dataProvider provideLazyModes
     */
    #[DataProvider('provideLazyModes')]
    public function testSerializesUninitializedRelations(string $mode): void
    {
        $em = $this->createEntityManager($mode);
        $book = $em->find(Book::class, 1);
        self::assertInstanceOf(Book::class, $book);
        self::assertTrue($em->getUnitOfWork()->isUninitializedObject($book->getAuthor()));
        self::assertTrue($em->getUnitOfWork()->isUninitializedObject($book->getDeclaredAuthor()));

        $json = $this->createSerializer()->serialize($book, 'json');

        self::assertEquals(
            ['id' => 1, 'author' => self::AUTHOR, 'declaredAuthor' => ['id' => 2] + self::AUTHOR],
            json_decode($json, true),
        );
        self::assertSame(
            [
                ['serializer.pre_serialize', Author::class],
                ['serializer.post_serialize', Author::class],
                ['serializer.pre_serialize', Author::class],
                ['serializer.post_serialize', Author::class],
            ],
            $this->authorEvents,
        );
    }

    /**
     * @param LazyMode $mode
     *
     * @dataProvider provideLazyModes
     */
    #[DataProvider('provideLazyModes')]
    public function testExcludedByClassStaysUninitialized(string $mode): void
    {
        $em = $this->createEntityManager($mode);
        $book = $em->find(Book::class, 1);
        self::assertInstanceOf(Book::class, $book);

        $excludeAuthors = new class implements ExclusionStrategyInterface {
            public function shouldSkipClass(ClassMetadata $metadata, Context $context): bool
            {
                return Author::class === $metadata->name;
            }

            public function shouldSkipProperty(PropertyMetadata $property, Context $context): bool
            {
                return false;
            }
        };
        $context = SerializationContext::create()->addExclusionStrategy($excludeAuthors);

        $json = $this->createSerializer()->serialize($book, 'json', $context);

        self::assertSame('{"id":1}', $json);
        self::assertTrue($em->getUnitOfWork()->isUninitializedObject($book->getAuthor()));
        self::assertTrue($em->getUnitOfWork()->isUninitializedObject($book->getDeclaredAuthor()));
    }

    private function createSerializer(): Serializer
    {
        return SerializerBuilder::create()
            ->setPropertyNamingStrategy(new IdenticalPropertyNamingStrategy())
            ->addDefaultListeners()
            ->configureListeners(function (EventDispatcher $dispatcher): void {
                foreach (['serializer.pre_serialize', 'serializer.post_serialize'] as $eventName) {
                    $dispatcher->addListener($eventName, function (ObjectEvent $event) use ($eventName): void {
                        $this->authorEvents[] = [$eventName, $event->getType()['name']];
                    }, Author::class);
                }
            })
            ->build();
    }

    /**
     * Creates an entity manager over a database holding one book (ID 1) and its two authors (ID 1 and 2).
     *
     * @param LazyMode $mode
     */
    private function createEntityManager(string $mode): EntityManager
    {
        $cfg = new Configuration();
        $cfg->setMetadataDriverImpl(new AttributeDriver([__DIR__ . '/../../Fixtures/Doctrine/LazyObject']));
        $cfg->setProxyDir(sys_get_temp_dir());
        $cfg->setProxyNamespace('JMS\Serializer\Tests\LazyObjectProxies');
        $cfg->setAutoGenerateProxyClasses(ProxyFactory::AUTOGENERATE_EVAL);

        if ('native' === $mode) {
            if (PHP_VERSION_ID < 80400 || !method_exists($cfg, 'enableNativeLazyObjects')) {
                self::markTestSkipped('Native lazy objects require PHP 8.4 and doctrine/orm 3.4 or later.');
            }

            $cfg->enableNativeLazyObjects(true);
        } else {
            // same requirements that doctrine/orm checks before enabling them
            if (
                !method_exists($cfg, 'setLazyGhostObjectEnabled')
                || !trait_exists(LazyGhostTrait::class)
                || !class_exists(RuntimeReflectionProperty::class)
            ) {
                self::markTestSkipped('Lazy ghost objects require symfony/var-exporter 6.2 to 7.x, doctrine/persistence 3.1 or later and a doctrine/orm supporting them.');
            }

            $cfg->setLazyGhostObjectEnabled(true);
        }

        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $cfg);
        $em = new EntityManager($connection, $cfg);
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());

        $author = new Author();
        $declaredAuthor = new Author();
        $em->persist($author);
        $em->flush();
        $em->persist($declaredAuthor);
        $em->persist(new Book($author, $declaredAuthor));
        $em->flush();
        $em->clear();

        return $em;
    }
}
