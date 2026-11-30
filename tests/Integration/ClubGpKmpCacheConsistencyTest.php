<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Service\{DatasetCache,DatasetVersionService,ClubGp\MutationPublicationService};
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
final class ClubGpKmpCacheConsistencyTest extends TestCase
{
    public function testSnapshotStartingBeforeMutationCannotPoisonNewVersion():void
    {
        $pool=new ArrayAdapter();$version=new DatasetVersionService($pool);$version->bumpVersion('old');$cache=new DatasetCache($pool,$version);
        self::assertSame('old snapshot',$cache->get('gp',function()use($version){$version->bumpVersion('new');return 'old snapshot';}));
        self::assertSame('new snapshot',$cache->get('gp',fn()=>'new snapshot'));self::assertSame('new snapshot',$cache->get('gp',fn()=>'wrong'));self::assertSame('new',$version->getVersion());
    }
    public function testRedisFailureAfterCommitIsReportedAndRecoveryPublishesNewVersion():void
    {
        $pool=new ArrayAdapter();$version=new DatasetVersionService($pool);$version->bumpVersion('before');
        $brokenPool=$this->createStub(\Psr\Cache\CacheItemPoolInterface::class);$brokenPool->method('getItem')->willThrowException(new \RuntimeException('Redis offline'));$failing=new DatasetVersionService($brokenPool);
        self::assertSame(['persisted'=>true,'cachePublicationPending'=>true],MutationPublicationService::publish($failing));self::assertSame('before',$version->getVersion());self::assertFalse(MutationPublicationService::publish($version)['cachePublicationPending']);self::assertNotSame('before',$version->getVersion());
    }
}
