<?php

declare(strict_types=1);
namespace App\Tests\Integration;
final class ClubGpSchemaTest extends PfsImportDatabaseTestCase
{
    public function testNullableClassificationAndOwnershipForeignKey():void
    {
        $this->db->insert('organization',['id'=>22,'name'=>'Other','code'=>'OTHER']);
        $this->db->insert('tournament',['id'=>100,'organization_id'=>21,'dt'=>20261101,'fullname'=>'Existing']);
        self::assertNull($this->db->fetchOne('SELECT gp_season_id FROM tournament WHERE id=100'));
        $this->db->insert('club_gp_season',['organization_id'=>22,'start_year'=>2026]);$id=$this->db->fetchOne('SELECT id FROM club_gp_season');
        $this->expectException(\Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException::class);
        $this->db->update('tournament',['gp_season_id'=>$id],['id'=>100]);
    }
    public function testSeasonIsUniquePerClubAndYear():void
    {
        $this->db->insert('club_gp_season',['organization_id'=>21,'start_year'=>2026]);
        $this->expectException(\Doctrine\DBAL\Exception\UniqueConstraintViolationException::class);
        $this->db->insert('club_gp_season',['organization_id'=>21,'start_year'=>2026]);
    }
}
