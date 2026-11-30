<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Tests\Support\ClubGpHttpDatabaseTestCase;
use App\Service\{DatasetCache,DatasetVersionService};
use App\Service\ClubGp\{GpStandingsCalculator,MutationPublicationService};
use App\Repository\ClubGpReadRepository;
use App\State\Provider\ClubGpProvider;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\{Request,RequestStack};
final class ClubGpHttpCachePublicationTest extends ClubGpHttpDatabaseTestCase
{
    public function testPostCommitFailureAndRecoveryWithoutReimportOrCacheClear():void
    {
        foreach(['22092026_Blubry557_GP1_Dolente','20102026_Blubry561_GP2_Flogopit'] as $dir){$this->importer()->import($this->parsedClub($dir),21,true);}
        $pool=new ArrayAdapter();$version=new DatasetVersionService($pool);$requests=new RequestStack();$requests->push(Request::create('/api/clubs/21/gp'));$provider=new ClubGpProvider(new ClubGpReadRepository($this->db,new GpStandingsCalculator()),new DatasetCache($pool,$version),$version,$requests);$get=fn()=>$provider->provide(new \ApiPlatform\Metadata\Get(uriTemplate:'/clubs/{organizationId}/gp'),['organizationId'=>21]);
        $before=$get();self::assertCount(2,json_decode($before->getContent(),true)['tournaments']);$etag=$before->getEtag();
        $broken=$this->createStub(\Psr\Cache\CacheItemPoolInterface::class);$broken->method('getItem')->willThrowException(new \RuntimeException('Redis unavailable'));
        $r=$this->importHttp('24112026_Blubry566_GP3_Halacha',new DatasetVersionService($broken));self::assertSame(200,$r->getStatusCode());$saved=json_decode($r->getContent(),true);self::assertTrue($saved['persisted']);self::assertTrue($saved['cachePublicationPending']);self::assertSame(3,(int)$this->db->fetchOne('SELECT COUNT(*) FROM tournament'));
        self::assertCount(2,json_decode($get()->getContent(),true)['tournaments']);MutationPublicationService::publish($version);$requests->pop();$requests->push(Request::create('/api/clubs/21/gp',server:['HTTP_IF_NONE_MATCH'=>$etag]));$after=$get();self::assertSame(200,$after->getStatusCode());self::assertNotSame($etag,$after->getEtag());self::assertCount(3,json_decode($after->getContent(),true)['tournaments']);self::assertSame(3,(int)$this->db->fetchOne('SELECT COUNT(*) FROM tournament'));
    }
}
