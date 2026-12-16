<?php

namespace App\Controller;

use App\Entity\Employe;
use App\Form\EmployeType;
use App\Repository\EmployeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[Route('/employe')]
final class EmployeController extends AbstractController
{
    private const UPLOAD_DIRECTORY = '/public/images/batipilot/employes';

    #[Route(name: 'app_employe_index', methods: ['GET'])]
    public function index(EmployeRepository $employeRepository): Response
    {
        return $this->render('employe/index.html.twig', [
            'employes' => $employeRepository->findBy(['archive' => false]),
        ]);
    }

    #[Route('/new', name: 'app_employe_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $employe = new Employe();

        $form = $this->createForm(EmployeType::class, $employe);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $employe->setArchive(0);

            $entityManager->persist($employe);
            $entityManager->flush(); // l'ID n'existe qu'après le flush

            $this->savePhoto($form, $employe);

            return $this->redirectToRoute('app_employe_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('employe/new.html.twig', [
            'employe' => $employe,
            'form' => $form,
        ]);
    }

    #[Route('/archived', name: 'app_employe_archived', methods: ['GET'])]
    public function archived(EmployeRepository $employeRepository): Response
    {
        return $this->render('employe/archived.html.twig', [
            'employes' => $employeRepository->findBy(['archive' => true]),
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_employe_show', methods: ['GET'])]
    public function show(Employe $employe): Response
    {
        $images = is_file($this->photoPath($employe)) ? [$employe->getId() . '.jpg'] : [];

        return $this->render('employe/show.html.twig', [
            'employe' => $employe,
            'images' => $images,
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'app_employe_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Employe $employe, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(EmployeType::class, $employe);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->savePhoto($form, $employe);

            return $this->redirectToRoute('app_employe_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('employe/edit.html.twig', [
            'employe' => $employe,
            'form' => $form,
            'has_photo' => is_file($this->photoPath($employe)),
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_employe_delete', methods: ['POST'])]
    public function delete(Request $request, Employe $employe, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$employe->getId(), $request->getPayload()->getString('_token'))) {
            $employe->setArchive(1);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_employe_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route(
    '/{id<\d+>}/image/{filename}',
    name: 'app_employe_image',
    methods: ['GET'],
    requirements: ['filename' => '[A-Za-z0-9._-]+']
    )]
    public function image(Employe $employe, string $filename): BinaryFileResponse
    {
        // Seule la photo de cet employé (ID.jpg) peut être servie
        if ($filename !== $employe->getId() . '.jpg') {
            throw $this->createNotFoundException();
        }

        $filePath = $this->photoPath($employe);

        if (!is_file($filePath) || mime_content_type($filePath) !== 'image/jpeg') {
            throw $this->createNotFoundException();
        }

        $response = new BinaryFileResponse($filePath);
        $response->headers->set('Content-Type', 'image/jpeg');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $filename);

        return $response;
    }

    private function photoPath(Employe $employe): string
    {
        return $this->getParameter('kernel.project_dir')
            . self::UPLOAD_DIRECTORY
            . '/' . $employe->getId() . '.jpg';
    }

    private function savePhoto(FormInterface $form, Employe $employe): void
    {
        $photo = $form->get('photo')->getData();

        if (!$photo instanceof UploadedFile) {
            return; // aucune photo envoyée : on garde l'éventuelle photo existante
        }

        // move() crée le dossier s'il manque, remplace l'ancienne photo,
        // et lève une FileException (au lieu d'échouer en silence) si l'écriture est impossible.
        $path = $this->photoPath($employe);
        $photo->move(dirname($path), basename($path));
    }
}
