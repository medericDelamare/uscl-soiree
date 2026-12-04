<?php

namespace App\Command;

use App\Repository\BookingRepository;
use App\Service\BookingMailer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:booking:resend-ticket', description: 'Renvoie le billet (mail de confirmation) au payeur d\'une réservation payée, sans notifier le club')]
final class BookingResendTicketCommand extends Command
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly BookingMailer $mailer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('reference', InputArgument::REQUIRED, 'Référence de la réservation (ex. SOI-13E1D4)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $booking = $this->bookings->findOneBy(['reference' => strtoupper(trim($input->getArgument('reference')))]);
        if (null === $booking) {
            $io->error('Réservation introuvable.');

            return Command::FAILURE;
        }
        if (!$booking->isPaid()) {
            $io->error(sprintf('La réservation %s n\'est pas payée : pas de billet à envoyer.', $booking->getReference()));

            return Command::FAILURE;
        }
        if ('' === $booking->getEmail()) {
            $io->error(sprintf('La réservation %s n\'a pas d\'adresse e-mail.', $booking->getReference()));

            return Command::FAILURE;
        }
        if (!$this->mailer->sendTicket($booking)) {
            $io->error('L\'envoi a échoué (voir les logs).');

            return Command::FAILURE;
        }
        $io->success(sprintf('Billet de %s (%d place(s), %s €) renvoyé à %s.', $booking->getReference(), $booking->getGuests()->count(), number_format($booking->getTotal() / 100, 2, ',', ' '), $booking->getEmail()));

        return Command::SUCCESS;
    }
}
