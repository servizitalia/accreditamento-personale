<?php

namespace App\Command;

use App\Entity\Staff;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Crea un account staff con ruolo ROLE_ADMIN',
)]
class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Email dell\'amministratore')
            ->addArgument('password', InputArgument::REQUIRED, 'Password dell\'amministratore');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $email = (string) $input->getArgument('email');
        $password = (string) $input->getArgument('password');

        $existing = $this->em->getRepository(Staff::class)->findOneBy(['email' => $email]);
        if ($existing) {
            $existing->roles = ['ROLE_ADMIN'];
            $existing->password = $this->passwordHasher->hashPassword($existing, $password);
            $this->em->flush();
            $output->writeln("Account {$email} aggiornato a ROLE_ADMIN.");

            return Command::SUCCESS;
        }

        $staff = new Staff();
        $staff->email = $email;
        $staff->roles = ['ROLE_ADMIN'];
        $staff->password = $this->passwordHasher->hashPassword($staff, $password);

        $this->em->persist($staff);
        $this->em->flush();

        $output->writeln("Account admin {$email} creato.");

        return Command::SUCCESS;
    }
}








