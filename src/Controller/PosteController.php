<?php

namespace App\Controller;

use App\Entity\Poste;
use App\Entity\Visibilite;
use App\Entity\VisibilitePoste;
use App\Form\PosteType;
use App\Repository\PosteRepository;
use App\Repository\VisibilitePosteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[Route('/poste')]
final class PosteController extends AbstractController
{
    #[Route(name: 'app_poste_index', methods: ['GET'])]
    public function index(PosteRepository $posteRepository): Response
    {
        return $this->render('poste/index.html.twig', [
            'postesChantier' => $posteRepository->findActifsByVisibiliteKeyword('chantier'),
            'postesDevis' => $posteRepository->findActifsByVisibiliteKeyword('devis'),
        ]);
    }

    #[Route('/archive', name: 'app_poste_archive', methods: ['GET'])]
    public function archive(PosteRepository $posteRepository): Response
    {
        return $this->render('poste/archive.html.twig', [
            'postesChantier' => $posteRepository->findArchivesByVisibiliteKeyword('chantier'),
            'postesDevis' => $posteRepository->findArchivesByVisibiliteKeyword('devis'),
        ]);
    }

    #[Route('/{id}/unarchive/{type}', name: 'app_poste_unarchive', requirements: ['type' => 'chantier|devis'], methods: ['POST'])]
    public function unarchive(
        Request $request,
        Poste $poste,
        string $type,
        VisibilitePosteRepository $visibilitePosteRepository,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid('unarchive' . $poste->getId() . '_' . $type, $request->getPayload()->getString('_token'))) {
            $visibilitePostes = $visibilitePosteRepository->createQueryBuilder('vp')
                ->innerJoin('vp.visibilite', 'v')
                ->andWhere('vp.poste = :poste')
                ->andWhere('LOWER(v.libelle) LIKE :kw')
                ->setParameter('poste', $poste)
                ->setParameter('kw', '%' . $type . '%')
                ->getQuery()
                ->getResult();

            foreach ($visibilitePostes as $vp) {
                $vp->setArchive(0);
            }

            $entityManager->flush();
        }

