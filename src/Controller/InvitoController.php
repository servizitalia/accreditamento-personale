<?php

namespace App\Controller;

use App\Dto\InvitoDto;
use App\Entity\Staff;
use App\Service\InvitoService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;


#[Route('/api/inviti', name: 'api_inviti_')]
#[IsGranted('ROLE_SEGRETERIA')]
final class InvitoController extends AbstractController
{
    public function __construct(
        private readonly InvitoService $invitoService,
    ) {
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(
        #[MapRequestPayload(validationGroups: ['Default', 'create'])] InvitoDto $dto,
    ): JsonResponse {
        try {
            $staff = $this->getUser();
            if (!$staff instanceof Staff) {
                throw $this->createAccessDeniedException();
            }
            ['invito' => $invito, 'token' => $token] = $this->invitoService->crea($dto, $staff);

            return $this->json([
                'id' => $invito->id,
                'token' => $token,
                'scadeIl' => $invito->scadeIl->format(\DateTimeInterface::ATOM),
            ], Response::HTTP_CREATED);
        } catch (HttpExceptionInterface $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Throwable) {
            return $this->json(['message' => 'Errore interno del server.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{token}', name: 'show', methods: ['GET'])]
    public function show(string $token): JsonResponse
    {
        try {
            $invito = $this->invitoService->valida($token);

            if ($invito->scadeIl <= new \DateTimeImmutable()) {
                return $this->json(['message' => 'Invito scaduto.'], Response::HTTP_GONE);
            }

            return $this->json([
                'id' => $invito->id,
                'collaboratoreId' => $invito->collaboratore->id,
                'scadeIl' => $invito->scadeIl->format(\DateTimeInterface::ATOM),
            ]);
        } catch (HttpExceptionInterface $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Throwable) {
            return $this->json(['message' => 'Errore interno del server.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{token}', name: 'update', methods: ['PATCH'])]
    public function update(
        string $token,
        #[MapRequestPayload] InvitoDto $dto,
    ): JsonResponse {
        try {
            $invito = $this->invitoService->aggiorna($token, $dto);

            return $this->json([
                'id' => $invito->id,
                'scadeIl' => $invito->scadeIl->format(\DateTimeInterface::ATOM),
            ]);
        } catch (HttpExceptionInterface $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Throwable) {
            return $this->json(['message' => 'Errore interno del server.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{token}', name: 'delete', methods: ['DELETE'])]
    public function delete(string $token): JsonResponse
    {
        try {
            $this->invitoService->delete($token);

            return $this->json(null, Response::HTTP_NO_CONTENT);
        } catch (HttpExceptionInterface $e) {
            return $this->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Throwable) {
            return $this->json(['message' => 'Errore interno del server.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}







