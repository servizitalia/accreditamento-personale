<?php

namespace App\Controller;

use App\Dto\CollaboratoreDto;
use App\Dto\PresaVisioneDto;
use App\Enum\StatoPersona;
use App\Service\CompetenzaService;
use App\Service\InvitoService;
use App\Service\CollaboratoreService;
use App\Service\PresaVisioneService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Attribute\MapUploadedFile;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

class CollaboratoreController extends AbstractController
{
    #[Route('/collaboratore/compila', name: 'app_collaboratore_compila', methods: ['GET'])]
    public function compilaFormCollaboratore(
        Request $request,
        InvitoService $invitoService,
        CompetenzaService $competenzaService,
        PresaVisioneService $presaVisioneService,
    ): Response {
        $token = $request->query->get('token', '');
        if (!is_string($token)) {
            throw new BadRequestHttpException('Token invito non valido.');
        }
        $invito = $invitoService->valida($token);
        $invitoService->segnaApertura($invito);
        $this->verificaStatoCompilabile($invito->collaboratore->stato);

        $bozza = $invitoService->leggiBozza($invito);

        return $this->render('collaboratore/compila.html.twig', [
            'token' => $token,
            'collaboratore' => $invito->collaboratore,
            'competenze' => $competenzaService->getCompetenzeAttive(),
            'documentiAziendali' => $presaVisioneService->getDocumentiAziendali(),
            'bozza' => $bozza,
            'bozzaAggiornataIl' => $invito->bozzaAggiornataIl,
        ]);
    }

    #[Route('/collaboratore/bozza', name: 'app_collaboratore_salva_bozza', methods: ['POST'])]
    public function salvaBozza(Request $request, InvitoService $invitoService): Response
    {
        $token = $request->request->get('token', '');
        if (!is_string($token)) {
            throw new BadRequestHttpException('Token invito non valido.');
        }

        $invito = $invitoService->valida($token);
        $this->verificaStatoCompilabile($invito->collaboratore->stato);
        $campi = ['nome', 'cognome', 'codiceFiscale', 'dataNascita', 'indirizzo', 'telefono', 'email', 'esperienze', 'disponibilita'];
        $bozza = [];
        foreach ($campi as $campo) {
            $valore = $request->request->get($campo);
            if (is_string($valore)) {
                $bozza[$campo] = mb_substr($valore, 0, $campo === 'esperienze' ? 10000 : 512);
            }
        }
        foreach (['competenze', 'documenti'] as $campo) {
            $valori = $request->request->all($campo);
            $bozza[$campo] = array_values(array_filter($valori, 'is_string'));
        }
        $bozza['inpsRegistrato'] = $request->request->get('inpsRegistrato') === '1';

        $invitoService->salvaBozza($invito, $bozza);

        return $this->json(['salvata' => true, 'aggiornataIl' => $invito->bozzaAggiornataIl?->format(\DateTimeInterface::ATOM)]);
    }

