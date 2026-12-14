<?php

namespace App\Controller;

use App\Entity\Beneficiary;
use App\Form\BeneficiaryType;
use App\Repository\BeneficiaryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/beneficiaries')]
class BeneficiaryController extends AbstractController
{
    #[Route('', name: 'app_beneficiary_index')]
    public function index(BeneficiaryRepository $repository): Response
    {
        return $this->render('beneficiary/index.html.twig', [
            'beneficiaries' => $repository->findBy(['owner' => $this->getUser()], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_beneficiary_new')]
    public function new(Request $request, EntityManagerInterface $em, BeneficiaryRepository $repository): Response
    {
        $beneficiary = new Beneficiary();
        $form = $this->createForm(BeneficiaryType::class, $beneficiary);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $exists = $repository->findOneBy([
                'owner' => $this->getUser(),
                'accountNumber' => $beneficiary->getAccountNumber(),
            ]);

            if ($exists) {
                $this->addFlash('danger', 'Ce bénéficiaire existe déjà.');
            } else {
                $beneficiary->setOwner($this->getUser());
                $beneficiary->setCreatedAt(new \DateTimeImmutable());

                $em->persist($beneficiary);
                $em->flush();

                $this->addFlash('success', 'Bénéficiaire ajouté.');
                return $this->redirectToRoute('app_beneficiary_index');
            }
        }

        return $this->render('beneficiary/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/delete', name: 'app_beneficiary_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Beneficiary $beneficiary, EntityManagerInterface $em): Response
    {
        // Protection IDOR
        if ($beneficiary->getOwner() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // Protection CSRF
        if ($this->isCsrfTokenValid('delete' . $beneficiary->getId(), (string) $request->request->get('_token'))) {
            $em->remove($beneficiary);
            $em->flush();
            $this->addFlash('success', 'Bénéficiaire supprimé.');
        }

        return $this->redirectToRoute('app_beneficiary_index');
    }
}
