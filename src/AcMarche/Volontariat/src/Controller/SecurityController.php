<?php

namespace AcMarche\Volontariat\Controller;

use AcMarche\Volontariat\Mailer\MailerSecurity;
use AcMarche\Volontariat\Security\EmailUniquenessChecker;
use AcMarche\Volontariat\Security\TokenManager;
use DateTime;
use LogicException;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    public function __construct(
        private readonly EmailUniquenessChecker $emailUniquenessChecker,
        private readonly TokenManager $tokenManager,
        private readonly MailerSecurity $mailerSecurity,
        private readonly LoggerInterface $logger,
        #[Target('login_link')]
        private readonly RateLimiterFactoryInterface $loginLinkLimiter,
    ) {
    }

    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser() instanceof UserInterface) {
            return $this->redirectToRoute('volontariat_home');
        }

        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();
        // last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('@Volontariat/security/login.html.twig', ['last_username' => $lastUsername, 'error' => $error]);
    }

    #[Route(path: '/login/link', name: 'app_login_link_request', methods: ['POST'])]
    public function requestLoginLink(Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('login_link', $request->request->getString('_csrf_token'))) {
            $this->addFlash('danger', 'Formulaire expiré, veuillez réessayer.');

            return $this->redirectToRoute('app_login');
        }

        if (!$this->loginLinkLimiter->create($request->getClientIp())->consume()->isAccepted()) {
            $this->addFlash('danger', 'Trop de demandes. Veuillez réessayer dans quelques minutes.');

            return $this->redirectToRoute('app_login');
        }

        $email = trim($request->request->getString('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->addFlash('danger', 'Adresse courriel invalide.');

            return $this->redirectToRoute('app_login');
        }

        // Same message whether the account exists or not, to avoid revealing registered addresses
        $confirmation = 'Si un compte existe avec cette adresse, un lien de connexion vient de vous être envoyé.';

        $user = $this->emailUniquenessChecker->findByEmail($email);
        if (!$user instanceof UserInterface) {
            $this->addFlash('success', $confirmation);

            return $this->redirectToRoute('app_login');
        }

        $expireAt = new DateTime('+1 day');
        $token = $this->tokenManager->generate($user, $expireAt);
        if (!$token) {
            $this->addFlash('danger', 'Le lien pour vous connecter n\'a pas pu être généré.');

            return $this->redirectToRoute('app_login');
        }

        try {
            $this->mailerSecurity->sendLoginLink($user, $token, $expireAt);
            $this->addFlash('success', $confirmation);
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Mail error: '.$e->getMessage());
            $this->addFlash('danger', "Erreur lors de l'envoi du mail. Veuillez réessayer plus tard.");
        }

        return $this->redirectToRoute('app_login');
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
