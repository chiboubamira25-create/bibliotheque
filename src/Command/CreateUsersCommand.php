<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-users',
    description: 'Créer les comptes Agent et Étudiant'
)]
class CreateUsersCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $users = [
            [
                'email' => 'agent@bibliotheque.com',
                'password' => 'Agent123!',
                'role' => 'ROLE_AGENT'
            ],
            [
                'email' => 'etudiant@bibliotheque.com',
                'password' => 'Etudiant123!',
                'role' => 'ROLE_ETUDIANT'
            ]
        ];

        foreach ($users as $data) {
            $user = new User();

            $user->setEmail($data['email']);
            $user->setRoles([$data['role']]);

            $hashedPassword = $this->passwordHasher
                ->hashPassword($user, $data['password']);

            $user->setPassword($hashedPassword);

            $this->entityManager->persist($user);
        }

        $this->entityManager->flush();

        $output->writeln('Les deux comptes ont été créés !');

        return Command::SUCCESS;
    }
}