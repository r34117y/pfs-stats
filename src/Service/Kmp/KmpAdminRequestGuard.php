<?php

declare(strict_types=1);
namespace App\Service\Kmp;
use App\Entity\User;
use App\Service\UserOrganizationAdminChecker;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Csrf\{CsrfToken,CsrfTokenManagerInterface};
use Symfony\Component\HttpKernel\Exception\{UnauthorizedHttpException,AccessDeniedHttpException};
final readonly class KmpAdminRequestGuard
{
    public function __construct(private Security $security,private UserOrganizationAdminChecker $checker,private RequestStack $requests,private CsrfTokenManagerInterface $csrf){}
    public function user(int $org,bool $mutation=false):User
    {
        $user=$this->security->getUser();if(!$user instanceof User){throw new UnauthorizedHttpException('Session','Authentication required.');}$this->checker->assertOrganizationAdmin($user,$org);
        if($mutation&&!$this->csrf->isTokenValid(new CsrfToken('kmp',(string)$this->requests->getCurrentRequest()?->headers->get('X-CSRF-Token')))){throw new AccessDeniedHttpException('Invalid CSRF token.');}return $user;
    }
    public function token():string{return $this->csrf->getToken('kmp')->getValue();}
}
