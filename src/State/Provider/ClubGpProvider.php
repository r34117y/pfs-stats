<?php

declare(strict_types=1);
namespace App\State\Provider;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Repository\ClubGpReadRepository;
use App\Service\{DatasetCache,DatasetVersionService};
use Symfony\Component\HttpFoundation\{JsonResponse,RequestStack};
final readonly class ClubGpProvider implements ProviderInterface
{
    public function __construct(private ClubGpReadRepository $repository,private DatasetCache $cache,private DatasetVersionService $version,private RequestStack $requests) {}
    public function provide(Operation $operation,array $uriVariables=[],array $context=[]): JsonResponse
    {
        $org=(int)($uriVariables['organizationId']??0);$request=$this->requests->getCurrentRequest();$season=$request?->query->get('season');$list=str_ends_with($operation->getUriTemplate(),'/seasons');
        $data=$this->cache->get('api.club_gp.'.($list?'seasons':'standings').'.v1.'.$org.'.'.($season??'latest'),fn()=>$list?$this->repository->seasons($org):$this->repository->standings($org,$season));
        $response=\App\Http\ClubClassificationResponse::create($data,$request,'ClubGp');$response->setEtag(hash('sha256',$this->version->getVersion().$response->getContent()));if($request){$response->isNotModified($request);}return $response;
    }
}
