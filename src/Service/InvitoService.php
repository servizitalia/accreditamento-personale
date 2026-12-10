<?php

namespace App\Service;

use App\Dto\InvitoDto;
use App\Dto\CollaboratoreDto;
use App\Entity\Invito;
use App\Entity\Collaboratore;
use App\Entity\Staff;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\Service\DatiSensibiliCipher;

readonly class InvitoService
{
    public function __construct(
        private EntityManagerInterface $em,
        private ValidatorInterface $validator,
        private DatiSensibiliCipher $cipher,
    ) {
    }

    /**
     * @return array{invito: Invito, token: string}
     */
    public function crea(InvitoDto $dto, Staff $staff): array
    {
        try {
            $this->validaDto($dto, ['Default', 'create']);
            $collaboratore = $this->em->find(Collaboratore::class, $dto->collaboratoreId);
            if ($collaboratore === null || $collaboratore->deletedAt !== null) {
                throw new NotFoundHttpException('Collaboratore non trovato.');
            }

            if ($dto->scadeIl === null || $dto->scadeIl <= new \DateTimeImmutable()) {
                throw new BadRequestHttpException('La data di scadenza non può essere precedente alla data attuale.');
            }

            $token = bin2hex(random_bytes(32));

            $invito = new Invito();
            $invito->collaboratore = $collaboratore;
            $invito->creatoDaStaff = $staff;
            $invito->tokenHash = hash('sha256', $token);
            $invito->scadeIl = $dto->scadeIl;
            $invito->telefonoDestinatario = $collaboratore->telefono;

            $this->em->persist($invito);
            $this->em->flush();

            return ['invito' => $invito, 'token' => $token];
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new \RuntimeException('Errore durante la creazione dell\'invito.', 0, $e);
        }
    }

    public function valida(string $token): Invito
    {
        $invito = $this->findInvitoOrThrow($token);

        if ($invito->revocatoIl !== null) {
            throw new AccessDeniedHttpException('Invito revocato.');
        }
        if ($invito->completatoIl !== null) {
            throw new AccessDeniedHttpException('Invito già completato.');
        }
        if ($invito->scadeIl <= new \DateTimeImmutable()) {
            throw new AccessDeniedHttpException('Invito scaduto.');
        }

        return $invito;
    }

    public function segnaApertura(Invito $invito): void
    {
        if ($invito->apertoIl === null) {
            $invito->apertoIl = new \DateTimeImmutable();
            $this->em->flush();
        }
    }

    public function segnaCompletamento(Invito $invito): void
    {
        $invito->completatoIl = new \DateTimeImmutable();
        $invito->bozzaCifrata = null;
        $invito->bozzaAggiornataIl = null;
        $this->em->flush();
    }

    /** @param array<string, mixed> $bozza */
    public function salvaBozza(Invito $invito, array $bozza): void
    {
        $payload = json_encode($bozza, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $invito->bozzaCifrata = $this->cipher->encrypt($payload);
        $invito->bozzaAggiornataIl = new \DateTimeImmutable();
        $this->em->flush();
    }

    /** @return array<string, mixed> */
    public function leggiBozza(Invito $invito): array
    {
        if ($invito->bozzaCifrata === null) {
            return [];
        }

        $payload = $this->cipher->decrypt($invito->bozzaCifrata);
        $bozza = json_decode($payload ?? '', true);

        return is_array($bozza) ? $bozza : [];
    }

    public function revoca(int $id): void
    {
        $invito = $this->em->find(Invito::class, $id);
        if ($invito === null) {
            throw new NotFoundHttpException('Invito non esistente.');
        }
        if ($invito->completatoIl !== null) {
            throw new BadRequestHttpException('Un invito completato non può essere revocato.');
        }

        $invito->revocatoIl = new \DateTimeImmutable();
        $this->em->flush();
    }

    public function aggiorna(string $token, InvitoDto $dto): Invito
    {
        try {
            $this->validaDto($dto, ['Default']);
            $invito = $this->findInvitoOrThrow($token);

            if ($invito->revocatoIl !== null || $invito->completatoIl !== null) {
                throw new AccessDeniedHttpException('Questo invito non è più modificabile.');
            }

            if ($dto->scadeIl !== null) {
                if ($dto->scadeIl <= new \DateTimeImmutable()) {
                    throw new BadRequestHttpException('La data di scadenza non può essere precedente alla data attuale.');
                }

                $invito->scadeIl = $dto->scadeIl;
            } else {
                throw new BadRequestHttpException('La data di scadenza è obbligatoria.');
            }

            $this->em->flush();

            return $invito;
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new \RuntimeException('Errore durante l\'aggiornamento dell\'invito.', 0, $e);
        }
    }

    public function delete(string $token): void
    {
        try {
            $invito = $this->findInvitoOrThrow($token);
            if ($invito->completatoIl !== null) {
                throw new BadRequestHttpException('Un invito completato non può essere revocato.');
            }
            $invito->revocatoIl = new \DateTimeImmutable();
            $this->em->flush();
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new \RuntimeException('Errore durante l\'eliminazione dell\'invito.', 0, $e);
        }
    }

    private function findInvitoOrThrow(string $token): Invito
    {
        $invito = $this->em->getRepository(Invito::class)->findOneBy([
            'tokenHash' => hash('sha256', $token),
        ]);

        if ($invito === null) {
            throw new NotFoundHttpException('Invito non esistente.');
        }

        return $invito;
    }

    public function formatWhatsAppPhone(string $telefono): string
    {
        $digits = preg_replace('/\D+/', '', $telefono) ?? '';
        if ($digits !== '' && strlen($digits) <= 10 && !str_starts_with($digits, '39')) {
            return '39' . $digits;
        }

        return $digits;
    }

    /**
     * @return array{invito: Invito, token: string}
     */
    public function creaConNuovoContatto(
        string $nome,
        string $cognome,
        string $telefono,
        Staff $staff,
        \DateTimeImmutable $scadeIl,
    ): array {
        $contatto = new CollaboratoreDto(nome: trim($nome), cognome: trim($cognome), telefono: trim($telefono));
        $this->validaCollaboratore($contatto);
        if ($scadeIl <= new \DateTimeImmutable()) {
            throw new BadRequestHttpException('La data di scadenza deve essere futura.');
        }

        $collaboratore = new Collaboratore();
        $collaboratore->nome = $contatto->nome;
        $collaboratore->cognome = $contatto->cognome;
        $collaboratore->telefono = $contatto->telefono;

        $token = bin2hex(random_bytes(32));

        $invito = new Invito();
        $invito->collaboratore = $collaboratore;
        $invito->creatoDaStaff = $staff;
        $invito->tokenHash = hash('sha256', $token);
        $invito->scadeIl = $scadeIl;
        $invito->telefonoDestinatario = $collaboratore->telefono;

        $this->em->persist($collaboratore);
        $this->em->persist($invito);
        $this->em->flush();

        return ['invito' => $invito, 'token' => $token];
    }

    private function validaDto(InvitoDto $dto, array $groups): void
    {
        $violazioni = $this->validator->validate($dto, null, $groups);
        if (count($violazioni) > 0) {
            throw new BadRequestHttpException($violazioni[0]->getMessage());
        }
    }

    private function validaCollaboratore(CollaboratoreDto $dto): void
    {
        $violazioni = $this->validator->validate($dto, null, ['Default', 'create']);
        if (count($violazioni) > 0) {
            throw new BadRequestHttpException($violazioni[0]->getMessage());
        }
    }
}






