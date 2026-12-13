<?php

namespace App\Tests\Controller;

use App\Entity\Author;
use App\Entity\Book;
use App\Entity\Branch;
use App\Entity\Format;
use Doctrine\ORM\EntityManagerInterface;

trait BookFixtureTrait
{
    private function createFormatFixture(int $branchId, string $name = 'name'): int
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $format = new Format();
        $format->setName($name);
        $format->setBranch($em->getRepository(Branch::class)->find($branchId));
        $em->persist($format);
        $em->flush();

        return $format->getId();
    }

    private function createBookFixture(int $formatId, string $title = 'title', bool $sold = false): string
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $format = $em->getRepository(Format::class)->find($formatId);

        $author = $em->getRepository(Author::class)->findOneBy([
            'firstname' => 'firstname',
            'surname' => 'surname',
        ]) ?? (new Author())->setFirstname('firstname')->setSurname('surname');

        $book = new Book();
        $book->setBranch($format->getBranch());
        $book->setFormat($format);
        $book->setAuthor($author);
        $book->setTitle($title);
        $book->setPrice(1.0);
        $book->setReleaseYear(2019);
        $book->setSubtitle('Subtitle');
        $book->setSold($sold);
        if ($sold) {
            $book->setSoldOn(new \DateTime());
        }

        $em->persist($author);
        $em->persist($book);
        $em->flush();

        return $book->getId();
    }

    private function removeBookFixture(string $id): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->remove($em->getRepository(Book::class)->find($id));
        $em->flush();
    }

    private function removeBooksOfFormat(int $formatId): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        foreach ($em->getRepository(Book::class)->findBy(['format' => $formatId]) as $book) {
            $em->remove($book);
        }
        $em->flush();
    }

    private function removeFormat(int $formatId): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->remove($em->getRepository(Format::class)->find($formatId));
        $em->flush();
    }
}
