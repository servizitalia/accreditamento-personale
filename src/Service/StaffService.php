<?php

namespace App\Service;

use App\Entity\Staff;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

readonly class StaffService
{
    public const array RUOLI_DISPONIBILI = [
        'ROLE_SEGRETERIA' => 'Segreteria',
        'ROLE_ADMIN' => 'Amministratore',
    ];

    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $passwordHasher,
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * @return list<Staff>
     */
    public function getStaff(): array
    {
        return $this->em->getRepository(Staff::class)->findBy([], ['email' => 'ASC']);
    }

    public function crea(string $email, string $plainPassword, string $role): Staff
    {
        $email = trim(mb_strtolower($email));
        $emailViolations = $this->validator->validate($email, [new Assert\NotBlank(), new Assert\Email(), new Assert\Length(max: 180)]);
        if (count($emailViolations) > 0) {
            throw new BadRequestHttpException('Email non valida.');
        }

        $passwordViolations = $this->validator->validate($plainPassword, [new Assert\NotBlank(), new Assert\Length(min: 8, max: 255)]);
        if (count($passwordViolations) > 0) {
            throw new BadRequestHttpException('La password deve avere da 8 a 255 caratteri.');
        }

        if ($this->em->getRepository(Staff::class)->findOneBy(['email' => $email]) !== null) {
            throw new ConflictHttpException('An account already exists for this email.');
        }

        $staff = new Staff();
        $staff->email = $email;
        $staff->roles = [$this->validaRuolo($role)];
        $staff->password = $this->passwordHasher->hashPassword($staff, $plainPassword);

        $this->em->persist($staff);
        $this->em->flush();

        return $staff;
    }

    public function aggiornaRuolo(int $id, string $role): Staff
    {
        $staff = $this->em->find(Staff::class, $id);
        if ($staff === null) {
            throw new NotFoundHttpException('Account staff non trovato.');
        }

        $staff->roles = [$this->validaRuolo($role)];
        $this->em->flush();

        return $staff;
    }

    public function elimina(int $id, Staff $currentStaff): void
    {
        $staff = $this->em->find(Staff::class, $id);
        if ($staff === null) {
            throw new NotFoundHttpException('Account staff non trovato.');
        }

        if ($staff->id === $currentStaff->id) {
            throw new BadRequestHttpException('Non puoi eliminare il tuo stesso account.');
        }

        $this->em->remove($staff);
        $this->em->flush();
    }

    private function validaRuolo(string $role): string
    {
        if (!array_key_exists($role, self::RUOLI_DISPONIBILI)) {
            throw new BadRequestHttpException('Ruolo non valido.');
        }

        return $role;
    }
}








