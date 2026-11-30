<?php

declare(strict_types=1);
namespace App\Tests\Service;
use App\Entity\{ClubGpSeason,KmpQualification,KmpAvailability,KmpQualificationAudit,PfsSourceCoverage};
use PHPUnit\Framework\TestCase;
use Symfony\Component\VarExporter\ProxyHelper;
final class ClubGpDoctrineProxyTest extends TestCase
{
    public function testMappedEntitiesSupportTheProductionLazyGhostGenerator():void
    {
        foreach([ClubGpSeason::class,KmpQualification::class,KmpAvailability::class,KmpQualificationAudit::class,PfsSourceCoverage::class] as $entity){
            // Production warmup generates these eagerly; test/dev normally generate on demand.
            self::assertNotEmpty(ProxyHelper::generateLazyGhost(new \ReflectionClass($entity)),$entity);
        }
    }
}
