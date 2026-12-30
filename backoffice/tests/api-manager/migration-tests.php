<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__,2).'/outils/commun.php';if(pme_env()!=='test')exit(1);pme_wordpress();if(!str_ends_with(DB_NAME,'_test'))throw new RuntimeException('Not a disposable lab');
global $wpdb;$t=PME_API_Manager::table();$backup=$t.'_fixture_'.bin2hex(random_bytes(3));$n=0;
function verified(bool $ok,string $label):void{global $n;if(!$ok)throw new RuntimeException('FAIL '.$label);++$n;echo "OK $label\n";}
if($wpdb->query("RENAME TABLE $t TO $backup")===false)throw new RuntimeException('lab rename');
try{
 if($wpdb->query("CREATE TABLE $t (id bigint unsigned NOT NULL AUTO_INCREMENT,name varchar(120) NOT NULL,endpoint varchar(1000) NOT NULL,secret text NOT NULL,enabled tinyint NOT NULL DEFAULT 1,version bigint unsigned NOT NULL DEFAULT 1,status varchar(30) NOT NULL DEFAULT 'pending',http_code int NOT NULL DEFAULT 0,checked_at bigint unsigned NOT NULL DEFAULT 0,next_due bigint unsigned NOT NULL DEFAULT 0,lease varchar(64) NOT NULL DEFAULT '',PRIMARY KEY(id),KEY due(enabled,next_due)) ENGINE=InnoDB")===false)throw new RuntimeException('lab legacy');
 $wpdb->insert($t,['name'=>'Legacy fixture','endpoint'=>'https://api.example.com/status','secret'=>PME_API_Security::encrypt('legacy-fixture',PME_API_Manager::key()),'enabled'=>1]);$id=(int)$wpdb->insert_id;delete_option('pme_api_schema');PME_API_Manager::activate();$r=PME_API_Manager::get($id);
 verified((bool)$r,'legacy row retained');verified((int)$r['enabled']===0&&$r['status']==='pending','legacy API disabled for verification');verified($r['auth_kind']==='bearer'&&PME_API_Manager::decrypt($r)==='legacy-fixture','legacy encrypted credential preserved');
 PME_API_Manager::save(['id'=>$id,'version'=>(int)$r['version'],'name'=>'Legacy fixture','endpoint'=>$r['endpoint'],'auth_kind'=>'bearer'],1);$r=PME_API_Manager::get($id);verified(str_starts_with($r['secret'],'v2:')&&PME_API_Manager::decrypt($r)==='legacy-fixture','legacy token migrated to context-bound encryption');
 verified(get_option('pme_api_schema')===PME_API_Manager::SCHEMA,'schema version persisted');PME_API_Manager::activate();verified((int)PME_API_Manager::get($id)['enabled']===0,'reactivation retains registry');verified(!wp_next_scheduled(PME_API_Manager::CRON),'no WordPress cron after reactivation');
 $wpdb->update($t,['enabled'=>1],['id'=>$id]);update_option('pme_api_schema','2',false);PME_API_Manager::upgrade();verified((int)PME_API_Manager::get($id)['enabled']===1&&get_option('pme_api_schema')===PME_API_Manager::SCHEMA,'schema 2 upgraded, availability API stays active');
 // Schéma 3 de la version 0.3.0 : alerte en attente, copie de données sans version de contrat, copie avec version.
 $a=PME_API_Manager::alertsTable();$wpdb->query("ALTER TABLE $t ADD COLUMN alert_pending varchar(16) NOT NULL DEFAULT '',ADD COLUMN alert_due bigint unsigned NOT NULL DEFAULT 0,ADD COLUMN alert_lease varchar(64) NOT NULL DEFAULT '',ADD KEY alerts (alert_due)");
 $wpdb->update($t,['incident'=>1,'incident_id'=>'','alert_pending'=>'incident'],['id'=>$id]);$j=[];foreach(['','v1'] as $v){$wpdb->insert($t,['name'=>'Json fixture','endpoint'=>'https://api.example.com/x','secret'=>'','mode'=>'json','json_field'=>'items','service_version'=>$v,'enabled'=>1,'status'=>'healthy','snapshot'=>'v2:ancien','snapshot_identity'=>str_repeat('a',64),'snapshot_at'=>time()]);$j[]=(int)$wpdb->insert_id;}
 update_option('pme_api_schema','3',false);PME_API_Manager::upgrade();PME_API_Manager::activate();
 verified((int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $a WHERE api_id=%d AND kind='incident' AND state='pending'",$id))===1,'pending 0.3.0 alert moved once');verified(PME_API_Manager::get($id)['incident_id']!=='','open incident receives an identifier');verified(!array_key_exists('alert_pending',PME_API_Manager::get($id)),'old alert columns removed');
 [$x,$y]=[PME_API_Manager::get($j[0]),PME_API_Manager::get($j[1])];verified((int)$x['enabled']===0&&$x['snapshot']===null,'data copy without contract version stopped');verified((int)$y['enabled']===1&&$y['snapshot']===null&&(int)$y['next_due']===0&&PME_API_Manager::snapshot($j[1])===null,'versioned data copy kept, old data erased, refreshed at once');
 $wpdb->query($wpdb->prepare("DELETE FROM $a WHERE api_id=%d AND kind='incident' AND attempts=0",$id));echo "PASS: $n migration checks\n";
}finally{ // Base de test seulement : la table d'essai est retirée, la table d'origine remise en place.
 $wpdb->query("DROP TABLE IF EXISTS $t");$wpdb->query("RENAME TABLE $backup TO $t");}
