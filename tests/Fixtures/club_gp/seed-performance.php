<?php
/** Explicitly seed only a disposable copy. Keeps all other clubs intact. */
require dirname(__DIR__,3).'/vendor/autoload.php';
$url=getenv('GP_PERFORMANCE_DATABASE_URL');if(!$url||!str_ends_with((string)parse_url($url,PHP_URL_PATH),'_test')){throw new RuntimeException('An explicit disposable GP_PERFORMANCE_DATABASE_URL is required.');}
error_reporting(E_ALL&~E_DEPRECATED);$db=Doctrine\DBAL\DriverManager::getConnection(['url'=>$url]);
$db->transactional(function()use($db){
    $code=$db->fetchOne('SELECT code FROM organization WHERE id=9999');if($code!==false&&$code!=='GP_PERF'){throw new RuntimeException('Reserved fixture organization is occupied.');}
    $db->executeStatement("INSERT INTO organization(id,code,name) VALUES(9999,'GP_PERF','GP performance fixture') ON CONFLICT(id) DO NOTHING");
    $sid=$db->fetchOne('SELECT id FROM club_gp_season WHERE organization_id=9999 AND start_year=2026');if(!$sid){$sid=$db->fetchOne('INSERT INTO club_gp_season(organization_id,start_year) VALUES(9999,2026) RETURNING id');}
    for($p=1;$p<=100;$p++){$id=900000+$p;$old=$db->fetchOne('SELECT slug FROM player WHERE id=?',[$id]);if($old!==false&&$old!=='gp-performance-'.$p){throw new RuntimeException('Reserved fixture player is occupied.');}$db->executeStatement('INSERT INTO player(id,name_show,name_alph,slug) VALUES(?,?,?,?) ON CONFLICT(id) DO NOTHING',[$id,'Performance Person '.$p,'Person Performance '.$p,'gp-performance-'.$p]);$db->executeStatement('INSERT INTO player_organization(player_id,organization_id) VALUES(?,9999) ON CONFLICT DO NOTHING',[$id]);}
    for($i=1;$i<=9;$i++){
        $tid=900000+$i;$owner=$db->fetchOne('SELECT organization_id FROM tournament WHERE id=?',[$tid]);if($owner!==false&&(int)$owner!==9999){throw new RuntimeException('Reserved fixture tournament is occupied.');}
        $db->executeStatement('INSERT INTO tournament(id,organization_id,dt,fullname,gp_season_id) VALUES(?,9999,?,?,?) ON CONFLICT(id) DO NOTHING',[$tid,20260900+$i,'GP performance '.$i,$sid]);
        $db->executeStatement('DELETE FROM tournament_game WHERE organization_id=9999 AND tournament_id=?',[$tid]);$db->executeStatement('DELETE FROM tournament_result WHERE organization_id=9999 AND tournament_id=?',[$tid]);
        $rotation=range(1,100);for($round=1;$round<=5;$round++){for($table=0;$table<50;$table++){$a=$rotation[$table];$b=$rotation[99-$table];$x=300+(($a*13+$round*31+$i*7)%180);$y=300+(($b*13+$round*31+$i*7)%180);foreach([[$a,$b,$x,$y],[$b,$a,$y,$x]] as [$one,$two,$score,$opponent]){$db->insert('tournament_game',['organization_id'=>9999,'tournament_id'=>$tid,'player1_id'=>900000+$one,'player2_id'=>900000+$two,'round_no'=>$round,'table_no'=>$table+1,'result1'=>$score,'result2'=>$opponent]);}}$last=array_pop($rotation);array_splice($rotation,1,0,[$last]);}
        for($p=1;$p<=100;$p++){$db->insert('tournament_result',['organization_id'=>9999,'tournament_id'=>$tid,'player_id'=>900000+$p,'place'=>$p,'games'=>5]);}
    }
});echo "Seeded 100 players, 9 GP, 5 rounds each: 4500 player perspectives. Publish the dedicated dataset version before measuring.\n";
