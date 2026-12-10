<?php

namespace App\Controller;

use App\Entity\Staff;
use App\Service\StaffService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class SegreteriaStaffController extends AbstractController
{
    public function __construct(
        private readonly StaffService $staffService,
    ) {
    }

    #[Route('/segreteria/staff', name: 'app_segreteria_staff', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('segreteria/staff.html.twig', [
            'staff' => $this->staffService->getStaff(),
            'ruoliDisponibili' => StaffService::RUOLI_DISPONIBILI,
        ]);
    }

    #[Route('/segreteria/staff/crea', name: 'app_segreteria_staff_crea', methods: ['POST'])]
    public function crea(Request $request): Response
    {
        $this->verificaTokenCsrf('staff_crea', $request);
        $email = $this->stringInput($request, 'email');
        $password = $this->stringInput($request, 'password');
        $role = $this->stringInput($request, 'role');

        try {
            $this->staffService->crea($email, $password, $role);
            $this->addFlash('success', 'Membro dello staff creato.');
        } catch (HttpExceptionInterface $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_segreteria_staff');
    }

    #[Route('/segreteria/staff/{id}/ruoli', name: 'app_segreteria_staff_ruoli', methods: ['POST'])]
    public function aggiornaRuoli(int $id, Request $request): Response
    {
        $this->verificaTokenCsrf('staff_ruoli_'.$id, $request);
        $role = $this->stringInput($request, 'role');

        try {
            $this->staffService->aggiornaRuolo($id, $role);
            $this->addFlash('success', 'Ruolo aggiornato.');
        } catch (HttpExceptionInterface $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_segreteria_staff');
    }

    #[Route('/segreteria/staff/{id}/elimina', name: 'app_segreteria_staff_elimina', methods: ['POST'])]
    public function elimina(int $id, Request $request): Response
    {
        $this->verificaTokenCsrf('staff_elimina_'.$id, $request);
        /** @var Staff $currentStaff */
        $currentStaff = $this->getUser();

        try {
            $this->staffService->elimina($id, $currentStaff);
            $this->addFlash('success', 'Membro dello staff eliminato.');
        } catch (HttpExceptionInterface $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_segreteria_staff');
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







