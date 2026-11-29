<?php

namespace App\Validator;

use App\Entity\Rank;
use App\Repository\RankRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class NoOverlappingRankValidator extends ConstraintValidator
{
    public function __construct(private readonly RankRepository $ranks)
    {
    }

    /**
     * Vérifie que le rang ne chevauche aucun autre rang.
     *
     * @param mixed $value rang validé
     * @param Constraint $constraint contrainte
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof NoOverlappingRank) {
            throw new UnexpectedTypeException($constraint, NoOverlappingRank::class);
        }
        if (!$value instanceof Rank || null === $value->getMinPoints() || null === $value->getMaxPoints()) {
            return;
        }

        foreach ($this->ranks->findAll() as $other) {
            if ($other === $value) {
                continue;
            }
            if ($value->getMinPoints() <= $other->getMaxPoints() && $other->getMinPoints() <= $value->getMaxPoints()) {
                $this->context->buildViolation($constraint->message)
                    ->setParameter('{{ rank }}', (string) $other->getName())
                    ->setParameter('{{ min }}', (string) $other->getMinPoints())
                    ->setParameter('{{ max }}', (string) $other->getMaxPoints())
                    ->atPath('minPoints')
                    ->addViolation();

                return;
            }
        }
    }
}
