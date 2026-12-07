<?php

namespace AcMarche\Volontariat\Mailer;

use AcMarche\Volontariat\Entity\Association;
use AcMarche\Volontariat\Entity\Volontaire;
use DateTimeInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Security\Core\User\UserInterface;

class MailerSecurity
{
    use MailerTrait;

    public function __construct(
        private MailerInterface $mailer,
        #[Autowire('%env(VOLONTARIAT_MAILER_FROM)%')]
        private string $from
    ) {
    }

    /**
     * Lors de la création du compte.
     *
     * @throws TransportExceptionInterface
     */
    public function sendWelcomeVoluntary(Volontaire $volontaire, string $password, string $tokenValue): void
    {
        $templatedEmail = (new TemplatedEmail())
            ->from($this->from)
            ->to(new Address($volontaire->email))
            ->bcc(new Address($this->from))
            ->subject('Bienvenue sur la plate-forme du volontariat')
            ->htmlTemplate('@Volontariat/emails/_welcome_voluntary.html.twig')
            ->context(
                array_merge($this->defaultParams(), [
                    'voluntary' => $volontaire,
                    'password' => $password,
                    'token' => $tokenValue,
                ])
            );

        $this->mailer->send($templatedEmail);
    }

    /**
     * Lors de la création du compte.
     *
     * @throws TransportExceptionInterface
     */
    public function sendWelcomeAssociation(Association $association, string $password, string $tokenValue): void
    {
        $templatedEmail = (new TemplatedEmail())
            ->from($this->from)
            ->to(new Address($association->email))
            ->bcc(new Address($this->from))
            ->subject('Bienvenue sur la plate-forme du volontariat')
            ->htmlTemplate('@Volontariat/emails/_welcome_association.html.twig')
            ->context(
                array_merge($this->defaultParams(), [
                    'association' => $association,
                    'password' => $password,
                    'token' => $tokenValue,
                ])
            );

        $this->mailer->send($templatedEmail);
    }

    /**
     * @throws TransportExceptionInterface
     */
    public function sendRequestNewPassword(UserInterface $user, string $tokenValue): void
    {
        $templatedEmail = (new TemplatedEmail())
            ->from($this->from)
            ->to(new Address($user->getUserIdentifier()))
            ->subject('Lien de connection sur la plate-forme du volontariat')
            ->htmlTemplate('@Volontariat/emails/_lost_password.html.twig')
            ->context(
                array_merge($this->defaultParams(), [
                    'user' => $user,
                    'token' => $tokenValue,
                ])
            );

        $this->mailer->send($templatedEmail);
    }

    /**
     * Lien de connexion automatique demandé depuis la page de login.
     *
     * @throws TransportExceptionInterface
     */
    public function sendLoginLink(UserInterface $user, string $tokenValue, DateTimeInterface $expireAt): void
    {
        $templatedEmail = (new TemplatedEmail())
            ->from($this->from)
            ->to(new Address($user->getUserIdentifier()))
            ->subject('Votre lien de connexion à la plate-forme du volontariat')
            ->htmlTemplate('@Volontariat/emails/_login_link.html.twig')
            ->context(
                array_merge($this->defaultParams(), [
                    'user' => $user,
                    'token' => $tokenValue,
                    'expireAt' => $expireAt,
                ])
            );

        $this->mailer->send($templatedEmail);
    }
}
