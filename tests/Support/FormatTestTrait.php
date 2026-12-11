<?php

namespace App\Tests\Support;

use App\Entity\Format;
use Doctrine\ORM\EntityManagerInterface;

trait FormatTestTrait
{
    protected function createFormat(string $name = 'name'): int
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $format = (new Format())->setName($name);
        $em->persist($format);
        $em->flush();

        return $format->getId();
    }

    protected function deleteFormat(int $id): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $em->remove($em->getReference(Format::class, $id));
        $em->flush();
    }
}
