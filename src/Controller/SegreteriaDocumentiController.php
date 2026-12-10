<?php

namespace App\Controller;

use App\Entity\DocumentoAziendale;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/segreteria/documenti')]
class SegreteriaDocumentiController extends AbstractController
{
    #[Route('', name: 'app_segreteria_documenti', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $documenti = $em->getRepository(DocumentoAziendale::class)->findBy([], ['corrente' => 'DESC', 'id' => 'DESC']);

        return $this->render('segreteria/documenti/index.html.twig', [
            'documenti' => $documenti,
        ]);
    }

    #[Route('/carica', name: 'app_segreteria_documenti_carica', methods: ['POST'])]
    public function carica(
        Request $request,
        EntityManagerInterface $em,
        #[Autowire('%kernel.project_dir%')] string $projectDir,
    ): Response {
        $this->verificaCsrf($request, 'doc_aziendale_carica');

        $titolo = trim((string) $request->request->get('titolo', ''));
        $tipo = trim((string) $request->request->get('tipo', ''));
        $versione = trim((string) $request->request->get('versione', '1.0'));
        $file = $request->files->get('file');

        if ($titolo === '' || $tipo === '' || $versione === '') {
            throw new BadRequestHttpException('Titolo, tipo e versione sono obbligatori.');
        }
        if (!$file instanceof UploadedFile || !$file->isValid()) {
            throw new BadRequestHttpException('Carica un file PDF valido.');
        }
        if ($file->getSize() > 10 * 1024 * 1024) {
            throw new BadRequestHttpException('Il file PDF supera i 10 MB.');
        }
        if ($file->getMimeType() !== 'application/pdf') {
            throw new BadRequestHttpException('Sono consentiti solo file PDF.');
        }

        $dir = $projectDir . '/var/storage/documenti_aziendali';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = bin2hex(random_bytes(16)) . '.pdf';
        $hash = hash_file('sha256', $file->getPathname());
        $file->move($dir, $filename);

        $doc = new DocumentoAziendale();
        $doc->titolo = $titolo;
        $doc->tipo = $tipo;
        $doc->versione = $versione;
        $doc->storageKey = 'documenti_aziendali/' . $filename;
        $doc->hashSha256 = $hash;
        $doc->validoDal = new \DateTimeImmutable();
        $doc->corrente = true;

        $em->persist($doc);
        $em->flush();

        $this->addFlash('success', 'Documento aziendale caricato e attivo nel modulo.');

        return $this->redirectToRoute('app_segreteria_documenti');
    }

    #[Route('/{id<\d+>}/toggle', name: 'app_segreteria_documenti_toggle', methods: ['POST'])]
    public function toggle(int $id, Request $request, EntityManagerInterface $em): Response
    {
        $this->verificaCsrf($request, 'doc_aziendale_toggle_' . $id);
        $doc = $em->find(DocumentoAziendale::class, $id);
        if ($doc !== null) {
            $doc->corrente = !$doc->corrente;
            $em->flush();
            $this->addFlash('success', $doc->corrente ? 'Documento attivato nel modulo.' : 'Documento disattivato dal modulo.');
        }

        return $this->redirectToRoute('app_segreteria_documenti');
    }

    #[Route('/{id<\d+>}/elimina', name: 'app_segreteria_documenti_elimina', methods: ['POST'])]
    public function elimina(int $id, Request $request, EntityManagerInterface $em): Response
    {
        $this->verificaCsrf($request, 'doc_aziendale_elimina_' . $id);
        $doc = $em->find(DocumentoAziendale::class, $id);
        if ($doc !== null) {
            $em->remove($doc);
            $em->flush();
            $this->addFlash('success', 'Documento eliminato.');
        }

        return $this->redirectToRoute('app_segreteria_documenti');
    }

    private function verificaCsrf(Request $request, string $tokenId): void
    {
        $token = $request->request->get('_token');
        if (!is_string($token) || !$this->isCsrfTokenValid($tokenId, $token)) {
            throw new BadRequestHttpException('Token CSRF non valido.');
        }
    }
}
