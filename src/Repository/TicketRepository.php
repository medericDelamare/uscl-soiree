<?php

namespace App\Repository;

use App\Entity\Booking;
use App\Entity\Ticket;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Ticket> */
class TicketRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ticket::class);
    }

    public function findOneByToken(string $token): ?Ticket
    {
        return $this->findOneBy(['token' => $token]);
    }

    public function findOneByNumber(int $number): ?Ticket
    {
        return $this->findOneBy(['number' => $number]);
    }

    /** Numéros de cartons déjà créés. @return list<int> */
    public function existingNumbers(): array
    {
        return array_map('intval', array_column($this->createQueryBuilder('t')->select('t.number')->getQuery()->getScalarResult(), 'number'));
    }

    /** Numéro du carton de chaque convive qui en a un. @return array<int, int> id du convive => numéro */
    public function numbersByGuest(): array
    {
        $rows = $this->createQueryBuilder('t')->select('IDENTITY(t.guest) AS guest, t.number')->where('t.guest IS NOT NULL')->getQuery()->getScalarResult();

        return array_combine(array_map('intval', array_column($rows, 'guest')), array_map('intval', array_column($rows, 'number')));
    }

    /** Numéros des cartons encore libres (non attribués), dans l'ordre. @return list<int> */
    public function freeNumbers(): array
    {
        return array_map('intval', array_column($this->createQueryBuilder('t')->select('t.number')->where('t.guest IS NULL')->orderBy('t.number')->getQuery()->getScalarResult(), 'number'));
    }

    /** Prochain carton à remettre : le premier libre après le dernier attribué (sinon le premier libre). */
    public function nextFreeNumber(): ?int
    {
        $free = $this->freeNumbers();
        $last = (int) $this->createQueryBuilder('t')->select('MAX(t.number)')->where('t.guest IS NOT NULL')->getQuery()->getSingleScalarResult();
        foreach ($free as $number) {
            if ($number > $last) {
                return $number;
            }
        }

        return $free[0] ?? null;
    }

    /** Libère les cartons d'une réservation (annulée) : ils peuvent être remis à quelqu'un d'autre. */
    public function releaseForBooking(Booking $booking): int
    {
        return $this->getEntityManager()->createQuery(
            'UPDATE App\Entity\Ticket t SET t.guest = NULL, t.activatedAt = NULL WHERE t.guest IN (SELECT g.id FROM App\Entity\Guest g WHERE g.booking = :b)'
        )->setParameter('b', $booking)->execute();
    }
}