    #[Route('/collaboratore/compila', name: 'app_collaboratore_invia', methods: ['POST'])]
    public function compilaCollaboratore(
        Request $request,
        InvitoService $invitoService,
        #[MapRequestPayload(validationGroups: ['Default', 'compila'])] CollaboratoreDto $dto,
        CollaboratoreService $collaboratoreService,
        PresaVisioneService $presaVisioneService,
        #[MapUploadedFile] ?UploadedFile $foto = null,
        #[MapUploadedFile] ?UploadedFile $cv = null,
    ): Response {
        $token = $request->request->get('token');
        if (!is_string($token)) {
            throw new BadRequestHttpException('Token invito non valido.');
        }

        try {
            $invito = $invitoService->valida($token);
            $this->verificaStatoCompilabile($invito->collaboratore->stato);

            $isIntegrazione = $invito->collaboratore->stato === StatoPersona::DOCUMENTAZIONE_INCOMPLETA;
            $documentoIdentita = $this->optionalUploadedFile($request->files->get('documentoIdentita'), 'documentoIdentita');
            if ($documentoIdentita === null && !$isIntegrazione) {
                throw new BadRequestHttpException('Il documento di identità è obbligatorio.');
            }
            if ($foto === null && !$isIntegrazione) {
                throw new BadRequestHttpException('La foto è obbligatoria.');
            }
            if ($cv === null && trim((string) $dto->esperienze) === '') {
                throw new BadRequestHttpException('Inserisci le tue esperienze lavorative oppure carica il CV.');
            }
            $formazioneFiles = $this->multipleUploadedFiles($request->files->all('formazioneSicurezza'), 'formazioneSicurezza');
            $altriFiles = $this->multipleUploadedFiles($request->files->all('altriAttestati'), 'altriAttestati');
            $attestatiSingoli = [];
            foreach (['attestatoHaccp', 'primoSoccorso', 'antincendio', 'blsd'] as $field) {
                $file = $this->optionalUploadedFile($request->files->get($field), $field);
                if ($file !== null) {
                    $attestatiSingoli[] = $file;
                }
            }
            $allegatiMultipli = [...$formazioneFiles, ...$altriFiles];
            if (count($allegatiMultipli) + count($attestatiSingoli) > 10) {
                throw new BadRequestHttpException('È possibile caricare al massimo 10 allegati multipli.');
            }
            foreach ([$documentoIdentita, ...$allegatiMultipli, ...$attestatiSingoli] as $file) {
                if ($file instanceof UploadedFile) {
                    $collaboratoreService->validaUpload($file, 'attestato');
                }
            }
            if ($foto !== null) $collaboratoreService->validaUpload($foto, 'foto');
            if ($cv !== null) $collaboratoreService->validaUpload($cv, 'cv');

            $scadenze = $request->request->all('scadenze');
            foreach ($scadenze as $scadenza) {
                $this->parseDate($scadenza);
            }
            $scadenzaAltriAttestati = $this->parseDate($request->request->get('scadenzaAltriAttestati'));
            $documentiIds = $this->parseDocumentIds($request->request->all('documenti'));
            $presaVisioneService->validaDocumentiSelezionati($invito->collaboratore, $documentiIds);

            $collaboratoreService->compilaCollaboratore($dto, $invito->collaboratore, $foto, $cv);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->redirectToRoute('app_collaboratore_compila', ['token' => $token]);
        }

        if ($documentoIdentita instanceof UploadedFile) {
            $collaboratoreService->aggiungiDocumento($invito->collaboratore, 'Documento di identità', $documentoIdentita);
        }

        $attestatiTipi = [
            'attestatoHaccp' => 'Attestato HACCP',
            'primoSoccorso' => 'Primo soccorso',
            'antincendio' => 'Antincendio',
            'blsd' => 'BLSD',
        ];
        foreach ($attestatiTipi as $field => $tipo) {
            $file = $request->files->get($field);
            if ($file instanceof UploadedFile) {
                $collaboratoreService->aggiungiQualifica($invito->collaboratore, $tipo, $file, $this->parseDate($scadenze[$field] ?? null));
            }
        }

        foreach ($formazioneFiles as $file) {
            if ($file instanceof UploadedFile) {
                $collaboratoreService->aggiungiQualifica(
                    $invito->collaboratore,
                    'Formazione generale e specifica sulla sicurezza',
                    $file,
                    $this->parseDate($scadenze['formazioneSicurezza'] ?? null),
                );
            }
        }

        foreach ($altriFiles as $attestato) {
            if ($attestato instanceof UploadedFile) {
                $collaboratoreService->aggiungiQualifica(
                    $invito->collaboratore,
                    'Altro attestato',
                    $attestato,
                    $scadenzaAltriAttestati,
                );
            }
        }

        if ($documentiIds !== []) {
            $presaVisioneService->registraPresaVisione(new PresaVisioneDto(
                collaboratoreId: $invito->collaboratore->id,
                documentiIds: $documentiIds,
                ip: $request->getClientIp() ?? '0.0.0.0',
                userAgent: $request->headers->get('User-Agent', 'unknown'),
            ));
        }

        $invitoService->segnaCompletamento($invito);

        return $this->redirectToRoute('app_collaboratore_inviato');
    }

    #[Route('/collaboratore/inviato', name: 'app_collaboratore_inviato', methods: ['GET'])]
    public function inviato(): Response
    {
        return $this->render('collaboratore/inviato.html.twig');
    }

    private function parseDate(mixed $value): ?\DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)) {
            throw new BadRequestHttpException('Formato data di scadenza non valido.');
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false || $date->format('Y-m-d') !== $value || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new BadRequestHttpException('Formato data di scadenza non valido.');
        }

        return $date;
    }

    /** @param list<mixed> $values
     *  @return list<int>
     */
    private function parseDocumentIds(array $values): array
    {
        if (count($values) > 50) {
            throw new BadRequestHttpException('Sono stati selezionati troppi documenti.');
        }

        $ids = [];
        foreach ($values as $value) {
            if (!is_string($value) && !is_int($value)) {
                throw new BadRequestHttpException('Selezione documenti non valida.');
            }
            $id = filter_var((string) $value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                throw new BadRequestHttpException('Selezione documenti non valida.');
            }
            $ids[] = $id;
        }

        return $ids;
    }

    private function optionalUploadedFile(mixed $file, string $field): ?UploadedFile
    {
        if ($file === null || $file === '') {
            return null;
        }
        if (!$file instanceof UploadedFile) {
            throw new BadRequestHttpException(sprintf('Il file del campo %s non è valido.', $field));
        }

        return $file;
    }

    /** @param list<mixed> $files
     *  @return list<UploadedFile>
     */
    private function multipleUploadedFiles(array $files, string $field): array
    {
        $uploads = [];
        foreach ($files as $file) {
            if ($file === null || $file === '') {
                continue;
            }
            if (!$file instanceof UploadedFile) {
                throw new BadRequestHttpException(sprintf('Gli allegati del campo %s non sono validi.', $field));
            }
            $uploads[] = $file;
        }

        return $uploads;
    }

    private function verificaStatoCompilabile(StatoPersona $stato): void
    {
        if (!in_array($stato, [StatoPersona::NUOVO_CONTATTO, StatoPersona::REGISTRAZIONE_INVIATA, StatoPersona::DOCUMENTAZIONE_INCOMPLETA], true)) {
            throw new AccessDeniedHttpException('La registrazione non è più modificabile tramite questo invito.');
        }
    }
}











