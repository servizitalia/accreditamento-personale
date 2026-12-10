<?php

namespace App\Service;

use App\Dto\PresaVisioneDto;
use App\Entity\DocumentoAziendale;
use App\Entity\Collaboratore;
use App\Entity\PresaVisione;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

readonly class PresaVisioneService
{
    public function __construct(
        private EntityManagerInterface $em,
        #[Autowire('%kernel.project_dir%/var/storage/documenti_aziendali')]
        private string $documentiDir,
    ) {
    }

    public function getCollaboratoreOrFail(int $collaboratoreId): Collaboratore
    {
        $collaboratore = $this->em->find(Collaboratore::class, $collaboratoreId);
        if (!$collaboratore) {
            throw new NotFoundHttpException('Collaboratore non trovato.');
        }

        return $collaboratore;
    }

    /** @return list<DocumentoAziendale> */
    public function getDocumentiAziendali(): array
    {
        return $this->em->getRepository(DocumentoAziendale::class)->findBy(['corrente' => true]);
    }

    public function registraPresaVisione(PresaVisioneDto $dto): void
    {
        $collaboratore = $this->getCollaboratoreOrFail($dto->collaboratoreId);
        $this->validaDocumentiSelezionati($collaboratore, $dto->documentiIds);
        $documenti = $this->getDocumentiAziendali();
        $richiesti = array_map(static fn (DocumentoAziendale $documento): int => $documento->id, $documenti);
        $selezionati = array_values(array_unique($dto->documentiIds));
        sort($richiesti);
        sort($selezionati);
        if ($richiesti !== $selezionati) {
            throw new BadRequestHttpException('È necessario confermare tutti i documenti correnti.');
        }
        $now = new \DateTimeImmutable();

        foreach ($documenti as $doc) {
            $presaVisione = $this->em->getRepository(PresaVisione::class)->findOneBy(
                ['collaboratore' => $collaboratore, 'documentoAziendale' => $doc],
                ['visualizzatoIl' => 'DESC', 'id' => 'DESC'],
            );
            if ($presaVisione === null) {
                $presaVisione = new PresaVisione();
                $presaVisione->collaboratore = $collaboratore;
                $presaVisione->documentoAziendale = $doc;
                $presaVisione->hashSha256AlMomento = $doc->hashSha256;
                $this->em->persist($presaVisione);
            }

            $presaVisione->accettatoIl = $now;
            $presaVisione->ip = $dto->ip;
            $presaVisione->userAgent = substr($dto->userAgent, 0, 255);
        }

        $this->em->flush();
    }

    /** @param list<int> $documentiIds */
    public function validaDocumentiSelezionati(Collaboratore $collaboratore, array $documentiIds): void
    {
        $documenti = $this->getDocumentiAziendali();
        $richiesti = array_map(static fn (DocumentoAziendale $documento): int => $documento->id, $documenti);
        $selezionati = array_values(array_unique($documentiIds));
        sort($richiesti);
        sort($selezionati);
        if ($richiesti !== $selezionati) {
            throw new BadRequestHttpException('Selezione non valida: confermare tutti i documenti correnti.');
        }
    }

    public function registraVisualizzazione(Collaboratore $collaboratore, int $documentoId, string $ip, string $userAgent, string $hashServito): void
    {
        $documento = $this->em->find(DocumentoAziendale::class, $documentoId);
        if ($documento === null || !$documento->corrente) {
            throw new NotFoundHttpException('Documento corrente non trovato.');
        }

        $presaVisione = new PresaVisione();
        $presaVisione->collaboratore = $collaboratore;
        $presaVisione->documentoAziendale = $documento;
        $presaVisione->visualizzatoIl = new \DateTimeImmutable();
        $presaVisione->hashSha256AlMomento = $hashServito;
        $presaVisione->ip = $ip;
        $presaVisione->userAgent = substr($userAgent, 0, 255);
        $this->em->persist($presaVisione);
        $this->em->flush();
    }

    public function getDocumentoPdfContent(int $documentoId): string
    {
        $doc = $this->em->find(DocumentoAziendale::class, $documentoId);
        if (!$doc) {
            throw new NotFoundHttpException('Documento non trovato.');
        }

        $baseDir = realpath($this->documentiDir);
        $path = realpath($this->documentiDir.DIRECTORY_SEPARATOR.ltrim($doc->filePath, '/\\\\'));
        if ($baseDir === false || $path === false || !str_starts_with($path, $baseDir.DIRECTORY_SEPARATOR) || !is_file($path) || !is_readable($path)) {
            throw new NotFoundHttpException('File PDF non trovato.');
        }

        $content = file_get_contents($path);
        if ($content === false || !str_starts_with($content, '%PDF-')) {
            throw new NotFoundHttpException('File PDF non valido o non disponibile.');
        }

        return $content;
    }
}

