<?php

namespace App\Controller;

use App\Dto\CompetenzaDto;
use App\Service\CompetenzaService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_SEGRETERIA')]
class CompetenzaController extends AbstractController
{
    public function __construct(
        private readonly CompetenzaService $competenzaService,
    ) {
    }

    #[Route('/segreteria/competenze', name: 'app_competenze_index', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            $this->verificaTokenCsrf('competenza_create', $request);
            $nome = trim($this->stringInput($request, 'nome'));

            try {
                $this->competenzaService->create(new CompetenzaDto(nome: $nome));
                $this->addFlash('success', 'Competenza aggiunta.');
            } catch (HttpExceptionInterface $e) {
                $this->addFlash('error', $e->getMessage());
            }

            return $this->redirectToRoute('app_competenze_index');
        }

        return $this->render('competenza/index.html.twig', [
            'competenze' => $this->competenzaService->getCompetenze(),
        ]);
    }

    #[Route('/segreteria/competenze/{id}/modifica', name: 'app_competenze_edit', methods: ['POST'])]
    public function edit(int $id, Request $request): Response
    {
        $this->verificaTokenCsrf('competenza_edit_'.$id, $request);
        $nome = trim($this->stringInput($request, 'nome'));

        try {
            $this->competenzaService->aggiorna(new CompetenzaDto(competenzaId: $id, nome: $nome));
            $this->addFlash('success', 'Competenza aggiornata.');
        } catch (HttpExceptionInterface $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_competenze_index');
    }

    #[Route('/segreteria/competenze/{id}/elimina', name: 'app_competenze_delete', methods: ['POST'])]
    public function delete(int $id, Request $request): Response
    {
        $this->verificaTokenCsrf('competenza_delete_'.$id, $request);
        try {
            $this->competenzaService->delete($id);
            $this->addFlash('success', 'Competenza eliminata.');
        } catch (HttpExceptionInterface $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_competenze_index');
    }

    private function verificaTokenCsrf(string $id, Request $request): void
    {
        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid($id, $token)) {
            throw $this->createAccessDeniedException('Token CSRF non valido.');
        }
    }

    private function stringInput(Request $request, string $name): string
    {
        $value = $request->request->get($name, '');
        if (!is_string($value)) {
            throw new BadRequestHttpException(sprintf('Il campo %s non è valido.', $name));
        }

        return $value;
    }
}







