<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use Doctrine\DBAL\Schema\Schema;
use Psr\Log\NullLogger;
final class ClubGpKmpMigrationTest extends PfsImportDatabaseTestCase
{
    private function migrate(string $class,string $direction):void
    {
        require_once dirname(__DIR__,2).'/migrations/'.substr($class,strrpos($class,'\\')+1).'.php';
        $m=new $class($this->db,new NullLogger());$m->$direction(new Schema());foreach($m->getSql() as $query){$this->db->executeStatement($query->getStatement(),$query->getParameters(),$query->getTypes());}
    }
    public function testUpPreservesExistingTournamentAndOldQueriesRemainUsable():void
    {
        $this->db->beginTransaction();
        $this->migrate('DoctrineMigrations\\Version20261130000200','down');$this->migrate('DoctrineMigrations\\Version20261130000100','down');
        $this->db->insert('tournament',['id'=>100,'organization_id'=>21,'dt'=>20261101,'fullname'=>'Before GP']);
        $before=$this->db->fetchAssociative('SELECT id,organization_id,dt,fullname,series_id FROM tournament WHERE id=100');
        $this->migrate('DoctrineMigrations\\Version20261130000100','up');$this->migrate('DoctrineMigrations\\Version20261130000200','up');
        self::assertSame($before,$this->db->fetchAssociative('SELECT id,organization_id,dt,fullname,series_id FROM tournament WHERE id=100'));self::assertNull($this->db->fetchOne('SELECT gp_season_id FROM tournament WHERE id=100'));
        foreach(['kmp_qualification','kmp_availability','kmp_qualification_audit','pfs_source_coverage'] as $table){self::assertSame(0,(int)$this->db->fetchOne('SELECT COUNT(*) FROM '.$table));}
        $this->db->rollBack();
        self::assertNotFalse($this->db->fetchOne("SELECT to_regclass('club_gp_season')"));
    }
}
