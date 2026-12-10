<?php

namespace App\Command;

use App\Entity\DocumentoAziendale;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:seed-documenti-demo', description: 'Crea i documenti aziendali dimostrativi per sviluppo e test.')]
final class SeedDocumentiDemoCommand extends Command
{
    private const array DOCUMENTI = [
        ['tipo' => 'vademecum', 'titolo' => 'Vademecum del personale di sala dello Stand Florio', 'file' => 'vademecum-sala.pdf'],
        ['tipo' => 'regolamento', 'titolo' => 'Regole su abbigliamento, puntualità, accessi, cellulare, fumo, pause e fine servizio', 'file' => 'regole-servizio.pdf'],
        ['tipo' => 'privacy', 'titolo' => 'Informativa privacy', 'file' => 'informativa-privacy.pdf'],
        ['tipo' => 'videosorveglianza', 'titolo' => 'Informativa relativa alla videosorveglianza', 'file' => 'informativa-videosorveglianza.pdf'],
        ['tipo' => 'sicurezza', 'titolo' => 'Informazioni di base sulla sicurezza e sull’organizzazione dello Stand Florio', 'file' => 'sicurezza-organizzazione.pdf'],
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        #[Autowire('%kernel.project_dir%/var/storage/documenti_aziendali')]
        private readonly string $documentiDir,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!is_dir($this->documentiDir) && !mkdir($this->documentiDir, 0770, true) && !is_dir($this->documentiDir)) {
            $output->writeln('<error>Impossibile creare la directory di storage.</error>');

            return Command::FAILURE;
        }

        $oggi = new \DateTimeImmutable('today');
        foreach (self::DOCUMENTI as $item) {
            $path = $this->documentiDir.DIRECTORY_SEPARATOR.$item['file'];
            $content = $this->createPdf($item['titolo']);
            if (file_put_contents($path, $content) === false) {
                $output->writeln(sprintf('<error>Impossibile scrivere %s.</error>', $item['file']));

                return Command::FAILURE;
            }

            $documento = $this->em->getRepository(DocumentoAziendale::class)->findOneBy([
                'tipo' => $item['tipo'],
                'versione' => '1.0',
            ]) ?? new DocumentoAziendale();
            $documento->tipo = $item['tipo'];
            $documento->titolo = $item['titolo'];
            $documento->versione = '1.0';
            $documento->filePath = $item['file'];
            $documento->hashSha256 = hash('sha256', $content);
            $documento->validoDal = $oggi;
            $documento->corrente = true;
            $this->em->persist($documento);
        }

        $this->em->flush();
        $output->writeln('<info>Creati i cinque documenti aziendali dimostrativi.</info>');

        return Command::SUCCESS;
    }

    private function createPdf(string $title): string
    {
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title) ?: $title;
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 14 Tf 50 750 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            "<< /Length ".strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
