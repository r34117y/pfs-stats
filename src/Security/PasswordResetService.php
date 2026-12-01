<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\PasswordResetRepository;
use App\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

final class PasswordResetService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordResetRepository $tokens,
        private readonly MailerInterface $mailer,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly UrlGeneratorInterface $urls,
        private readonly Environment $twig,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(MAILER_FROM)%')] private readonly string $sender,
        #[Autowire('%env(APP_PUBLIC_URL)%')] private readonly string $publicUrl,
    ) {
    }

    public function request(string $email): void
    {
        $user = $this->users->findOneBy(['email' => mb_strtolower(trim($email))]);
        if (!$user instanceof User) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $this->tokens->issue($user->getId(), $hash);
        // A configured origin prevents attacker-controlled Host headers in emailed URLs.
        $url = rtrim($this->publicUrl, '/').$this->urls->generate('app_reset_password_token', ['token' => $token]);
        $message = (new Email())
            ->from(new Address($this->sender, 'Statystyki Scrabble'))
            ->to((string) $user->getEmail())
            ->subject('Statystyki Scrabble — zmiana hasła')
            ->text($this->twig->render('security/reset_password_email.txt.twig', ['reset_url' => $url]))
            ->html($this->twig->render('security/reset_password_email.html.twig', ['reset_url' => $url]));

        try {
            $this->mailer->send($message);
        } catch (TransportExceptionInterface) {
            $this->tokens->revoke($hash);
            // Do not log recipient addresses, reset links or SMTP credentials.
            $this->logger->error('Password reset email delivery failed.');
        }
    }

    public function isValid(string $token): bool
    {
        return $this->isWellFormed($token) && null !== $this->tokens->findUserId(hash('sha256', $token));
    }

    public function reset(string $token, string $password): bool
    {
        if (!$this->isWellFormed($token)) {
            return false;
        }

        $hash = hash('sha256', $token);
        $id = $this->tokens->findUserId($hash);
        $user = null === $id ? null : $this->users->find($id);
        if (!$user instanceof User) {
            return false;
        }

        return $this->tokens->consume($hash, $this->passwordHasher->hashPassword($user, $password));
    }

    private function isWellFormed(string $token): bool
    {
        return 1 === preg_match('/\A[a-f0-9]{64}\z/D', $token);
    }
}
