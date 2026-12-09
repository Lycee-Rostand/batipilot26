<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Devis;
use App\Repository\PosteRepository;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Twig\Environment;

final class DevisPdfGenerateur
{
    public function __construct(
        private readonly Environment $twig,
        private readonly PosteRepository $posteRepository,
        private readonly Filesystem $filesystem,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public function getFilePath(Devis $devis): string
    {
        $maisonId = $devis->getMaison()?->getId() ?? 0;
        $ref = $devis->getRefInterne() ?? ('devis-' . $devis->getId());
        $version = $devis->getLastVersion() ?? 1;

        return sprintf(
            '%s/var/ressources/%s/devis/%s-V%s.pdf',
            $this->projectDir,
            $maisonId,
            $ref,
            $version
        );
    }

    public function generateAndSave(Devis $devis): string
    {
        $postes = $this->posteRepository->findBy([], ['ordre' => 'ASC']);

        $ttc20 = 0.0;
        $ttc10 = 0.0;
        $ttc55 = 0.0;
        $prestationsParPoste = [];

        foreach ($devis->getDevisPrestations() as $dp) {
            $prestation = $dp->getPrestation();
            $poste = $prestation?->getPoste();

            if ($prestation !== null && $poste !== null) {
                $ht = (float) ($dp->getMontantHt() ?? 0);
                $taux = (float) ($prestation->getTva()?->getTaux() ?? 0);
                $ttc = $ht * (1 + $taux / 100);

                if ($taux == 20.0) {
                    $ttc20 += $ttc;
                } elseif ($taux == 10.0) {
                    $ttc10 += $ttc;
                } elseif ($taux == 5.5) {
                    $ttc55 += $ttc;
                }

                $prestationsParPoste[$poste->getId()][] = [
                    'description' => $prestation->getDescription(),
                    'montant_ht'  => $dp->getMontantHt(),
                    'montant_ttc' => $ttc,
                    'taux_tva'    => $taux,
                ];
            }
        }

        $totalGeneral = $ttc20 + $ttc10 + $ttc55;

        $html = $this->twig->render('pdf/index.html.twig', [
            'devis'               => $devis,
            'postes'              => $postes,
            'prestationsParPoste' => $prestationsParPoste,
            'ttc20'               => $ttc20,
            'ttc10'               => $ttc10,
            'ttc55'               => $ttc55,
            'totalGeneral'        => $totalGeneral,
        ]);

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filePath = $this->getFilePath($devis);
        $this->filesystem->mkdir(\dirname($filePath));
        $this->filesystem->dumpFile($filePath, $dompdf->output());

        return $filePath;
    }
}