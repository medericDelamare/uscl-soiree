<?php

namespace App\Tests;

use App\Entity\Booking;
use App\Entity\Guest;
use App\Enum\Meal;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class BookingResendTicketTest extends KernelTestCase
{
    public function testResendsOnlyThePayerTicket(): void
    {
        self::bootKernel();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $booking = (new Booking())->setFirstName('Sandrine')->setLastName('Test')->setEmail('sandrine@example.com')->setPhone('0102030405');
        $booking->addGuest((new Guest())->setFirstName('A')->setLastName('B')->setChild(true)->setMeal(Meal::Lasagne)->setPrice(1300));
        $booking->markPaid('cheque', null);
        $em->persist($booking);
        $em->flush();

        $tester = new CommandTester((new Application(self::$kernel))->find('app:booking:resend-ticket'));
        self::assertSame(0, $tester->execute(['reference' => strtolower($booking->getReference())]));
        self::assertStringContainsString('sandrine@example.com', $tester->getDisplay());
        self::assertEmailCount(1);
        self::assertEmailAddressContains(self::getMailerMessage(), 'To', 'sandrine@example.com');

        self::assertSame(1, $tester->execute(['reference' => 'SOI-INCONNU']));
    }
}
