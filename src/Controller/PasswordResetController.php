<?php

namespace App\Controller;

use App\Security\PasswordChangeValidator;
use App\Security\PasswordResetRequestLimiter;
use App\Security\PasswordResetService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PasswordResetController extends AbstractController
{
    private const SESSION_TOKEN = 'password_reset_token';

    #[Route('/reset-password', name: 'app_reset_password_request', methods: ['GET', 'POST'])]
    public function request(Request $request, PasswordResetService $reset, PasswordResetRequestLimiter $limiter): Response
    {
        $errors = [];
        $email = trim($request->request->getString('email'));
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('request_password_reset', $request->request->getString('_csrf_token'))) {
                $errors[] = 'Formularz wygasł. Spróbuj ponownie.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
                $errors[] = 'Podaj poprawny adres e-mail.';
            }
            if ([] === $errors) {
                if ($limiter->accept($request->getClientIp() ?? 'unknown', $email)) {
                    $reset->request($email);
                }

                return $this->privateResponse($this->redirectToRoute('app_reset_password_sent'));
            }
        }

        return $this->privateResponse($this->render('security/request_password_reset.html.twig', ['errors' => $errors, 'email' => $email]));
    }

    #[Route('/reset-password/sent', name: 'app_reset_password_sent', methods: ['GET'])]
    public function sent(): Response
    {
        return $this->privateResponse($this->render('security/password_reset_sent.html.twig'));
    }

    #[Route('/reset-password/token/{token}', name: 'app_reset_password_token', methods: ['GET'])]
    public function token(string $token, Request $request, PasswordResetService $reset): Response
    {
        $request->getSession()->remove(self::SESSION_TOKEN);
        if (!$reset->isValid($token)) {
            return $this->invalidLink();
        }

        $request->getSession()->set(self::SESSION_TOKEN, $token);

        // Remove the token from the address bar before rendering a page with assets.
        return $this->privateResponse($this->redirectToRoute('app_reset_password_new'));
    }

    #[Route('/reset-password/new', name: 'app_reset_password_new', methods: ['GET', 'POST'])]
    public function newPassword(Request $request, PasswordResetService $reset, PasswordChangeValidator $validator): Response
    {
        $token = (string) $request->getSession()->get(self::SESSION_TOKEN, '');
        if (!$reset->isValid($token)) {
            $request->getSession()->remove(self::SESSION_TOKEN);

            return $this->invalidLink();
        }

        $errors = [];
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('reset_password_'.$token, $request->request->getString('_csrf_token'))) {
                $errors[] = 'Formularz wygasł. Spróbuj ponownie.';
            }
            $password = $request->request->getString('password');
            $errors = [...$errors, ...$validator->validate($password, $request->request->getString('password_confirmation'))];
            if ([] === $errors) {
                $request->getSession()->remove(self::SESSION_TOKEN);
                if (!$reset->reset($token, $password)) {
                    return $this->invalidLink();
                }

                $this->addFlash('success', 'Hasło zostało zmienione. Możesz się zalogować.');

                return $this->privateResponse($this->redirectToRoute('app_login'));
            }
        }

        return $this->privateResponse($this->render('security/change_password.html.twig', [
            'errors' => $errors,
            'subtitle' => 'Ustaw nowe hasło do swojego konta.',
            'form_route' => 'app_reset_password_new',
            'csrf_id' => 'reset_password_'.$token,
        ]));
    }

    private function invalidLink(): Response
    {
        return $this->privateResponse($this->render('security/password_reset_invalid.html.twig', [], new Response(status: Response::HTTP_BAD_REQUEST)));
    }

    private function privateResponse(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
