<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Devis;
use App\Repository\DevisRepository;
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
    ) {
    }

    #[Route('/generer-pdf', name: 'app_generer_pdf', methods: ['GET', 'POST'])]
    public function pdf(): Response
    {
        // Récupère le dernier devis (ou remplacez par find($id) / findOneBy(...))
        //$devis = $this->devisRepository->findOneBy([], ['id' => 'DESC']);
        $devis = $this->devisRepository->find(3);

        if (!$devis instanceof Devis) {
            throw $this->createNotFoundException('Aucun devis trouvé.');
        }

        $html = $this->twig->render('pdf/index.html.twig', [
            'devis' => $devis,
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