<?php

namespace App\Controller;

use App\Exception\BankingException;
use App\Entity\Account;
use App\Form\AmountType;
use App\Form\TransferType;
use App\Repository\AccountRepository;
use App\Repository\TransactionRepository;
use App\Service\TransactionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/transactions')]
class TransactionController extends AbstractController
{
    #[Route('', name: 'app_transaction_index')]
    public function index(AccountRepository $accounts, TransactionRepository $transactions): Response
    {
        $userAccounts = $accounts->findBy(['owner' => $this->getUser()]);

        return $this->render('transaction/index.html.twig', [
            'transactions' => $transactions->findRecentForAccounts($userAccounts, 50),
            'accounts' => $userAccounts,
        ]);
    }

    #[Route('/transfer', name: 'app_transaction_transfer')]
    public function transfer(Request $request, AccountRepository $accounts, TransactionService $service): Response
    {
        $user = $this->getUser();
        $form = $this->createForm(TransferType::class, null, ['user' => $user]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            $destination = $accounts->findOneBy([
                'accountNumber' => $data['beneficiary']->getAccountNumber(),
            ]);

            if (!$destination) {
                $this->addFlash('danger', 'Ce numéro de compte n\'existe pas dans SecureBank.');
            } else {
                try {
                    $service->transfer(
                        $user,
                        $data['sourceAccount'],
                        $destination,
                        $data['amount'],
                        $data['description']
                    );

                    $this->addFlash('success', 'Virement effectué avec succès.');
                    return $this->redirectToRoute('app_account_show', ['id' => $data['sourceAccount']->getId()]);
                } catch (BankingException $e) {
                    $this->addFlash('danger', $e->getMessage());
                }
            }
        }

        return $this->render('transaction/transfer.html.twig', ['form' => $form]);
    }

    #[Route('/deposit/{id}', name: 'app_transaction_deposit', requirements: ['id' => '\d+'])]
    public function deposit(Account $account, Request $request, TransactionService $service): Response
    {
        return $this->handleAmountOperation($account, $request, 'deposit', 'Dépôt', $service);
    }

    #[Route('/withdraw/{id}', name: 'app_transaction_withdraw', requirements: ['id' => '\d+'])]
    public function withdraw(Account $account, Request $request, TransactionService $service): Response
    {
        return $this->handleAmountOperation($account, $request, 'withdraw', 'Retrait', $service);
    }

    private function handleAmountOperation(
        Account $account,
        Request $request,
        string $operation,
        string $title,
        TransactionService $service
    ): Response {
        // Protection IDOR
        if ($account->getOwner() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(AmountType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            try {
                $service->$operation($this->getUser(), $account, $data['amount'], $data['description']);

                $this->addFlash('success', $title . ' effectué avec succès.');
                return $this->redirectToRoute('app_account_show', ['id' => $account->getId()]);
            } catch (BankingException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('transaction/amount.html.twig', [
            'form' => $form,
            'account' => $account,
            'title' => $title,
        ]);
    }
}
