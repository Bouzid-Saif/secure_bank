<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class UserManagementController extends AbstractController
{
    #[Route('/admin/user/management', name: 'app_admin_user_management')]
    public function index(): Response
    {
        return $this->render('admin/user_management/index.html.twig', [
            'controller_name' => 'Admin/UserManagementController',
        ]);
    }
}
