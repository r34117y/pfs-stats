<?php

declare(strict_types=1);
namespace App\Tests\Api;
final class ClubGpEndpointTest extends ApiEndpointTestCase
{
    public function testRepresentationsValidationAndConditionalRequests():void
    {
        $client=self::createApiClient();
        foreach(['application/json','application/ld+json'] as $accept){
            $r=$client->handle(\Symfony\Component\HttpFoundation\Request::create('/api/clubs/4/gp',server:['HTTP_ACCEPT'=>$accept]));self::assertSame(200,$r->getStatusCode());self::assertStringStartsWith($accept,$r->headers->get('Content-Type'));$data=json_decode($r->getContent(),true,flags:JSON_THROW_ON_ERROR);self::assertSame(4,$data['organizationId']);self::assertIsArray($data['rows']);self::assertNotEmpty($data['rows']);foreach(['winRatio','smallPointsAverage'] as $stat){$exact=$data['rows'][0]['statistics'][$stat];self::assertIsString($exact['numerator']);self::assertIsString($exact['denominator']);self::assertMatchesRegularExpression('/^-?\d+\.\d{2}$/',$exact['display']);}self::assertArrayHasKey('completeness',$data);self::assertTrue($r->headers->hasCacheControlDirective('must-revalidate'));
            $etag=$r->headers->get('ETag');$r=$client->handle(\Symfony\Component\HttpFoundation\Request::create('/api/clubs/4/gp',server:['HTTP_IF_NONE_MATCH'=>$etag,'HTTP_ACCEPT'=>$accept]));self::assertSame(304,$r->getStatusCode());
        }
        foreach(['/api/clubs/4/gp?season=wrong'=>400,'/api/clubs/2147483647/gp'=>404,'/api/clubs/4/gp/seasons'=>200,'/api/clubs/4/gp?season=1900-1901'=>200] as $url=>$status){$r=$client->handle(\Symfony\Component\HttpFoundation\Request::create($url));self::assertSame($status,$r->getStatusCode(),$url);}
    }
}
