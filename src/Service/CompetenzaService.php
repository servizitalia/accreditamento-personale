<?php

namespace App\Service;

use App\Dto\CompetenzaDto;
use App\Entity\Competenza;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

readonly class CompetenzaService
{
    public function __construct(
        private EntityManagerInterface $em,
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * @return list<CompetenzaDto>
     */
    public function getCompetenze(): array
    {
        $competenze = $this->em->getRepository(Competenza::class)->findBy([], ['nome' => 'ASC']);

        return array_map(
            static fn (Competenza $competenza): CompetenzaDto => new CompetenzaDto(
                competenzaId: $competenza->id,
                nome: $competenza->nome,
                attiva: $competenza->attiva,
            ),
            $competenze,
        );
    }

    /**
     * @return list<Competenza>
     */
    public function getCompetenzeAttive(): array
    {
        return $this->em->getRepository(Competenza::class)->findBy(['attiva' => true], ['nome' => 'ASC']);
    }

    public function create(CompetenzaDto $dto): Competenza
    {
        $this->validaDto($dto, ['Default', 'create']);
        $nome = trim($dto->nome ?? '');
        $esistente = $this->em->getRepository(Competenza::class)->findOneBy(['nome' => $nome]);

        if ($esistente) {
            throw new ConflictHttpException('Competenza già esistente.');
        }

        $newCompetenza = new Competenza();
        $newCompetenza->nome = $nome;
        $newCompetenza->attiva = $dto->attiva ?? true;

        $this->em->persist($newCompetenza);
        $this->em->flush();

        return $newCompetenza;
    }

    public function aggiorna(CompetenzaDto $dto): Competenza
    {
        $this->validaDto($dto, ['Default']);
        try {
            $competenza = $this->em->find(Competenza::class, $dto->competenzaId);

            if (!$competenza) {
                throw new NotFoundHttpException('Competenza non trovata.');
            }

            if ($dto->nome !== null) {
                $nome = trim($dto->nome);
                $duplicata = $this->em->getRepository(Competenza::class)->findOneBy(['nome' => $nome]);
                if ($duplicata !== null && $duplicata->id !== $competenza->id) {
                    throw new ConflictHttpException('Competenza già esistente.');
                }
                $competenza->nome = $nome;
            }
            if ($dto->attiva !== null) {
                $competenza->attiva = $dto->attiva;
            }

            $this->em->flush();

            return $competenza;
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new \RuntimeException('Errore durante l\'aggiornamento della competenza.', 0, $e);
        }
    }

    public function delete(int $id): void
    {
        try {
            $competenza = $this->em->find(Competenza::class, $id);

            if (!$competenza) {
                throw new NotFoundHttpException('Competenza non trovata.');
            }

            $this->em->remove($competenza);
            $this->em->flush();
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new \RuntimeException('Errore durante l\'eliminazione della competenza.', 0, $e);
        }
    }

    private function validaDto(CompetenzaDto $dto, array $groups): void
    {
        $violazioni = $this->validator->validate($dto, null, $groups);
        if (count($violazioni) > 0) {
            throw new BadRequestHttpException($violazioni[0]->getMessage());
        }
    }
}






