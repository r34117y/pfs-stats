<?php

declare(strict_types=1);
namespace App\State\Processor;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Repository\KmpQualificationRepository;
use App\Service\Kmp\{KmpConfigurationService,KmpAdminRequestGuard};
use App\Service\{DatasetVersionService,ClubGp\MutationPublicationService};
use Symfony\Component\HttpFoundation\{JsonResponse,RequestStack};
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
final readonly class KmpAvailabilityProcessor implements ProcessorInterface
{
 public function __construct(private KmpConfigurationService $service,private KmpQualificationRepository $repository,private KmpAdminRequestGuard $guard,private RequestStack $requests,private DatasetVersionService $version){}
 public function process(mixed $data,Operation $operation,array $uriVariables=[],array $context=[]):JsonResponse
 {
  $org=(int)$uriVariables['organizationId'];$id=(int)$uriVariables['qualificationId'];$this->repository->get($org,$id);$user=$this->guard->user($org,true);
  try{$input=$this->requests->getCurrentRequest()->toArray();}catch(\Throwable){throw new BadRequestHttpException('Invalid JSON.');}
  if(array_diff(array_keys($input),['unavailable','expectedRevision'])||!is_bool($input['unavailable']??null)||!is_int($input['expectedRevision']??null)){throw new BadRequestHttpException('unavailable boolean and expectedRevision integer are required.');}
  $r=$this->service->availability($org,$id,(int)$uriVariables['playerId'],$input['unavailable'],$input['expectedRevision'],$user->getId());$r+=MutationPublicationService::publish($this->version,$r['changed']);$r['message']='Zapisano dostępność zawodnika.';if($r['cachePublicationPending']){$r['message'].=' Dane są zapisane; uruchom app:cache:refresh-after-import.';}return \App\Http\ClubClassificationResponse::create($r,$this->requests->getCurrentRequest(),'KmpConfiguration');
 }
}
