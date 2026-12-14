<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SecurityMonitoringController extends AbstractController
{
    #[Route('/admin/security/monitoring', name: 'app_admin_security_monitoring')]
    public function index(): Response
    {
        return $this->render('admin/security_monitoring/index.html.twig', [
            'controller_name' => 'Admin/SecurityMonitoringController',
        ]);
    }
}
