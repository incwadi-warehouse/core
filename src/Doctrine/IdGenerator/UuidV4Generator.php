<?php

namespace App\Doctrine\IdGenerator;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Id\AbstractIdGenerator;
use Symfony\Component\Uid\Uuid;

/**
 * Generates UUIDs in PHP. Doctrine's database based UUID generator
 * (strategy "UUID") is not supported with doctrine/dbal 3.
 */
final class UuidV4Generator extends AbstractIdGenerator
{
    public function generateId(EntityManagerInterface $em, $entity): string
    {
        return Uuid::v4()->toRfc4122();
    }
}
