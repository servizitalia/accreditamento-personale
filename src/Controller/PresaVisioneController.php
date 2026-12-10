<?php

namespace App\Controller;

use App\Service\InvitoService;
use App\Service\PresaVisioneService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;

class PresaVisioneController extends AbstractController
{
    public function __construct(
        private readonly PresaVisioneService $presaVisioneService,
    ) {
    }

    #[Route('/presa-visione/documento/{id}/pdf', name: 'app_presa_visione_pdf', methods: ['GET'])]
    public function pdf(
        int $id,
        Request $request,
        #[MapQueryParameter] string $token,
        InvitoService $invitoService,
    ): Response
    {
        $invito = $invitoService->valida($token);
        $invitoService->segnaApertura($invito);
        $pdfContent = $this->presaVisioneService->getDocumentoPdfContent($id);
        $this->presaVisioneService->registraVisualizzazione(
            $invito->collaboratore,
            $id,
            $request->getClientIp() ?? '127.0.0.1',
            $request->headers->get('User-Agent', 'unknown'),
            hash('sha256', $pdfContent),
        );

        return new Response($pdfContent, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="documento-' . $id . '.pdf"',
        ]);
    }
}







