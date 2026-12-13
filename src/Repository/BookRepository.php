<?php

namespace App\Repository;

use App\Entity\Book;
use App\Entity\Branch;
use App\Service\Search\Find;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Book|null find($id, $lockMode = null, $lockVersion = null)
 * @method Book|null findOneBy(array $criteria, array $orderBy = null)
 * @method Book[]    findAll()
 * @method Book[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, private readonly Find $find)
    {
        parent::__construct($registry, Book::class);
    }

    public function findDemanded(array $options, bool $isPublic = false): array
    {
        $fields = [
            'branch',
            'added',
            'title',
            'author',
            'genre',
            'price',
            'sold',
            'soldOn',
            'removed',
            'removedOn',
            'reserved',
            'reservedAt',
            'releaseYear',
            'recommendation',
            'format',
            'duplicate',
        ];
        if ($isPublic) {
            $branch = false;
            foreach ($options['filter'] as $filter) {
                if ('branch' === $filter['field']) {
                    $branch = $filter['value'];
                }
            }

            if ($branch) {
                $branchObj = $this->getEntityManager()->getRepository(Branch::class)->find($branch);
                if (null === $branchObj || !$branchObj->getPublic()) {
                    throw new \Exception('No valid branch chosen!');
                }
            }

            $publicBranches = $this->getEntityManager()->getRepository(Branch::class)->findBy(['public' => true]);
            if (empty($publicBranches)) {
                return ['books' => [], 'counter' => 0];
            }

            $fields = ['branch', 'added', 'genre'];
            $this->find->setForcedFilters([
                [
                    'field' => 'branch',
                    'operator' => 'in',
                    'value' => $publicBranches,
                ],
                [
                    'field' => 'sold',
                    'operator' => 'eq',
                    'value' => '0',
                ],
                [
                    'field' => 'removed',
                    'operator' => 'eq',
                    'value' => '0',
                ],
                [
                    'field' => 'reserved',
                    'operator' => 'eq',
                    'value' => '0',
                ],
            ]);
        }

        $this->find->setFields($fields);

        $result = $this->find->find($options);
        $counter = $this->find->count($options);

        if ($isPublic) {
            return [
                'books' => $this->getBook($result),
                'counter' => $counter,
            ];
        }

        return [
            'books' => $result,
            'counter' => $counter,
        ];
    }

    private function getBook(array $books): array
    {
        $processed = [];
        foreach ($books as $book) {
            $processed[] = [
                'id' => $book->getId(),
                'currency' => $book->getBranch()->getCurrency(),
                'title' => $book->getTitle(),
                'shortDescription' => $book->getShortDescription(),
                'authorFirstname' => $book->getAuthor()->getFirstname(),
                'authorSurname' => $book->getAuthor()->getSurname(),
                'genre' => $book->getGenre() ? $book->getGenre()->getName() : null,
                'price' => $book->getPrice(),
                'releaseYear' => $book->getReleaseYear(),
                'branchName' => $book->getBranch()->getName(),
                'branchOrdering' => $book->getBranch()->getOrdering(),
                'cond' => $book->getCond(),
                'format_name' => $book->getFormat() ? $book->getFormat()->getName() : null,
                'subtitle' => $book->getSubtitle()
            ];
        }

        return $processed;
    }
}
