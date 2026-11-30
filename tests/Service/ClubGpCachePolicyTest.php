<?php

declare(strict_types=1);
namespace App\Tests\Service;
use PHPUnit\Framework\TestCase;
use App\EventSubscriber\ApiCacheHeadersSubscriber;
use Symfony\Component\HttpFoundation\{Request,Response};
use Symfony\Component\HttpKernel\{HttpKernelInterface,KernelEvents};
use Symfony\Component\HttpKernel\Event\ResponseEvent;
final class ClubGpCachePolicyTest extends TestCase
{
    public function testGpAndPrivateAdminPoliciesAndUnchangedLegacy(): void
    {
        foreach(['/api/clubs/21/gp'=>200,'/api/clubs/21/kmp/1'=>304,'/api/user/clubs/21/kmp'=>403,'/api/user/tournament-results/preprocess-club-results'=>400,'/api/organizations'=>200] as $path=>$status){
            $r=Request::create($path);$r->attributes->set('_route','_api_test');$response=new Response('', $status);
            (new ApiCacheHeadersSubscriber())->onKernelResponse(new ResponseEvent($this->createStub(HttpKernelInterface::class),$r,HttpKernelInterface::MAIN_REQUEST,$response));
            if(str_contains($path,'/user/')){self::assertTrue($response->headers->hasCacheControlDirective('no-store'));self::assertTrue($response->headers->hasCacheControlDirective('private'));}
            elseif($path==='/api/organizations'){self::assertSame('86400',$response->headers->getCacheControlDirective('s-maxage'));}
            else{self::assertTrue($response->headers->hasCacheControlDirective('public'));self::assertFalse($response->headers->hasCacheControlDirective('private'));self::assertSame('0',$response->headers->getCacheControlDirective('s-maxage'));self::assertTrue($response->headers->hasCacheControlDirective('must-revalidate'));self::assertFalse($response->headers->hasCacheControlDirective('stale-while-revalidate'));}
        }
    }
}
