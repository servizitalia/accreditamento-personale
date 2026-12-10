<?php

namespace App\Service;

use App\Dto\CollaboratoreDto;
use App\Entity\Collaboratore;
use App\Entity\DocumentoPersona;
use App\Entity\DatiRiservati;
use App\Entity\Competenza;
use App\Entity\CambioStato;
use App\Enum\StatoPersona;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;


readonly class CollaboratoreService
{

    public function __construct(
        private EntityManagerInterface $em,
        // Outside public/: the files contain personal data.
        #[Autowire('%kernel.project_dir%/var/uploads/collaboratori')]
        private string $uploadDir,
        private DatiSensibiliCipher $cipher,
        private ValidatorInterface $validator,
    ) {
    }


    public function getDatiCollaboratore(Collaboratore $collaboratore): array
    {
        try {
            $collaboratore = $this->em->find(Collaboratore::class, $collaboratore->id);

            if (!$collaboratore) {
                throw new NotFoundHttpException('Collaboratore non esistente.');
            }

            return [
                'id' => $collaboratore->id,
                'nome' => $collaboratore->nome,
                'cognome' => $collaboratore->cognome,
                'telefono' => $collaboratore->telefono,
                'email' => $collaboratore->email,
                'competenze' => $collaboratore->competenzeCatalogo->map(static fn (Competenza $competenza): string => $competenza->nome)->toArray(),
                'esperienze' => $collaboratore->esperienze,
                'disponibilita' => $collaboratore->disponibilita,
                'stato' => $collaboratore->stato,
                'crmExternalId' => $collaboratore->crmExternalId,
                'createdAt' => $collaboratore->createdAt->format(\DateTimeInterface::ATOM),
                'updatedAt' => $collaboratore->updatedAt->format(\DateTimeInterface::ATOM),
            ];
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new \RuntimeException('Errore durante la lettura del collaboratore.', 0, $e);
        }
    }



    public function compilaCollaboratore(CollaboratoreDto $dto, Collaboratore $collaboratore, ?UploadedFile $foto = null, ?UploadedFile $cv = null): Collaboratore
    {

        try {

            $violazioni = $this->validator->validate($dto, null, ['Default', 'create']);
            if (count($violazioni) > 0) {
                throw new \Symfony\Component\HttpKernel\Exception\BadRequestHttpException($violazioni[0]->getMessage());
            }

            $codiceFiscale = strtoupper(preg_replace('/\s+/', '', trim($dto->codiceFiscale ?? '')));
            $codiceFiscale = $codiceFiscale !== '' ? $codiceFiscale : null;
            $codiceFiscaleIndice = $this->cipher->index($codiceFiscale);
            if ($codiceFiscaleIndice !== null) {
                $indiceEsistente = $this->em->getRepository(DatiRiservati::class)->findOneBy(['codiceFiscaleIndice' => $codiceFiscaleIndice]);
                if ($indiceEsistente !== null && $indiceEsistente->collaboratore->id !== $collaboratore->id) {
                    throw new ConflictHttpException('Il codice fiscale risulta già associato a un altro collaboratore.');
                }
            }

            $collaboratore->nome = trim($dto->nome ?? '');
            $collaboratore->cognome = trim($dto->cognome ?? '');
            $collaboratore->telefono = trim($dto->telefono ?? '');
            $collaboratore->email = trim($dto->email ?? '') ?: null;
            $collaboratore->esperienze = trim($dto->esperienze ?? '') ?: null;
            $collaboratore->disponibilita = trim($dto->disponibilita ?? '') ?: null;

            $riservati = $collaboratore->datiRiservati ?? new DatiRiservati();
            $riservati->collaboratore = $collaboratore;
            $riservati->codiceFiscaleCifrato = $this->cipher->encrypt($codiceFiscale);
            $riservati->codiceFiscaleIndice = $codiceFiscaleIndice;
            $riservati->dataNascita = $dto->dataNascita;
            $riservati->indirizzoCifrato = $this->cipher->encrypt(trim($dto->indirizzo ?? '') ?: null);
            $riservati->inpsDichiarato = $dto->inpsRegistrato;
            $collaboratore->datiRiservati = $riservati;

            $this->impostaCatalogo($collaboratore, $dto->competenze ?? [], Competenza::class, 'competenzeCatalogo');

            if ($foto !== null) {
                $this->aggiungiDocumento($collaboratore, 'foto', $foto);
            }
            if ($cv !== null) {
                $this->aggiungiDocumento($collaboratore, 'cv', $cv);
            }
            $statoDestinazione = match ($collaboratore->stato) {
                StatoPersona::NUOVO_CONTATTO => StatoPersona::REGISTRAZIONE_INVIATA,
                StatoPersona::DOCUMENTAZIONE_INCOMPLETA => StatoPersona::DA_VERIFICARE,
                default => $collaboratore->stato,
            };
            if ($collaboratore->stato !== $statoDestinazione) {
                $cambio = new CambioStato();
                $cambio->collaboratore = $collaboratore;
                $cambio->attore = 'collaboratore';
                $cambio->daStato = $collaboratore->stato->value;
                $cambio->aStato = $statoDestinazione->value;
                $this->em->persist($cambio);
                $collaboratore->stato = $statoDestinazione;
            }
            $collaboratore->updatedAt = new \DateTimeImmutable();


            $this->em->flush();

            return $collaboratore;

        } catch (\Throwable $e) {
            if ($e instanceof HttpExceptionInterface) {
                throw $e;
            }

            throw new \RuntimeException('Errore durante la compilazione del profilo collaboratore.', 0, $e);
        }
    }

    /**
     * @return string|null the absolute path of the file, or null when the collaborator has no such file
     */
    public function getFilePath(Collaboratore $collaboratore, string $tipo): ?string
    {
        $documento = $collaboratore->documenti->findFirst(static fn (int $key, DocumentoPersona $documento): bool => $documento->tipo === $tipo);
        $nome = $documento?->filePath;

        if (null === $nome || !is_file($this->uploadDir.'/'.$nome)) {
            return null;
        }

        return $this->uploadDir.'/'.$nome;
    }

    public function getDocumentoPath(DocumentoPersona $documento): ?string
    {
        $path = $this->uploadDir.'/'.$documento->filePath;

        return is_file($path) ? $path : null;
    }

    public function aggiungiDocumento(Collaboratore $collaboratore, string $tipo, UploadedFile $file): DocumentoPersona
    {
        $this->validaFile($file, $tipo);
        $hash = hash_file('sha256', $file->getPathname()) ?: '';
        $mimeType = $file->getMimeType() ?: 'application/octet-stream';
        $dimensioneByte = $file->getSize();
        $nome = $this->salvaFile($file);
        if ($nome === null) {
            throw new \RuntimeException('Il file non è stato salvato.');
        }

        $doc = new DocumentoPersona();
        $doc->collaboratore = $collaboratore;
        $doc->tipo = $tipo;
        $doc->filePath = $nome;
        $doc->hashSha256 = $hash;
        $doc->mimeType = $mimeType;
        $doc->dimensioneByte = $dimensioneByte;
        $doc->statoVerifica = 'da_verificare';
        $doc->caricatoIl = new \DateTimeImmutable();

        $this->em->persist($doc);
        $this->em->flush();

        return $doc;
    }

    /** @param list<UploadedFile> $files */
    public function validaAllegatiMultipli(array $files): void
    {
        if (count($files) > 10) {
            throw new \Symfony\Component\HttpKernel\Exception\BadRequestHttpException('È possibile caricare al massimo 10 allegati multipli.');
        }

        foreach ($files as $file) {
            $this->validaFile($file, 'attestato');
        }
    }

    public function validaUpload(UploadedFile $file, string $tipo): void
    {
        $this->validaFile($file, $tipo);
    }

    private function validaFile(UploadedFile $file, string $tipo): void
    {
        $vincoli = match ($tipo) {
            'foto' => [new Assert\Image(maxSize: '5M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp'])],
            'cv' => [new Assert\File(maxSize: '10M', extensions: ['pdf', 'doc', 'docx'])],
            default => [new Assert\File(maxSize: '10M', mimeTypes: ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])],
        };
        $errori = $this->validator->validate($file, $vincoli);
        if (count($errori) > 0) {
            throw new \Symfony\Component\HttpKernel\Exception\BadRequestHttpException($errori[0]->getMessage());
        }
    }

    public function aggiungiQualifica(
        Collaboratore $collaboratore,
        string $tipo,
        UploadedFile $file,
        ?\DateTimeImmutable $scadenza = null,
    ): DocumentoPersona {
        $allegato = $this->aggiungiDocumento($collaboratore, $tipo, $file);
        $allegato->scadenza = $scadenza;
        $allegato->rilasciataIl = null;
        $this->em->flush();

        return $allegato;
    }

    /** @param list<string> $nomi */
    private function impostaCatalogo(Collaboratore $collaboratore, array $nomi, string $classe, string $proprieta): void
    {
        $collezione = $collaboratore->{$proprieta};
        $collezione->clear();
        foreach (array_unique(array_map('trim', $nomi)) as $nome) {
            if ($nome === '') {
                continue;
            }
            $elemento = $this->em->getRepository($classe)->findOneBy(['nome' => $nome]);
            if ($elemento === null || !$elemento->attiva) {
                throw new \Symfony\Component\HttpKernel\Exception\BadRequestHttpException('Una competenza selezionata non è disponibile.');
            }
            $collezione->add($elemento);
        }
    }

    private function salvaFile(?UploadedFile $file): ?string
    {
        if (null === $file) {
            return null;
        }

        // The client name and extension are not trusted.
        $nome = bin2hex(random_bytes(16)).'.'.($file->guessExtension() ?? 'bin');
        $file->move($this->uploadDir, $nome);

        return $nome;
    }



}







