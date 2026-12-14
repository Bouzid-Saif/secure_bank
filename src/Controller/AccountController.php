<?php

namespace App\Controller;

use App\Repository\AccountRepository;
use App\Repository\TransactionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Account;


#[
    IsGranted('ROLE_USER')
]
#[Route('/accounts')]
final class AccountController extends AbstractController
{

    #[Route('', name: 'app_account', methods: ['GET'])]
    public function index(AccountRepository $accounts): Response
    {
        return $this->render('account/index.html.twig', [
            'controller_name' => 'AccountController',
            'accounts' => $accounts->findBy(['owner' => $this->getUser()])
        ]);
    }
    #[Route('/{id}', name: 'app_account_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, AccountRepository $accounts, TransactionRepository $transactions): Response
    {
        $account = $accounts->findOneBy(['id' => $id, 'owner' => $this->getUser()]);
        if (!$account) {
            throw $this->createNotFoundException('Account not found.');
        }
        if ($account->getOwner() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You do not have access to this account.');
        }
        return $this->render('account/show.html.twig', [
            'account' => $account,
            'transactions' => $transactions->findByAccount($account),
        ]);
    }
}
