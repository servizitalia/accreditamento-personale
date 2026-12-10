<?php

namespace App\Controller;

use App\Entity\DocumentoPersona;
use App\Entity\Staff;
use App\Enum\StatoPersona;
use App\Service\CollaboratoreService;
use App\Service\SegreteriaService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SEGRETERIA')]
class SegreteriaController extends AbstractController
{
    public function __construct(
        private readonly SegreteriaService $segreteriaService,
    ) {
    }

    #[Route('/segreteria', name: 'app_segreteria_dashboard', methods: ['GET'])]
    public function dashboard(Request $request): Response
    {
        $statoFiltro = $request->query->get('stato');
        $statoFiltro = is_string($statoFiltro) ? $statoFiltro : null;

        return $this->render('segreteria/dashboard.html.twig', [
            'collaboratori' => $this->segreteriaService->getCollaboratori($statoFiltro),
            'stati' => StatoPersona::cases(),
            'statoFiltro' => $statoFiltro,
        ]);
    }

    #[Route('/segreteria/collaboratore/{id}', name: 'app_segreteria_collaboratore_show', methods: ['GET'])]
    public function show(int $id): Response
    {
        $admin = $this->isGranted('ROLE_ADMIN');

        return $this->render('segreteria/collaboratore_show.html.twig', [
            'collaboratore' => $this->segreteriaService->getCollaboratoreOrFail($id),
            'stati' => StatoPersona::cases(),
            'datiRiservati' => $admin ? $this->segreteriaService->getDatiRiservatiDecifrati($id) : null,
            'preseVisione' => $admin ? $this->segreteriaService->getPreseVisione($id) : [],
            'storicoStati' => $admin ? $this->segreteriaService->getStoricoStati($id) : [],
        ]);
    }

    #[Route('/segreteria/collaboratore/{id}/inps', name: 'app_segreteria_collaboratore_inps', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function verificaInps(int $id, Request $request): Response
    {
        $this->verificaTokenCsrf('collaboratore_inps_'.$id, $request);
        $staff = $this->getUser();
        if (!$staff instanceof Staff) {
            throw $this->createAccessDeniedException();
        }
        $valore = $request->request->get('verificato');
        if (!in_array($valore, ['0', '1'], true)) {
            throw new BadRequestHttpException('Esito verifica INPS non valido.');
        }

        $this->segreteriaService->verificaInps($id, $valore === '1', $staff);
        $this->addFlash('success', 'Verifica INPS aggiornata.');

        return $this->redirectToRoute('app_segreteria_collaboratore_show', ['id' => $id]);
    }

    #[Route('/segreteria/collaboratore/{id}/file/{tipo}', name: 'app_segreteria_collaboratore_file', requirements: ['tipo' => 'foto|cv'], methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function collaboratoreFile(int $id, string $tipo, CollaboratoreService $collaboratoreService): BinaryFileResponse
    {
        $path = $collaboratoreService->getFilePath($this->segreteriaService->getCollaboratoreOrFail($id), $tipo);

        if (null === $path) {
            throw $this->createNotFoundException('File non trovato.');
        }

        return $this->rispostaFileSicura($path);
    }

    #[Route('/segreteria/collaboratore/{id}/stato', name: 'app_segreteria_collaboratore_stato', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function cambiaStato(int $id, Request $request): Response
    {
        $this->verificaTokenCsrf('collaboratore_stato_'.$id, $request);
        $staff = $this->getUser();
        if (!$staff instanceof Staff) {
            throw $this->createAccessDeniedException();
        }
        $collaboratore = $this->segreteriaService->cambiaStato(
            $id,
            $this->stringInput($request, 'stato'),
            $staff,
            $this->stringInput($request, 'motivo'),
        );
        $this->addFlash('success', 'Stato aggiornato.');

        return $this->redirectToRoute('app_segreteria_collaboratore_show', ['id' => $collaboratore->id]);
    }

    #[Route('/segreteria/documento/{id}/file', name: 'app_segreteria_documento_file', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function documentoFile(int $id, EntityManagerInterface $em, CollaboratoreService $collaboratoreService): BinaryFileResponse
    {
        $documento = $em->find(DocumentoPersona::class, $id);
        $path = $documento ? $collaboratoreService->getDocumentoPath($documento) : null;

        if (null === $path) {
            throw $this->createNotFoundException('Documento non trovato.');
        }

        return $this->rispostaFileSicura($path);
    }

    private function rispostaFileSicura(string $path): BinaryFileResponse
    {
        $mime = (new \Symfony\Component\Mime\FileinfoMimeTypeGuesser())->guessMimeType($path) ?? 'application/octet-stream';
        $inline = in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true);
        $response = $this->file($path, null, $inline ? ResponseHeaderBag::DISPOSITION_INLINE : ResponseHeaderBag::DISPOSITION_ATTACHMENT);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Content-Security-Policy', "default-src 'none'; sandbox");
        $response->headers->set('Content-Type', $mime);

        return $response;
    }

    #[Route('/segreteria/documento/{id}/verifica', name: 'app_segreteria_documento_verifica', methods: ['POST'])]
    #[Route('/segreteria/collaboratore/{id<\d+>}/elimina', name: 'app_segreteria_collaboratore_elimina', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function eliminaCollaboratore(int $id, Request $request, \Doctrine\ORM\EntityManagerInterface $em): Response
    {
        $this->verificaTokenCsrf('collaboratore_elimina_' . $id, $request);
        $collaboratore = $this->segreteriaService->getCollaboratoreOrFail($id);
        $collaboratore->deletedAt = new \DateTimeImmutable();
        $em->flush();
        $this->addFlash('success', 'Candidatura eliminata.');

        return $this->redirectToRoute('app_segreteria_dashboard');
    }

    #[IsGranted('ROLE_ADMIN')]
    public function verificaDocumento(int $id, Request $request): Response
    {
        $this->verificaTokenCsrf('documento_verifica_'.$id, $request);
        $staff = $this->getUser();
        if (!$staff instanceof Staff) {
            throw $this->createAccessDeniedException();
        }
        $documento = $this->segreteriaService->verificaDocumento(
            documentoId: $id,
            statoVerifica: $this->stringInput($request, 'stato', 'approvato'),
            staff: $staff,
            note: $this->stringInput($request, 'note'),
        );

        if ($request->getPreferredFormat() === 'json') {
            return $this->json([
                'id' => $documento->id,
                'stato' => $documento->statoVerifica,
                'statoLabel' => match ($documento->statoVerifica) {
                    'approvato' => 'Approvato',
                    'rifiutato' => 'Rifiutato',
                    default => 'Da verificare',
                },
                'message' => 'Verifica documento salvata.',
            ]);
        }

        $this->addFlash('success', 'Verifica documento salvata.');

        return $this->redirectToRoute('app_segreteria_collaboratore_show', ['id' => $documento->collaboratore->id]);
    }

    private function verificaTokenCsrf(string $id, Request $request): void
    {
        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid($id, $token)) {
            throw $this->createAccessDeniedException('Token CSRF non valido.');
        }
    }

    private function stringInput(Request $request, string $name, string $default = ''): string
    {
        $value = $request->request->get($name, $default);
        if (!is_string($value)) {
            throw new BadRequestHttpException(sprintf('Il campo %s non è valido.', $name));
        }

        return $value;
    }
}








