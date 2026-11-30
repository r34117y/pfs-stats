<?php

declare(strict_types=1);
namespace App\State\Provider;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\KmpQualificationRepository;
use App\Service\Kmp\KmpAdminRequestGuard;
use Symfony\Component\HttpFoundation\JsonResponse;
final readonly class KmpConfigurationProvider implements ProviderInterface
{
 public function __construct(private KmpQualificationRepository $repository,private KmpAdminRequestGuard $guard,private \Symfony\Component\HttpFoundation\RequestStack $requests){}
 public function provide(Operation $operation,array $uriVariables=[],array $context=[]):JsonResponse{$org=(int)$uriVariables['organizationId'];$this->guard->user($org);return \App\Http\ClubClassificationResponse::create(['organizationId'=>$org,'qualifications'=>$this->repository->list($org),'csrfToken'=>$this->guard->token()],$this->requests->getCurrentRequest(),'KmpConfiguration');}
}
