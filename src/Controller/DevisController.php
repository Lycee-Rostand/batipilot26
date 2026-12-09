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
use App\Service\DevisPdfGenerer;

#[Route('/devis')]
final class DevisController extends AbstractController
{
    private const TOTAL_STEPS = 12;
    private const PER_PAGE = 5;
    private const PER_PAGE_ARCHIVE = 15;

     #[Route(name: 'app_devis_index', methods: ['GET'])]
    public function index(Request $request, DevisRepository $repo): Response
    {
        return $this->render('devis/index.html.twig', [
            'brouillons'    => $this->paginate(fn (int $p) => $repo->paginateByEtatCode('brouillon', $p, self::PER_PAGE), $request, 'brouillons', self::PER_PAGE),
            'attenteClient' => $this->paginate(fn (int $p) => $repo->paginateByEtatCode('en attente', $p, self::PER_PAGE), $request, 'attenteClient', self::PER_PAGE),
            'signes'        => $this->paginate(fn (int $p) => $repo->paginateByEtatCode('signe', $p, self::PER_PAGE), $request, 'signes', self::PER_PAGE),
        ]);
    }

    private function paginate(callable $fetch, Request $request, string $key, int $perPage): array
    {
        $param = 'page_' . $key;
        $page  = max(1, $request->query->getInt($param, 1));

        $paginator = $fetch($page);
        $total     = count($paginator);
        $pages     = max(1, (int) ceil($total / $perPage));

        if ($page > $pages) {
            $page      = $pages;
            $paginator = $fetch($page);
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

    #[Route('/archives', name: 'app_devis_archives', methods: ['GET'])]
    public function showArchives(Request $request, DevisRepository $repo): Response
    {
        return $this->render('devis/archives.html.twig', [
            'archives' => $this->paginate(
                fn (int $p) => $repo->paginateArchives($p, self::PER_PAGE_ARCHIVE),
                $request,
                'archives',
                self::PER_PAGE_ARCHIVE
            ),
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

    #[Route('/{id}/pdf', name: 'app_devis_pdf', methods: ['GET'])]
    public function pdf(Devis $devis, #[Autowire('%kernel.project_dir%')] string $dir, DevisPdfGenerer $pdfGenerer): Response //ajout de DevisPdfGenerer $pdfGenerer pour pouvoir créer des conditions par rapport au stockage du devis
    {
        if ($devis->getMaison() === null) { // si le devis n'a pas de maison il ne peut pas y avoir de création de stockage d'un devis 
            throw $this->createNotFoundException('Aucune maison associée à ce devis.');
        }

        $filePath = $pdfGenerer->getFilePath($devis); // fait le chemin qui va etre crée grâce a l'id de la maison , la reference du devis donc son nom et sa version

        if (!is_file($filePath)) { // vérifie si le pdf est présent dan le stockage pour ne pas le générer plusieurs fois 
            $filePath = $pdfGenerer->generateAndSave($devis);// génère le pdf si il n'existe pas encore
        }

        return $this->file("$dir/var/ressources/{$devis->getMaison()->getId()}/devis/{$devis->getRefInterne()}-V{$devis->getLastVersion()}.pdf", null, ResponseHeaderBag::DISPOSITION_INLINE);
        //lit le fichier PDF et l'affiche directemnt dans un nouvel onglet 
    }
}
