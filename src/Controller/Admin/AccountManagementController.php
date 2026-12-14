<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AccountManagementController extends AbstractController
{
    #[Route('/admin/account/management', name: 'app_admin_account_management')]
    public function index(): Response
    {
        return $this->render('admin/account_management/index.html.twig', [
            'controller_name' => 'Admin/AccountManagementController',
        ]);
    }
}
