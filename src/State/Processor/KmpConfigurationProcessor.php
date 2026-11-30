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
final readonly class KmpConfigurationProcessor implements ProcessorInterface
{
 public function __construct(private KmpConfigurationService $service,private KmpQualificationRepository $repository,private KmpAdminRequestGuard $guard,private RequestStack $requests,private DatasetVersionService $version){}
 public function process(mixed $data,Operation $operation,array $uriVariables=[],array $context=[]):JsonResponse
 {
  $org=(int)$uriVariables['organizationId'];$id=isset($uriVariables['qualificationId'])?(int)$uriVariables['qualificationId']:null;if($id!==null){$this->repository->get($org,$id);}$user=$this->guard->user($org,true);
  try{$input=$this->requests->getCurrentRequest()->toArray();}catch(\Throwable){throw new BadRequestHttpException('Invalid JSON.');}
  $r=$this->service->save($org,$id,$input,$user->getId());$r+=MutationPublicationService::publish($this->version,$r['changed']);$r['message']='Zapisano ustawienia kwalifikacji.';if($r['cachePublicationPending']){$r['message'].=' Dane są zapisane; uruchom app:cache:refresh-after-import.';}
  return \App\Http\ClubClassificationResponse::create($r,$this->requests->getCurrentRequest(),'KmpConfiguration',$id===null?201:200);
 }
}
