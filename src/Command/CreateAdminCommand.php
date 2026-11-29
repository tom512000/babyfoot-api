<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:admin:create', description: 'Crée un compte administrateur (ou change son mot de passe avec --reset).')]
final class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('username', InputArgument::REQUIRED, 'Identifiant de connexion')
            ->addOption('password', 'p', InputOption::VALUE_REQUIRED, 'Mot de passe (demandé de façon masquée si absent)')
            ->addOption('reset', null, InputOption::VALUE_NONE, 'Remplace le mot de passe d\'un admin existant');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $username = trim((string) $input->getArgument('username'));

        $user = $this->users->findOneBy(['username' => $username]);
        if (null !== $user && !$input->getOption('reset')) {
            $io->error(\sprintf('L\'admin « %s » existe déjà (utilisez --reset pour changer son mot de passe).', $username));

            return Command::FAILURE;
        }

        $password = $input->getOption('password') ?? $io->askHidden('Mot de passe (12 caractères minimum)');
        if (!\is_string($password) || mb_strlen($password) < 12) {
            $io->error('Le mot de passe doit contenir au moins 12 caractères.');

            return Command::FAILURE;
        }

        $user ??= new User($username);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->em->persist($user);
        $this->em->flush();

        $io->success(\sprintf('Admin « %s » prêt. Connexion : POST /api/auth/login {"username", "password"}.', $username));

        return Command::SUCCESS;
    }
}
