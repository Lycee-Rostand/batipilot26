<?php

namespace App\Controller;

use App\Entity\Poste;
use App\Entity\Prestation;
use App\Form\PrestationType;
use App\Repository\PrestationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/prestation')]
final class PrestationController extends AbstractController
{
    #[Route(name: 'app_prestation_index', methods: ['GET'])]
    public function index(PrestationRepository $prestationRepository): Response
    {
        // Regroupe les prestations par poste (0 = prestations sans poste)
        $groupes = [];
        foreach ($prestationRepository->findPourListe() as $prestation) {
            $poste = $prestation->getPoste();
            $cle = $poste ? $poste->getId() : 0;
            $groupes[$cle] ??= ['poste' => $poste, 'prestations' => []];
            $groupes[$cle]['prestations'][] = $prestation;
        }

        return $this->render('prestation/index.html.twig', [
            'groupes' => $groupes,
        ]);
    }

    #[Route('/new', name: 'app_prestation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, PrestationRepository $prestationRepository): Response
    {
        // valeurs par défaut : tarif valable toute l'année en cours
        $prestation = (new Prestation())
            ->setDateDebutValidite(new \DateTime('first day of january this year'))
            ->setDateFinValidite(new \DateTime('last day of december this year'));

        // poste déjà choisi si on vient du lien "Ajouter à ce poste" (?poste=3)
        $posteId = $request->query->getInt('poste');
        if ($posteId > 0 && $poste = $entityManager->getRepository(Poste::class)->find($posteId)) {
            $prestation->setPoste($poste);
        }

        $form = $this->createForm(PrestationType::class, $prestation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $prestation->setOrdre($prestationRepository->prochainOrdre($prestation->getPoste()));
            $entityManager->persist($prestation);
            $entityManager->flush();

            $this->addFlash('success', 'Prestation ' . $prestation->getCode() . ' ajoutée.');

            return $this->redirectToRoute('app_prestation_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('prestation/new.html.twig', [
            'prestation' => $prestation,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_prestation_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Prestation $prestation, EntityManagerInterface $entityManager, PrestationRepository $prestationRepository): Response
    {
        $ancienPoste = $prestation->getPoste();

        $form = $this->createForm(PrestationType::class, $prestation, ['avec_archive' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // changée de poste : on la met à la fin de son nouveau poste
            if ($prestation->getPoste() !== $ancienPoste) {
                $prestation->setOrdre($prestationRepository->prochainOrdre($prestation->getPoste()));
            }
            $entityManager->flush();

            $this->addFlash('success', 'Prestation ' . $prestation->getCode() . ' modifiée.');

            return $this->redirectToRoute('app_prestation_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('prestation/edit.html.twig', [
            'prestation' => $prestation,
            'form' => $form,
        ]);
    }
}