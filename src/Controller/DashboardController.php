<?php

namespace App\Controller;

use App\Repository\AccountRepository;
use App\Repository\TransactionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;


#[IsGranted('ROLE_USER')]

final class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(AccountRepository $accounts, TransactionRepository $transactions): Response
    {
        $user = $this->getUser();
        $userAccounts = $accounts->findBy(['owner' => $user]);
        return $this->render('dashboard/index.html.twig', [
            'controller_name' => 'DashboardController',
            'accounts' => $userAccounts,
            'recentTransactions' => $transactions->findRecentForAccounts($userAccounts, 5),
        ]);
    }
}