        return $this->redirectToRoute('app_poste_archive', [], Response::HTTP_SEE_OTHER);
    }


    #[Route('/reorder', name: 'app_poste_reorder', methods: ['POST'])]
    public function reorder(
        Request $request,
        VisibilitePosteRepository $visibilitePosteRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$this->isCsrfTokenValid('poste_reorder', (string) $request->headers->get('X-CSRF-Token', ''))) {
            return new JsonResponse(['error' => 'Jeton CSRF invalide'], Response::HTTP_FORBIDDEN);
        }

        $payload = json_decode($request->getContent(), true);
        $type = $payload['type'] ?? '';
        $ids = $payload['ids'] ?? [];

        if (!in_array($type, ['chantier', 'devis'], true) || !is_array($ids) || $ids === []) {
            return new JsonResponse(['error' => 'Paramètres invalides'], Response::HTTP_BAD_REQUEST);
        }

        $posteIds = array_map('intval', $ids);

        $visibilitePostes = $visibilitePosteRepository->createQueryBuilder('vp')
            ->innerJoin('vp.visibilite', 'v')
            ->andWhere('LOWER(v.libelle) LIKE :kw')
            ->andWhere('vp.poste IN (:ids)')
            ->setParameter('kw', '%' . $type . '%')
            ->setParameter('ids', $posteIds)
            ->getQuery()
            ->getResult();

        $vpByPosteId = [];
        foreach ($visibilitePostes as $vp) {
            if ($vp->getPoste() !== null) {
                $vpByPosteId[$vp->getPoste()->getId()] = $vp;
            }
        }

        foreach ($posteIds as $index => $posteId) {
            if (isset($vpByPosteId[$posteId])) {
                $vpByPosteId[$posteId]->setOrdre($index + 1);
            }
        }

        $entityManager->flush();

        return new JsonResponse(['status' => 'ok']);
    }

    #[Route('/{id}/archive/{type}', name: 'app_poste_archiver', requirements: ['type' => 'chantier|devis'], methods: ['POST'])]
    public function archiver(
        Request $request,
        Poste $poste,
        string $type,
        VisibilitePosteRepository $visibilitePosteRepository,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid('archive' . $poste->getId() . '_' . $type, $request->getPayload()->getString('_token'))) {
            $visibilitePostes = $visibilitePosteRepository->createQueryBuilder('vp')
                ->innerJoin('vp.visibilite', 'v')
                ->andWhere('vp.poste = :poste')
                ->andWhere('LOWER(v.libelle) LIKE :kw')
                ->setParameter('poste', $poste)
                ->setParameter('kw', '%' . $type . '%')
                ->getQuery()
                ->getResult();

            foreach ($visibilitePostes as $vp) {
                $vp->setArchive(1);
            }

            $entityManager->flush();
        }

        return $this->redirectToRoute('app_poste_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/new', name: 'app_poste_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $poste = new Poste();
        $form = $this->createForm(PosteType::class, $poste);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            /** @var UploadedFile|null $logoFile */
        $logoFile = $form->get('logo')->getData();

        if ($logoFile) {
            $safeFilename = $slugger->slug($poste->getLibelle())->lower();
            $newFilename = $safeFilename . '.svg';

            $projectRoot = dirname(__DIR__, 2); 
            $destinationFolder = $projectRoot . '/public/images/batipilot/poste';

            try {
                $logoFile->move($destinationFolder, $newFilename);
                
                $poste->setLogo($newFilename);
            } catch (FileException $e) {
            }
        }

            $entityManager->persist($poste);
            $this->syncVisibilites($poste, $form, $entityManager);
            $entityManager->flush();

            return $this->redirectToRoute('app_poste_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('poste/new.html.twig', [
            'poste' => $poste,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_poste_show', methods: ['GET'])]
    public function show(Poste $poste): Response
    {
        return $this->render('poste/show.html.twig', [
            'poste' => $poste,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_poste_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Poste $poste, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response    {
        $form = $this->createForm(PosteType::class, $poste);

        if (!$request->isMethod('POST')) {        
            $activeVisibilites = [];
            foreach ($poste->getVisibilitePostes() as $vp) {
                if ((int) $vp->getArchive() === 0 && $vp->getVisibilite() !== null) {
                    $activeVisibilites[] = $vp->getVisibilite();
                }
            }
            $form->get('visibilites')->setData($activeVisibilites);
        }

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {


            /** @var UploadedFile|null $logoFile */
            $logoFile = $form->get('logo')->getData();

            $entityManager->persist($poste);
            $entityManager->flush(); 

            if ($logoFile) {
                $newFilename = $poste->getId() . '.svg';

                $projectRoot = dirname(__DIR__, 2); 
                $destinationFolder = $projectRoot . '/public/images/batipilot/poste';

                try {
                    $logoFile->move($destinationFolder, $newFilename);
                    $poste->setLogo($newFilename);
                    $entityManager->flush();
                } catch (FileException $e) {
                }
            }

            $this->syncVisibilites($poste, $form, $entityManager);
            $entityManager->flush();

            return $this->redirectToRoute('app_poste_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('poste/edit.html.twig', [
            'poste' => $poste,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_poste_delete', methods: ['POST'])]
    public function delete(Request $request, Poste $poste, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $poste->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($poste);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_poste_index', [], Response::HTTP_SEE_OTHER);
    }

    private function syncVisibilites(Poste $poste, FormInterface $form, EntityManagerInterface $entityManager): void
    {
        /** @var iterable<Visibilite> $selected */
        $selected = $form->get('visibilites')->getData() ?? [];
        $selectedById = [];
        foreach ($selected as $visibilite) {
            if ($visibilite->getId() !== null) {
                $selectedById[$visibilite->getId()] = $visibilite;
            }
        }

        foreach ($poste->getVisibilitePostes() as $vp) {
            $visibiliteId = $vp->getVisibilite()?->getId();
            if ($visibiliteId !== null && isset($selectedById[$visibiliteId])) {
                $vp->setArchive(0);
                unset($selectedById[$visibiliteId]);
            } else {
                $vp->setArchive(1);
            }
        }

        foreach ($selectedById as $visibilite) {
            $vp = new VisibilitePoste();
            $vp->setPoste($poste);
            $vp->setVisibilite($visibilite);
            $vp->setArchive(0);
            $vp->setOrdre(999);
            $entityManager->persist($vp);
            $poste->addVisibilitePoste($vp);
        }
    }
}