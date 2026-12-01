<?php

namespace App\Command;

use App\Entity\Adherent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:reset-password')]
class ResetPasswordCommand
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function __invoke(InputInterface $input, OutputInterface $output): int
    {
        // Cibler l'adhérent 01 (Bibliothécaire)
        $adherent = $this->em->getRepository(Adherent::class)->findOneBy(['email' => 'adherent01@mediatheque.fr']);

        if (!$adherent) {
            $output->writeln('❌ Adhérent non trouvé.');
            return Command::FAILURE;
        }

        // Mettre à jour le mot de passe ET le rôle
        $adherent->setPassword($this->passwordHasher->hashPassword($adherent, 'password'));
        $adherent->setRoles(['ROLE_BIBLIOTHECAIRE']);
        $this->em->flush();

        $output->writeln('✅ Mot de passe et rôle mis à jour pour : ' . $adherent->getEmail());
        $output->writeln('   Mot de passe : password');
        $output->writeln('   Rôle : ROLE_BIBLIOTHECAIRE');
        
        return Command::SUCCESS;
    }
}