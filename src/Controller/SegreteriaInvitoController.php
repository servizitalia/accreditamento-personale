<?php

namespace App\Controller;

use App\Dto\InvitoDto;
use App\Entity\Invito;
use App\Entity\Collaboratore;
use App\Entity\Staff;
use App\Service\InvitoService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/segreteria/inviti')]
#[IsGranted('ROLE_SEGRETERIA')]
final class SegreteriaInvitoController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly InvitoService $invitoService,
    ) {
    }

    #[Route('', name: 'app_segreteria_inviti', methods: ['GET'])]
    public function index(): Response
    {
        $inviti = $this->em->createQueryBuilder()
            ->select('i', 'c', 's')
            ->from(Invito::class, 'i')
            ->innerJoin('i.collaboratore', 'c')
            ->innerJoin('i.creatoDaStaff', 's')
            ->orderBy('i.id', 'DESC')
            ->getQuery()
            ->getResult();

        $collaboratori = $this->em->createQueryBuilder()
            ->select('c.id', 'c.nome', 'c.cognome')
            ->from(Collaboratore::class, 'c')
            ->where('c.deletedAt IS NULL')
            ->orderBy('c.cognome', 'ASC')
            ->addOrderBy('c.nome', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return $this->render('segreteria/inviti.html.twig', [
            'inviti' => $inviti,
            'collaboratori' => $collaboratori,
            'now' => new \DateTimeImmutable(),
        ]);
    }

    #[Route('/crea', name: 'app_segreteria_inviti_create', methods: ['POST'])]
    public function create(Request $request): Response
    {
        $this->verificaTokenCsrf('invito_create', $request);
        $idInput = $request->request->get('collaboratoreId');
        $collaboratoreId = is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        if ($collaboratoreId === false) {
            throw new BadRequestHttpException('Selezionare un collaboratore valido.');
        }
        $scadeIl = $this->parseScadenza($request->request->get('scadeIl'));

        $staff = $this->getUser();
        if (!$staff instanceof Staff) {
            throw $this->createAccessDeniedException();
        }

        $dto = new InvitoDto(
            collaboratoreId: $collaboratoreId,
            scadeIl: $scadeIl,
        );

        try {
            ['invito' => $invito, 'token' => $token] = $this->invitoService->crea($dto, $staff);
            $link = $this->generateUrl('app_collaboratore_compila', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);

            $this->addFlash('invito_token', $token);
            $this->addFlash('invito_link', $link);
            $this->addFlash('invito_telefono', $this->invitoService->formatWhatsAppPhone($invito->collaboratore->telefono));
            $this->addFlash('invito_nome', $invito->collaboratore->nome);
            $this->addFlash('success', sprintf(
                'Invito creato per %s %s (scade il %s).',
                $invito->collaboratore->nome,
                $invito->collaboratore->cognome,
                $invito->scadeIl->format('d/m/Y H:i')
            ));
        } catch (\Throwable $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_segreteria_inviti');
    }

    #[Route('/nuovo-contatto', name: 'app_segreteria_inviti_nuovo_contatto', methods: ['POST'])]
    public function createNuovoContatto(Request $request): Response
    {
        $this->verificaTokenCsrf('invito_nuovo_contatto', $request);
        $nome = trim($this->stringInput($request, 'nome'));
        $cognome = trim($this->stringInput($request, 'cognome'));
        $telefono = trim($this->stringInput($request, 'telefono'));
        $scadeIl = $this->parseScadenza($request->request->get('scadeIl'));

        $staff = $this->getUser();
        if (!$staff instanceof Staff) {
            throw $this->createAccessDeniedException();
        }

        if ($nome === '' || $cognome === '' || $telefono === '') {
            $this->addFlash('error', 'Nome, Cognome e Telefono sono obbligatori.');

            return $this->redirectToRoute('app_segreteria_inviti');
        }

        try {
            ['invito' => $invito, 'token' => $token] = $this->invitoService->creaConNuovoContatto(
                $nome,
                $cognome,
                $telefono,
                $staff,
                $scadeIl,
            );
            $link = $this->generateUrl('app_collaboratore_compila', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);

            $this->addFlash('invito_token', $token);
            $this->addFlash('invito_link', $link);
            $this->addFlash('invito_telefono', $this->invitoService->formatWhatsAppPhone($invito->collaboratore->telefono));
            $this->addFlash('invito_nome', $invito->collaboratore->nome);
            $this->addFlash('success', sprintf(
                'Contatto %s %s creato e invito generato (scade il %s).',
                $invito->collaboratore->nome,
                $invito->collaboratore->cognome,
                $invito->scadeIl->format('d/m/Y H:i')
            ));
        } catch (\Throwable $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_segreteria_inviti');
    }

    #[Route('/{id}/elimina', name: 'app_segreteria_inviti_delete', methods: ['POST'])]
    public function delete(int $id, Request $request, \Doctrine\ORM\EntityManagerInterface $em): Response
    {
        $this->verificaTokenCsrf('invito_delete_'.$id, $request);
        $invito = $em->find(\App\Entity\Invito::class, $id);
        if ($invito !== null) {
            $em->remove($invito);
            $em->flush();
            $this->addFlash('success', 'Invito eliminato.');
        } else {
            $this->addFlash('error', 'Invito non trovato.');
        }

        return $this->redirectToRoute('app_segreteria_inviti');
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

    private function parseScadenza(mixed $value): \DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return new \DateTimeImmutable('+7 days');
        }
        if (!is_string($value)) {
            throw new BadRequestHttpException('Formato data di scadenza non valido.');
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false || $date->format('Y-m-d') !== $value || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new BadRequestHttpException('Formato data di scadenza non valido.');
        }
        $date = $date->setTime(23, 59, 59);
        if ($date <= new \DateTimeImmutable()) {
            throw new BadRequestHttpException('La data di scadenza deve essere futura.');
        }

        return $date;
    }
}










