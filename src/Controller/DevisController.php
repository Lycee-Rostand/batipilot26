<?php

namespace App\Controller;

use App\Entity\Devis;
use App\Entity\EtatDevis;
use App\Form\DevisType;
use App\Repository\DevisRepository;
use App\Service\WizardStepService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/devis')]
final class DevisController extends AbstractController
{
    private const TOTAL_STEPS = 12;
    private const PER_PAGE = 5;

    #[Route(name: 'app_devis_index', methods: ['GET'])]
    public function index(Request $request, DevisRepository $devisRepository): Response
    {
        return $this->render('devis/index.html.twig', [
            'brouillons'    => $this->paginateSection($devisRepository, $request, 'brouillons', 'brouillon'),
            'attenteClient' => $this->paginateSection($devisRepository, $request, 'attenteClient', 'en attente'),
            'signes'        => $this->paginateSection($devisRepository, $request, 'signes', 'signe'),
        ]);
    }

    private function paginateSection(DevisRepository $repo, Request $request, string $key, string $code): array
    {
        $param = 'page_' . $key;
        $page  = max(1, $request->query->getInt($param, 1));

        $paginator = $repo->paginateByEtatCode($code, $page, self::PER_PAGE);
        $total     = count($paginator);
        $pages     = max(1, (int) ceil($total / self::PER_PAGE));

        if ($page > $pages) { // page hors limites -> dernière page
            $page      = $pages;
            $paginator = $repo->paginateByEtatCode($code, $page, self::PER_PAGE);
        }

        return [
            'items' => iterator_to_array($paginator),
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
            'param' => $param,
        ];
    }

    #[Route('/nouveau', name: 'app_devis_new', methods: ['GET'])]
    public function new(EntityManagerInterface $em): Response
    {
        $sysDate = new \DateTime();

        $devis = new Devis();
        $devis
            ->setDateCreation($sysDate)
            ->setArchive(0)
            ->setRefInterne('DEV-'.$sysDate->format('Y').'-'.$em->getRepository(Devis::class)->findMaxId() + 1)
            ->setEtatDevis($em->getRepository(EtatDevis::class)->findOneBy(['nom' => 'Brouillon']));

        $em->persist($devis);
        $em->flush();

        return $this->redirectToRoute('app_devis_new_step', [
            'id' => $devis->getId(),
            'step' => 1,
        ]);
    }

    #[Route('/nouveau/{id}/etape/{step}', name: 'app_devis_new_step', methods: ['GET', 'POST'])]
    public function newStep(
        Devis $devis,
        int $step,
        Request $request,
        WizardStepService $wizardStepService,
        EntityManagerInterface $em
    ): Response {
        if ($step < 1 || $step > self::TOTAL_STEPS) {
            throw $this->createNotFoundException();
        }

        $action = $request->request->get('action', 'next');

        $formOptions = in_array($action, ['draft', 'prev'], true)
            ? ['validation_groups' => false]
            : ['validation_groups' => ['Default']];

        if ($action === 'cancel')
            {if ($devis->getId() !== null) {
                $devisToRemove = $em->getRepository(Devis::class)->find($devis->getId());
                if ($devisToRemove !== null) {
                    $em->remove($devisToRemove);
                    $em->flush();
                }
            }

            return $this->redirectToRoute('app_devis_index');
        }

        if ($action === 'finish') {
            $em->flush();

            return $this->redirectToRoute('app_devis_new_step', [
                'id' => $devis->getId(),
                'step' => $step,
            ]);
        }

        $resolved = $wizardStepService->resolve($devis, $step, self::TOTAL_STEPS,$formOptions);
        $form = $resolved['form'];


        if ($form !== null) {
            $form->handleRequest($request);

            if ($form->isSubmitted()) {
                if ($action === 'draft') {
                    $em->flush();
                    $this->addFlash('success', 'Brouillon enregistré.');

                    return $this->redirectToRoute('app_devis_new_step', [
                        'id' => $devis->getId(),
                        'step' => $step,
                    ]);
                }

                if ($action === 'prev') {
                    $em->flush();

                    return $this->redirectToRoute('app_devis_new_step', [
                        'id' => $devis->getId(),
                        'step' => max(1, $step - 1),
                    ]);
                }

                if ($form->isValid()) {
                    $wizardStepService->syncLignesPoste($devis, $form);
                    $em->flush();

                    if ($step < self::TOTAL_STEPS) {
                        if ($step < self::TOTAL_STEPS - 1) {
                            return $this->redirectToRoute('app_devis_new_step', [
                                'id' => $devis->getId(),
                                'step' => $step + 1,
                            ]);
                        }

                        $this->addFlash('lastStep', true);

                        return $this->redirectToRoute('app_devis_new_step', [
                            'id' => $devis->getId(),
                            'step' => $step + 1,
                        ]);
                    }

                    $this->addFlash('success', 'Devis finalisé.');

                    return $this->redirectToRoute('app_devis_show', [
                        'id' => $devis->getId(),
                    ]);
                }
            }
            }

        return $this->render('devis/new.html.twig', [
            'devis' => $devis,
            'form' => $form?->createView(),
            'stepType' => $resolved['type'],
            'meta' => $resolved['meta'],
            'currentStep' => $step,
            'totalSteps' => self::TOTAL_STEPS,
            'steps' => $resolved['steps'] ?? [],
            'completedSteps' => $resolved['completedSteps'] ?? [],
        ]);
    }

    #[Route('/{id}', name: 'app_devis_show', methods: ['GET'])]
    public function show(Devis $devi): Response
    {
        return $this->render('devis/show.html.twig', [
            'devi' => $devi,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_devis_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Devis $devi, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(DevisType::class, $devi);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_devis_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('devis/edit.html.twig', [
            'devi' => $devi,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_devis_delete', methods: ['POST'])]
    public function delete(Request $request, Devis $devi, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$devi->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($devi);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_devis_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/archives', name: 'app_devis_archives', methods: ['GET'])]
    public function showArchives(DevisRepository $devisRepository): Response
    {
        return $this->render('devis/archives.html.twig', []);
    }

    #[Route('/{id}/pdf', name: 'app_devis_pdf', methods: ['GET'])]
    public function pdf(Devis $devis, #[Autowire('%kernel.project_dir%')] string $dir): Response
    {
        return $this->file("$dir/var/ressources/{$devis->getMaison()->getId()}/devis/{$devis->getRefInterne()}-V{$devis->getLastVersion()}.pdf", null, ResponseHeaderBag::DISPOSITION_INLINE);
    }
}
