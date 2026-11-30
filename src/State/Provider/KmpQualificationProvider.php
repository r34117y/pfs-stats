<?php

declare(strict_types=1);
namespace App\State\Provider;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\KmpQualificationRepository;
use App\Service\Kmp\KmpQualificationReadService;
use App\Service\{DatasetCache,DatasetVersionService};
use Symfony\Component\HttpFoundation\{JsonResponse,RequestStack};
final readonly class KmpQualificationProvider implements ProviderInterface
{
    public function __construct(private KmpQualificationRepository $repository,private KmpQualificationReadService $reader,private DatasetCache $cache,private DatasetVersionService $version,private RequestStack $requests){}
    public function provide(Operation $operation,array $uriVariables=[],array $context=[]):JsonResponse
    {
        $org=(int)$uriVariables['organizationId'];$id=isset($uriVariables['qualificationId'])?(int)$uriVariables['qualificationId']:null;
        $revision=$id!==null?$this->repository->get($org,$id)['revision']:0;
        $data=$this->cache->get('api.kmp.'.($id===null?'list':'result').'.v1.'.$org.'.'.($id??'all').'.'.$revision,fn()=>$id===null?['organizationId'=>$org,'qualifications'=>array_map(fn($q)=>array_intersect_key($q,array_flip(['id','name','revision'])),$this->repository->list($org))]:$this->reader->read($org,$id));
        $r=\App\Http\ClubClassificationResponse::create($data,$this->requests->getCurrentRequest(),'KmpQualification');$r->setEtag(hash('sha256',$this->version->getVersion().$r->getContent()));if($request=$this->requests->getCurrentRequest()){$r->isNotModified($request);}return $r;
    }
}
