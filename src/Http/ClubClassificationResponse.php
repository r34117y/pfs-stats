<?php

declare(strict_types=1);
namespace App\Http;
use Symfony\Component\HttpFoundation\{JsonResponse,Request};
/** Keep cached domain projections independent from negotiated transport metadata. */
final class ClubClassificationResponse
{
    public static function create(array $data,?Request $request,string $resource,int $status=200):JsonResponse
    {
        $jsonld=$request?->getPreferredFormat('json')==='jsonld';
        if($jsonld){$data=['@context'=>'/api/contexts/'.$resource,'@id'=>$request?->getRequestUri(),'@type'=>$resource]+$data;}
        $response=new JsonResponse($data,$status);$response->setVary('Accept');
        if($jsonld){$response->headers->set('Content-Type','application/ld+json');}
        return $response;
    }
}
