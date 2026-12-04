<?php

namespace App\Service;

use App\Entity\Booking;
use App\Entity\Guest;
use App\Repository\TicketRepository;
use Doctrine\ORM\EntityManagerInterface;

/** Relie les cartons numérotés remis aux convives d'une réservation saisie à la main. */
final class CardAssigner
{
    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /** @return list<string> messages d'erreur (vide si tout est bon) */
    public function check(Booking $booking): array
    {
        return array_values($this->checkGuests($booking->getGuests()));
    }

    /**
     * Même contrôle, convive par convive (pour afficher l'erreur sous le bon champ).
     *
     * @param iterable<array-key, Guest> $guests
     *
     * @return array<array-key, string> message d'erreur indexé comme $guests
     */
    public function checkGuests(iterable $guests): array
    {
        $errors = [];
        $seen = [];
        foreach ($guests as $key => $guest) {
            $number = $guest->getCardNumber();
            if (null === $number) {
                continue;
            }
            if (isset($seen[$number])) {
                $errors[$key] = sprintf('Le carton n° %d est saisi deux fois.', $number);
                continue;
            }
            $seen[$number] = true;
            $ticket = $this->tickets->findOneByNumber($number);
            if (null === $ticket) {
                $errors[$key] = sprintf('Le carton n° %d n\'existe pas.', $number);
            } elseif ($ticket->isActive()) {
                $errors[$key] = sprintf('Le carton n° %d est déjà attribué à une autre personne.', $number);
            }
        }

        return $errors;
    }

    /** À appeler une fois la réservation enregistrée (les convives ont leur identifiant). */
    public function assign(Booking $booking): int
    {
        $count = 0;
        foreach ($booking->getGuests() as $guest) {
            $number = $guest->getCardNumber();
            if (null === $number) {
                continue;
            }
            $ticket = $this->tickets->findOneByNumber($number);
            if (null !== $ticket && !$ticket->isActive()) {
                $ticket->attachTo($guest);
                ++$count;
            }
        }
        $this->em->flush();

        return $count;
    }

    public function release(Booking $booking): void
    {
        $this->tickets->releaseForBooking($booking);
    }
}
