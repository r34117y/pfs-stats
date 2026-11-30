<?php

declare(strict_types=1);
namespace App\Tests\Api;
final class KmpEndpointTest extends ApiEndpointTestCase
{
    public function testPublicListAndUnknownEdition():void
    {
        $client=self::createApiClient();
        foreach(['application/json','application/ld+json'] as $accept){$r=$client->handle(\Symfony\Component\HttpFoundation\Request::create('/api/clubs/4/kmp',server:['HTTP_ACCEPT'=>$accept]));self::assertSame(200,$r->getStatusCode());self::assertStringStartsWith($accept,$r->headers->get('Content-Type'));$data=json_decode($r->getContent(),true,flags:JSON_THROW_ON_ERROR);self::assertSame(4,$data['organizationId']);self::assertIsArray($data['qualifications']);self::assertStringNotContainsString('csrfToken',$r->getContent());self::assertStringNotContainsString('createdBy',$r->getContent());}
        $r=$client->handle(\Symfony\Component\HttpFoundation\Request::create('/api/clubs/4/kmp/2147483647'));self::assertSame(404,$r->getStatusCode());
    }
}
