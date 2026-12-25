<?php

declare(strict_types=1);

namespace Tmi\TranslationBundle\Test;

use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\OptimisticLockException;
use Tmi\TranslationBundle\Doctrine\Attribute\EmptyOnTranslate;
use Tmi\TranslationBundle\Doctrine\Attribute\SharedAmongstTranslations;
use Tmi\TranslationBundle\Fixtures\Entity\Embedded\Address;
use Tmi\TranslationBundle\Fixtures\Entity\Embedded\AddressWithEmptyAndSharedProperty;
use Tmi\TranslationBundle\Fixtures\Entity\Embedded\Translatable;
use Tmi\TranslationBundle\Fixtures\Entity\Embedded\TranslatableWithAttributedAddress;

/**
 * Integration tests for embedded entities translation.
 */
final class EmbeddedTranslationTest extends IntegrationTestCase
{
    /**
     * @throws OptimisticLockException
     * @throws ORMException
     */
    public function testNormalEmbeddedEntityIsCloned(): void
    {
        $address = new Address()
            ->setStreet('Normal Street')       // normal
            ->setPostalCode('12345')       // normal
            ->setCity('Normal City')            // normal
            ->setCountry('Normal Country');   // normal

        $entity = $this->createTranslatableEntity(address: $address);

        $translated = $this->translateAndPersist($entity);

        // Embedded is cloned (different instance)
        self::assertNotSame(
            $entity->getAddress(),
            $translated->getAddress(),
        );

        // Per-property resolution: unattributed properties reset to class defaults (null)
        $translatedAddress = $translated->getAddress();
        self::assertNotNull($translatedAddress);
        self::assertNull($translatedAddress->getStreet());
        self::assertNull($translatedAddress->getPostalCode());
        self::assertNull($translatedAddress->getCity());
        self::assertNull($translatedAddress->getCountry());
    }

    /**
     * @throws OptimisticLockException
     * @throws ORMException
     */
    public function testEmbeddedEntityWithTopLevelSharedAmongstTranslations(): void
    {
        $address = new Address()
            ->setStreet('Normal Street')       // normal
            ->setPostalCode('12345')       // normal
            ->setCity('Normal City')            // normal
            ->setCountry('Normal Country');   // normal

        $entity = $this->createTranslatableEntity(address: $address, shared: true);

        $translated = $this->translateAndPersist($entity);

        // Shared embeddable is still cloned -- each locale variant gets its own instance,
        // just like the non-shared path. Sharing one embeddable instance across entities
        // would let a mutation on one locale bleed into every sibling before any flush.
        self::assertNotSame(
            $entity->getSharedAddress(),
            $translated->getSharedAddress(),
        );

        // ...but the clone's property values match the source, so persisted data is
        // identical across locale siblings.
        $entitySharedAddress     = $entity->getSharedAddress();
        $translatedSharedAddress = $translated->getSharedAddress();
        self::assertNotNull($entitySharedAddress);
        self::assertNotNull($translatedSharedAddress);
        self::assertSame(
            $entitySharedAddress->getStreet(),
            $translatedSharedAddress->getStreet(),
        );
        self::assertSame(
            $entitySharedAddress->getCountry(),
            $translatedSharedAddress->getCountry(),
        );
    }

    /**
     * @throws OptimisticLockException
     * @throws ORMException
     */
    public function testEmbeddedEntityWithTopLevelEmptyOnTranslate(): void
    {
        $address = new Address()
            ->setStreet('Normal Street')       // normal
            ->setPostalCode('12345')       // normal
            ->setCity('Normal City')            // normal
            ->setCountry('Normal Country');   // normal

        $entity = $this->createTranslatableEntity(address: $address, emptyOnTranslate: true);

        $translated = $this->translateAndPersist($entity);

        // Original entity should NOT be NULL
        self::assertNotNull($entity->getEmptyAddress());

        // Translated entity should be NULL
        self::assertNull($translated->getEmptyAddress());

        self::assertNotSame(
            $entity->getEmptyAddress(),
            $translated->getEmptyAddress(),
        );
    }

    /**
     * @throws OptimisticLockException
     * @throws ORMException
     */
    public function testEmbeddedEntityWithEmptyOnTranslateProperty(): void
    {
        $address = new AddressWithEmptyAndSharedProperty()
            ->setStreet('Empty Street') // #[EmptyOnTranslate]
            ->setPostalCode('12345') // normal
            ->setCity('Normal City') // normal
            ->setCountry('Shared Country'); // #[SharedAmongstTranslations]

        // Its own entity: an embedded property holds the class it is mapped to and no other.
        $entity = new TranslatableWithAttributedAddress();
        $entity->setLocale('en_US');
        $entity->setAddress($address);
        $this->entityManager()->persist($entity);

        $translated = $this->translator()->translate($entity, self::TARGET_LOCALE);
        self::assertInstanceOf(TranslatableWithAttributedAddress::class, $translated);
        $this->entityManager()->persist($translated);
        $this->entityManager()->flush();

        // Original entity should NOT be NULL
        $entityAddr = $entity->getAddress();
        self::assertNotNull($entityAddr);
        self::assertSame('Empty Street', $entityAddr->getStreet());
        self::assertSame('no Setter', $entityAddr->getNoSetter());

        // Translated entity should NOT be NULL
        $translatedAddr = $translated->getAddress();
        self::assertNotNull($translatedAddr);

        // Properties marked #[EmptyOnTranslate] are null in the translated entity,
        // the one without a setter included
        self::assertNull($translatedAddr->getNoSetter());
        self::assertNull($translatedAddr->getStreet());

        self::assertNotSame(
            $entityAddr->getStreet(),
            $translatedAddr->getStreet(),
        );

        // Per-property resolution: unattributed properties reset to class defaults (null)
        self::assertNull($translatedAddr->getPostalCode());
        self::assertNull($translatedAddr->getCity());

        // Property marked #[SharedAmongstTranslations] retains original value
        self::assertSame(
            $entityAddr->getCountry(),
            $translatedAddr->getCountry(),
        );

        // Cloned embeddable is a new object
        self::assertNotSame(
            $entity->getAddress(),
            $translated->getAddress(),
        );
    }

    /**
     * Helper to create a Translatable entity with optional attributes.
     *
     * @throws ORMException
     */
    private function createTranslatableEntity(
        Address|null $address = null,
        bool $shared = false,
        bool $emptyOnTranslate = false,
    ): Translatable {
        $entity = new Translatable();
        $entity->setLocale('en_US');

        $address ??= new Address();

        if ($shared) {
            $entity->setSharedAddress($address);
        } elseif ($emptyOnTranslate) {
            $entity->setEmptyAddress($address);
        } else {
            $entity->setAddress($address);
        }

        $this->entityManager()->persist($entity);

        return $entity;
    }

    /**
     * Helper to translate and persist entity.
     *
     * @throws ORMException
     */
    private function translateAndPersist(Translatable $entity): Translatable
    {
        $translated = $this->translator()->translate($entity, self::TARGET_LOCALE);
        self::assertInstanceOf(Translatable::class, $translated);

        $this->entityManager()->persist($translated);
        $this->entityManager()->flush();

        return $translated;
    }
}
