<?php

namespace App\Command;

use App\Entity\AccessCode;
use App\Repository\AccessCodeRepository;
use App\Security\AccessCodeHasher;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:access-code:create', description: 'Crée un code d\'accès membre et l\'affiche (une seule fois).')]
final class CreateAccessCodeCommand extends Command
{
    public function __construct(
        private readonly AccessCodeHasher $hasher,
        private readonly AccessCodeRepository $accessCodes,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('label', InputArgument::REQUIRED, 'Libellé, ex. « Bureau Paris »')
            ->addOption('code', null, InputOption::VALUE_REQUIRED, 'Code choisi (généré aléatoirement si absent)')
            ->addOption('expires', null, InputOption::VALUE_REQUIRED, 'Date d\'expiration, ex. « 2027-01-01 » ou « +6 months »');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $plain = $input->getOption('code') ?? $this->hasher->generate();

        if (mb_strlen($this->hasher->normalize($plain)) < 6) {
            $io->error('Le code doit contenir au moins 6 caractères.');

            return Command::FAILURE;
        }
        $hash = $this->hasher->hash($plain);
        if (null !== $this->accessCodes->findOneBy(['codeHash' => $hash])) {
            $io->error('Ce code est déjà utilisé.');

            return Command::FAILURE;
        }

        $code = (new AccessCode())->setLabel((string) $input->getArgument('label'))->setCodeHash($hash);
        if (null !== $input->getOption('expires')) {
            try {
                $code->setExpiresAt(new DateTime($input->getOption('expires')));
            } catch (Exception) {
                $io->error('Date d\'expiration invalide.');

                return Command::FAILURE;
            }
        }

        $this->em->persist($code);
        $this->em->flush();

        $io->success(\sprintf('Code « %s » créé : %s', $code->getLabel(), $plain));
        $io->note('Notez-le maintenant : il n\'est stocké que sous forme d\'empreinte et ne pourra plus être affiché.');

        return Command::SUCCESS;
    }
}
