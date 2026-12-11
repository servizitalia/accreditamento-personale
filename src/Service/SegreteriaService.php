<?php

namespace App\Service;

use App\Entity\DocumentoPersona;
use App\Entity\DatiRiservati;
use App\Entity\PresaVisione;
use App\Entity\CambioStato;
use App\Entity\Collaboratore;
use App\Entity\Staff;
use App\Enum\StatoPersona;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

readonly class SegreteriaService
{
    public function __construct(
        private EntityManagerInterface $em,
        private DatiSensibiliCipher $cipher,
        #[Autowire('%kernel.project_dir%/var/uploads/collaboratori')]
        private string $collaboratoreFilesDir,
    ) {
    }

    /**
     * @return list<Collaboratore>
     */
    public function getCollaboratori(?string $statoFiltro = null): array
    {
        $criteria = ['deletedAt' => null];
        if (is_string($statoFiltro) && $statoFiltro !== '') {
            $statoEnum = StatoPersona::tryFrom($statoFiltro);
            if ($statoEnum !== null) {
                $criteria['stato'] = $statoEnum;
            }
        }

        return $this->em->getRepository(Collaboratore::class)->findBy($criteria, ['createdAt' => 'DESC']);
    }

    public function getCollaboratoreOrFail(int $id): Collaboratore
    {
        $collaboratore = $this->em->createQueryBuilder()
            ->select('c', 'dr', 'comp', 'doc')
            ->from(Collaboratore::class, 'c')
            ->leftJoin('c.datiRiservati', 'dr')
            ->leftJoin('c.competenzeCatalogo', 'comp')
            ->leftJoin('c.documenti', 'doc')
            ->where('c.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$collaboratore) {
            throw new NotFoundHttpException('Collaboratore non trovato.');
        }

        return $collaboratore;
    }

    public function getDatiRiservatiDecifrati(int $collaboratoreId): ?array
    {
        $dati = $this->getCollaboratoreOrFail($collaboratoreId)->datiRiservati;
        if ($dati === null) {
            return null;
        }

        return [
            'codiceFiscale' => $this->cipher->decrypt($dati->codiceFiscaleCifrato),
            'indirizzo' => $this->cipher->decrypt($dati->indirizzoCifrato),
            'iban' => $this->cipher->decrypt($dati->ibanCifrato),
            'dataNascita' => $dati->dataNascita,
            'inpsDichiarato' => $dati->inpsDichiarato,
            'inpsVerificato' => $dati->inpsVerificato,
            'inpsVerificatoIl' => $dati->inpsVerificatoIl,
            'inpsVerificatoDa' => $dati->inpsVerificatoDa,
        ];
    }

    /** @return list<PresaVisione> */
    public function getPreseVisione(int $collaboratoreId): array
    {
        return $this->em->createQueryBuilder()
            ->select('p', 'd')
            ->from(PresaVisione::class, 'p')
            ->innerJoin('p.documentoAziendale', 'd')
            ->where('p.collaboratore = :collaboratoreId')
            ->setParameter('collaboratoreId', $collaboratoreId)
            ->orderBy('p.visualizzatoIl', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<CambioStato> */
    public function getStoricoStati(int $collaboratoreId): array
    {
        return $this->em->createQueryBuilder()
            ->select('c', 's')
            ->from(CambioStato::class, 'c')
            ->leftJoin('c.staff', 's')
            ->where('c.collaboratore = :collaboratoreId')
            ->setParameter('collaboratoreId', $collaboratoreId)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function verificaInps(int $collaboratoreId, bool $verificato, Staff $staff): void
    {
        $dati = $this->getCollaboratoreOrFail($collaboratoreId)->datiRiservati;
        if ($dati === null) {
            throw new NotFoundHttpException('Dati riservati del collaboratore non trovati.');
        }

        $dati->inpsVerificato = $verificato;
        $dati->inpsVerificatoIl = new \DateTimeImmutable();
        $dati->inpsVerificatoDa = $staff;
        $this->em->flush();
    }

    public function cambiaStato(int $collaboratoreId, string $stato, Staff $staff, ?string $motivo = null): Collaboratore
    {
        if ($motivo !== null && strlen($motivo) > 500) {
            throw new BadRequestHttpException('Il motivo non può superare 500 caratteri.');
        }
        $collaboratore = $this->getCollaboratoreOrFail($collaboratoreId);
        $nuovoStato = StatoPersona::tryFrom($stato);

        if ($nuovoStato === null) {
            throw new BadRequestHttpException('Stato non valido.');
        }

        if ($collaboratore->stato !== $nuovoStato && !$collaboratore->stato->canTransitionTo($nuovoStato)) {
            throw new BadRequestHttpException('Transizione di stato non consentita.');
        }

        if ($collaboratore->stato !== $nuovoStato && $nuovoStato === StatoPersona::ACCREDITATO) {
            $this->verificaDocumentazionePerAccreditamento($collaboratore);
        }

        if ($collaboratore->stato !== $nuovoStato) {
            $cambio = new CambioStato();
            $cambio->collaboratore = $collaboratore;
            $cambio->staff = $staff;
            $cambio->attore = 'staff';
            $cambio->daStato = $collaboratore->stato->value;
            $cambio->aStato = $nuovoStato->value;
            $cambio->motivo = is_string($motivo) && trim($motivo) !== '' ? trim($motivo) : null;
            $this->em->persist($cambio);
            $collaboratore->stato = $nuovoStato;
            $collaboratore->updatedAt = new \DateTimeImmutable();
            $this->em->flush();
        }

        return $collaboratore;
    }

    private function verificaDocumentazionePerAccreditamento(Collaboratore $collaboratore): void
    {
        $documenti = $this->em->getRepository(DocumentoPersona::class)->findBy(['collaboratore' => $collaboratore]);
        $identita = array_values(array_filter(
            $documenti,
            static fn (DocumentoPersona $documento): bool => str_starts_with(strtolower($documento->tipo), 'documento di identit'),
        ));
        $problemi = [];

        if ($identita === []) {
            $problemi[] = 'Documento di identità mancante';
        } elseif (!array_filter($identita, static fn (DocumentoPersona $documento): bool => $documento->statoVerifica === 'approvato')) {
            $problemi[] = 'Documento di identità non approvato';
        }

        $oggi = new \DateTimeImmutable('today');
        foreach ($documenti as $documento) {
            $tipoIdentita = str_starts_with(strtolower($documento->tipo), 'documento di identit');
            if (!$tipoIdentita && $documento->statoVerifica !== 'approvato') {
                $problemi[] = sprintf('%s non approvato', $documento->tipo);
            }
            if ($documento->scadenza !== null && $documento->scadenza < $oggi) {
                $problemi[] = sprintf('%s scaduto', $documento->tipo);
            }
            if (!$this->fileDocumentoDisponibile($documento)) {
                $problemi[] = sprintf('File di %s mancante', $documento->tipo);
            }
        }

        if ($problemi !== []) {
            throw new BadRequestHttpException('Accreditamento non consentito: '.implode('; ', array_unique($problemi)).'.');
        }
    }

    private function fileDocumentoDisponibile(DocumentoPersona $documento): bool
    {
        $directory = realpath($this->collaboratoreFilesDir);
        $path = realpath($this->collaboratoreFilesDir.DIRECTORY_SEPARATOR.$documento->filePath);

        return $directory !== false
            && $path !== false
            && str_starts_with($path, $directory.DIRECTORY_SEPARATOR)
            && is_file($path)
            && is_readable($path);
    }

    public function verificaDocumento(int $documentoId, string $statoVerifica, Staff $staff, ?string $note = null): DocumentoPersona
    {
        $documento = $this->em->find(DocumentoPersona::class, $documentoId);
        if (!$documento) {
            throw new NotFoundHttpException('Documento non trovato.');
        }

        if (!in_array($statoVerifica, ['approvato', 'rifiutato', 'da_verificare'], true)) {
            throw new BadRequestHttpException('Stato di verifica non valido.');
        }
        if ($note !== null && strlen($note) > 5000) {
            throw new BadRequestHttpException('Le note non possono superare 5000 caratteri.');
        }

        $documento->statoVerifica = $statoVerifica;
        $documento->note = is_string($note) && trim($note) !== '' ? trim($note) : null;
        $documento->verificatoDa = $staff;
        $documento->verificatoIl = new \DateTimeImmutable();
        $this->em->flush();

        return $documento;
    }
}






