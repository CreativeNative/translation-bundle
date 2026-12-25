<?php

declare(strict_types=1);

namespace Tmi\TranslationBundle\Fixtures\Entity\Embedded;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Tmi\TranslationBundle\Doctrine\Model\TranslatableInterface;
use Tmi\TranslationBundle\Doctrine\Model\TranslatableTrait;

/**
 * An entity whose embeddable carries per-property attributes
 * ({@see AddressWithEmptyAndSharedProperty}).
 *
 * It has its own entity because an embedded property holds the class it is mapped to and no
 * other. Until 5.2.1 the tests put this embeddable into {@see Translatable::$address}, which is
 * mapped to {@see Address}; Doctrine ORM 3.8 on PHP 8.4+ asks the mapped class about the object
 * (`ReflectionClass::isUninitializedLazyObject()`) and answers a foreign class with a TypeError.
 */
#[ORM\Entity]
class TranslatableWithAttributedAddress implements TranslatableInterface
{
    use TranslatableTrait;

    #[ORM\Id]
    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue]
    private int|null $id = null;

    #[ORM\Embedded(class: AddressWithEmptyAndSharedProperty::class)]
    private AddressWithEmptyAndSharedProperty|null $address;

    public function __construct()
    {
        $this->address = new AddressWithEmptyAndSharedProperty();
    }

    public function getId(): int|null
    {
        return $this->id;
    }

    public function getAddress(): AddressWithEmptyAndSharedProperty|null
    {
        return $this->address;
    }

    public function setAddress(AddressWithEmptyAndSharedProperty|null $address = null): self
    {
        $this->address = $address;

        return $this;
    }
}
