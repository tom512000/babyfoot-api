<?php

namespace App\Command;

use App\Entity\AccessCode;
use App\Entity\GameMatchMode;
use App\Entity\Rank;
use App\Entity\User;
use App\Install\DefaultData;
use App\Security\AccessCodeHasher;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(name: 'app:setup', description: 'Initialise une installation : modes, rangs, premier admin et premier code d\'accès.')]
final class SetupCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly DefaultData $defaults,
        private readonly ValidatorInterface $validator,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly AccessCodeHasher $codeHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('admin', null, InputOption::VALUE_REQUIRED, 'Identifiant du premier admin', 'admin')
            ->addOption('admin-password', null, InputOption::VALUE_REQUIRED, 'Mot de passe du premier admin (généré si absent en mode non interactif)')
            ->addOption('access-code', null, InputOption::VALUE_REQUIRED, 'Premier code d\'accès membre (généré si absent)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Installation du Babyfoot');

        $created = $this->createMissing(GameMatchMode::class, $this->defaults->modes(), $io)
            + $this->createMissing(Rank::class, $this->defaults->ranks(), $io);

        $summary = [];
        if (0 === $this->em->getRepository(User::class)->count([])) {
            $summary[] = $this->createAdmin($input, $io);
        }
        if (0 === $this->em->getRepository(AccessCode::class)->count([])) {
            $summary[] = $this->createAccessCode($input);
        }

        $this->em->flush();

        $io->success(\sprintf('%d mode(s) / rang(s) créé(s).', $created));
        if ([] !== $summary) {
            $io->warning(['À noter maintenant, ces valeurs ne seront plus affichées :', ...$summary]);
        }

        return Command::SUCCESS;
    }

    /**
     * Crée les entités dont le nom n'existe pas encore.
     *
     * @param class-string<GameMatchMode|Rank> $class classe
     * @param list<GameMatchMode|Rank> $entities entités à créer
     * @param SymfonyStyle $io sortie
     * @return int nombre d'entités créées
     */
    private function createMissing(string $class, array $entities, SymfonyStyle $io): int
    {
        $repository = $this->em->getRepository($class);
        $created = 0;

        foreach ($entities as $entity) {
            if (null !== $repository->findOneBy(['name' => $entity->getName()])) {
                continue;
            }
            $violations = $this->validator->validate($entity);
            if (\count($violations) > 0) {
                $io->error(\sprintf('« %s » ignoré : %s', $entity->getName(), $violations[0]->getMessage()));
                continue;
            }
            $this->em->persist($entity);
            $this->em->flush();
            ++$created;
        }

        return $created;
    }

    /**
     * Crée le premier admin.
     *
     * @param InputInterface $input options
     * @param SymfonyStyle $io sortie
     * @return string ligne de récapitulatif
     */
    private function createAdmin(InputInterface $input, SymfonyStyle $io): string
    {
        $username = (string) $input->getOption('admin');
        $password = $input->getOption('admin-password');

        if (null === $password && $input->isInteractive()) {
            $password = $io->askHidden(\sprintf('Mot de passe de l\'admin « %s » (vide = généré)', $username)) ?: null;
        }
        $generated = null === $password;
        $password ??= bin2hex(random_bytes(8));
        if (mb_strlen($password) < 12) {
            throw new InvalidArgumentException('Le mot de passe admin doit contenir au moins 12 caractères.');
        }

        $user = new User($username);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->em->persist($user);

        return \sprintf('Admin : %s / %s', $username, $generated ? $password : '(mot de passe saisi)');
    }

    /**
     * Crée le premier code d'accès.
     *
     * @param InputInterface $input options
     * @return string ligne de récapitulatif
     */
    private function createAccessCode(InputInterface $input): string
    {
        $plain = $input->getOption('access-code') ?? $this->codeHasher->generate();

        $this->em->persist((new AccessCode())->setLabel('Code principal')->setCodeHash($this->codeHasher->hash($plain)));

        return 'Code d\'accès membre : '.$plain;
    }
}
