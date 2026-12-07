<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Devis;
use App\Repository\DevisRepository;
use App\Repository\PosteRepository;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

class PdfController extends AbstractController
{
    public function __construct(
        private readonly Environment $twig,
        private readonly DevisRepository $devisRepository,
        private readonly PosteRepository $posteRepository,
    ) {
    }

    #[Route('/generer-pdf', name: 'app_generer_pdf', methods: ['GET', 'POST'])]
    public function pdf(): Response
    {
        $devis = $this->devisRepository->findOneBy([], ['id' => 'DESC']);

        if (!$devis instanceof Devis) {
            throw $this->createNotFoundException('Aucun devis trouvé.');
        }

        // Récupère tous les postes depuis la base triés par 'ordre'
        $postes = $this->posteRepository->findBy([], ['ordre' => 'ASC']);

        // Groupe les prestations du devis par poste_id
        $prestationsParPoste = [];
        foreach ($devis->getDevisPrestations() as $dp) {
            $prestation = $dp->getPrestation();
            $poste = $prestation?->getPoste();

            if ($prestation !== null && $poste !== null) {
                $tauxTva = $prestation->getTva()?->getTaux();

                $prestationsParPoste[$poste->getId()][] = [
                    'description' => $prestation->getDescription(),
                    'montant_ht'  => $dp->getMontantHt(),
                    'taux_tva'    => $tauxTva !== null ? (float) $tauxTva : 0.0,
                ];
            }
        }

        $html = $this->twig->render('pdf/index.html.twig', [
            'devis'               => $devis,
            'postes'              => $postes,
            'prestationsParPoste' => $prestationsParPoste,
        ]);

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $pdfContent = $dompdf->output();

        $response = new Response($pdfContent, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
        ]);

        $disposition = $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_INLINE,
            sprintf('devis-%s.pdf', $devis->getRefInterne() ?? 'export')
        );
        $response->headers->set('Content-Disposition', $disposition);

        return $response;
    }
}