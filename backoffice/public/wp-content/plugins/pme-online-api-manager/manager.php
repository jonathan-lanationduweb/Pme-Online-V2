<?php
declare(strict_types=1);
if(!defined('ABSPATH'))exit;
final class PME_API_Manager {
 const CAP='pme_manage_apis', VIEW='pme_view_apis', CRON='pme_api_manager_check', SCHEMA='4';
 static function table():string{global $wpdb;return $wpdb->prefix.'pme_api_registry';}
 static function events():string{global $wpdb;return $wpdb->prefix.'pme_api_events';}
 static function alertsTable():string{global $wpdb;return $wpdb->prefix.'pme_api_alerts';}
 static function schedules(array $s):array{$s['pme_api_minute']=['interval'=>60,'display'=>'PME API : 1 minute'];return $s;}
 static function upgrade():void{ // Deux processus peuvent arriver ensemble : un seul migre.
  if(get_option('pme_api_schema')===self::SCHEMA)return;global $wpdb;$k=$wpdb->prefix.'pme_api_schema';if((int)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,30)',$k))!==1)return;
  try{wp_cache_delete('pme_api_schema','options');wp_cache_delete('notoptions','options');if(get_option('pme_api_schema')!==self::SCHEMA)self::activate();}finally{$wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$k));}
 }
 static function activate():void{
  if(!extension_loaded('curl')||!extension_loaded('sodium'))wp_die('Extensions PHP cURL et sodium requises.');
  global $wpdb;require_once ABSPATH.'wp-admin/includes/upgrade.php';$t=self::table();$e=self::events();$c=$wpdb->get_charset_collate();
  dbDelta("CREATE TABLE $t (
   id bigint unsigned NOT NULL AUTO_INCREMENT,
   name varchar(120) NOT NULL,
   provider varchar(120) NOT NULL DEFAULT '',
   purpose varchar(200) NOT NULL DEFAULT '',
   environment varchar(12) NOT NULL DEFAULT 'test',
   endpoint varchar(1000) NOT NULL,
   secret text NOT NULL,
   auth_kind varchar(12) NOT NULL DEFAULT 'none',
   mode varchar(12) NOT NULL DEFAULT 'health',
   json_field varchar(120) NOT NULL DEFAULT '',
   json_type varchar(12) NOT NULL DEFAULT 'array',
   interval_sec int unsigned NOT NULL DEFAULT 900,
   enabled tinyint NOT NULL DEFAULT 0,
   archived tinyint NOT NULL DEFAULT 0,
   requested tinyint NOT NULL DEFAULT 0,
   version bigint unsigned NOT NULL DEFAULT 1,
   verified_version bigint unsigned NOT NULL DEFAULT 0,
   status varchar(30) NOT NULL DEFAULT 'pending',
   http_code int NOT NULL DEFAULT 0,
   latency int unsigned NOT NULL DEFAULT 0,
   checked_at bigint unsigned NOT NULL DEFAULT 0,
   success_at bigint unsigned NOT NULL DEFAULT 0,
   next_due bigint unsigned NOT NULL DEFAULT 0,
   failures int unsigned NOT NULL DEFAULT 0,
   quota varchar(24) NOT NULL DEFAULT '',
   incident tinyint NOT NULL DEFAULT 0,
   incident_id varchar(32) NOT NULL DEFAULT '',
   service_version varchar(40) NOT NULL DEFAULT '',
   rights varchar(300) NOT NULL DEFAULT '',
   dependencies varchar(500) NOT NULL DEFAULT '',
   key_expires bigint unsigned NOT NULL DEFAULT 0,
   snapshot longtext NULL,
   snapshot_previous longtext NULL,
   snapshot_identity varchar(64) NOT NULL DEFAULT '',
   snapshot_at bigint unsigned NOT NULL DEFAULT 0,
   snapshot_previous_at bigint unsigned NOT NULL DEFAULT 0,
   lease varchar(64) NOT NULL DEFAULT '',
   lease_until bigint unsigned NOT NULL DEFAULT 0,
   PRIMARY KEY  (id),
   KEY schedule_due (archived,enabled,next_due)
  ) ENGINE=InnoDB $c;");
  dbDelta("CREATE TABLE $e (
   id bigint unsigned NOT NULL AUTO_INCREMENT,
   api_id bigint unsigned NOT NULL,
   actor bigint unsigned NOT NULL DEFAULT 0,
   kind varchar(40) NOT NULL,
   status varchar(30) NOT NULL DEFAULT '',
   http_code int NOT NULL DEFAULT 0,
   latency int unsigned NOT NULL DEFAULT 0,
   created_at bigint unsigned NOT NULL,
   PRIMARY KEY  (id),
   KEY api_date (api_id,created_at)
  ) ENGINE=InnoDB $c;");
  $a=self::alertsTable();dbDelta("CREATE TABLE $a (
   id bigint unsigned NOT NULL AUTO_INCREMENT,
   api_id bigint unsigned NOT NULL,
   uid varchar(64) NOT NULL,
   kind varchar(16) NOT NULL,
   reason varchar(30) NOT NULL DEFAULT '',
   state varchar(16) NOT NULL DEFAULT 'pending',
   attempts int unsigned NOT NULL DEFAULT 0,
   resends int unsigned NOT NULL DEFAULT 0,
   recipients int unsigned NOT NULL DEFAULT 0,
   delivered int unsigned NOT NULL DEFAULT 0,
   refs text NULL,
   due bigint unsigned NOT NULL DEFAULT 0,
   lease varchar(64) NOT NULL DEFAULT '',
   created_at bigint unsigned NOT NULL,
   queued_at bigint unsigned NOT NULL DEFAULT 0,
   sent_at bigint unsigned NOT NULL DEFAULT 0,
   PRIMARY KEY  (id),
   UNIQUE KEY uid (uid),
   KEY state_due (state,due),
   KEY api_id (api_id)
  ) ENGINE=InnoDB $c;");
  foreach([$t,$e,$a] as $table){$info=$wpdb->get_row($wpdb->prepare('SHOW TABLE STATUS LIKE %s',$wpdb->esc_like($table)),ARRAY_A);if(!$info||strtolower($info['Engine'])!=='innodb')wp_die('Registre API : InnoDB obligatoire.');}
  $from=get_option('pme_api_schema');if(!in_array($from,['2','3',self::SCHEMA],true)){if($wpdb->query("UPDATE $t SET auth_kind=CASE WHEN secret='' THEN 'none' ELSE 'bearer' END,enabled=0,requested=0,status='pending',verified_version=0,lease='',lease_until=0")===false)wp_die('Migration API impossible.');}
  if($from!==self::SCHEMA)self::toSchema4($t,$a);
  foreach([self::CAP,self::VIEW] as $cap){$role=get_role('administrator');if($role)$role->add_cap($cap);}
  wp_clear_scheduled_hook(self::CRON);if(!defined('PME_CONTEXTE'))wp_schedule_event(time()+60,'pme_api_minute',self::CRON);update_option('pme_api_schema',self::SCHEMA,false);
 }
 /** Schéma 4 : alertes dans leur table. Les copies de données d'avant n'indiquent pas leur version de contrat : elles sont effacées. */
 private static function toSchema4(string $t,string $a):void{
  global $wpdb;$ok=static function(string $q)use($wpdb):void{if($wpdb->query($q)===false)wp_die('Migration API impossible.');};
  $ok("UPDATE $t SET snapshot=NULL,snapshot_previous=NULL,snapshot_identity='',snapshot_at=0,snapshot_previous_at=0,next_due=IF(enabled=1,0,next_due)");
  $ok("UPDATE $t SET enabled=0,requested=0,status='pending',verified_version=0,version=version+1,incident=0,lease='',lease_until=0 WHERE mode='json' AND service_version='' AND archived=0");
  $ok("UPDATE $t SET incident_id=MD5(CONCAT('incident-',id,'-',checked_at)) WHERE incident=1 AND incident_id=''");
  if($wpdb->get_var("SHOW COLUMNS FROM $t LIKE 'alert_pending'")){
   $ok("INSERT IGNORE INTO $a (api_id,uid,kind,reason,created_at) SELECT id,MD5(CONCAT('migration-',id,'-',alert_pending)),alert_pending,status,UNIX_TIMESTAMP() FROM $t WHERE alert_pending IN ('incident','recovered') AND archived=0");
   if($wpdb->get_var("SHOW INDEX FROM $t WHERE Key_name='alerts'"))$ok("ALTER TABLE $t DROP INDEX alerts");
   $ok("ALTER TABLE $t DROP COLUMN alert_pending,DROP COLUMN alert_due,DROP COLUMN alert_lease");
  }
 }
 static function key(string $which='current'):string{$name=$which==='previous'?'PME_API_PREVIOUS_ENCRYPTION_KEY':'PME_API_ENCRYPTION_KEY';$key=base64_decode(defined($name)?(string)constant($name):(string)getenv($name),true);if($key===false||strlen($key)!==32)throw new RuntimeException('key_missing');return $key;}
 static function identity(array $r):string{return hash('sha256',implode("\n",[$r['endpoint'],$r['environment'],$r['provider'],$r['auth_kind'],$r['mode'],$r['json_field'],$r['json_type'],$r['service_version']]));}
 /** Une API sans clé n'a pas de fin de validité. */
 static function expired(array $r,?int $now=null):bool{return $r['auth_kind']!=='none'&&(int)$r['key_expires']>0&&(int)$r['key_expires']<=($now??time());}
 static function context(array $r):string{return 'pme-token:'.$r['endpoint'].'|'.$r['auth_kind'].'|'.$r['environment'];}
 static function decrypt(array $r):string{if($r['secret']==='')return '';foreach(['current','previous'] as $which){try{$key=self::key($which);return str_starts_with($r['secret'],'v2:')?PME_API_Security::open($r['secret'],$key,self::context($r)):PME_API_Security::decrypt($r['secret'],$key);}catch(Throwable $e){}}throw new RuntimeException('secret_unavailable');}
 static function get(int $id):?array{global $wpdb;$t=self::table();return $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id=%d",$id),ARRAY_A)?:null;}
 static function audit(int $id,int $actor,string $kind,string $status='',int $code=0,int $latency=0):void{global $wpdb;if($wpdb->insert(self::events(),['api_id'=>$id,'actor'=>$actor,'kind'=>$kind,'status'=>$status,'http_code'=>$code,'latency'=>$latency,'created_at'=>time()])!==1)throw new RuntimeException('audit_write');}
 static function tx(callable $fn):mixed{global $wpdb;if($wpdb->query('START TRANSACTION')===false)throw new RuntimeException('transaction');try{$r=$fn();if($wpdb->query('COMMIT')===false)throw new RuntimeException('commit');return $r;}catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}}
 static function locked(int $id,int $version):array{global $wpdb;$t=self::table();$r=$wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id=%d AND version=%d FOR UPDATE",$id,$version),ARRAY_A);if(!$r||(int)$r['archived'])throw new RuntimeException('conflict');return $r;}
 static function save(array $input,int $actor):int{
  global $wpdb;$id=(int)($input['id']??0);$version=(int)($input['version']??0);
  return self::tx(static function()use($wpdb,$input,$actor,$id,$version){$old=$id?self::locked($id,$version):null;$d=[];
   if($old&&(int)$old['enabled'])throw new RuntimeException('disable_first');
   foreach(['name'=>120,'provider'=>120,'purpose'=>200,'service_version'=>40,'rights'=>300,'dependencies'=>500] as $f=>$max){$d[$f]=sanitize_text_field((string)($input[$f]??''));if(strlen($d[$f])>$max)throw new RuntimeException('field');}if($d['name']==='')throw new RuntimeException('name');
   $d['key_expires']=max(0,(int)($input['key_expires']??0));
   $d['endpoint']=PME_API_Security::url((string)($input['endpoint']??''));
   foreach(['environment'=>['test','production'],'auth_kind'=>['none','bearer','api_key'],'mode'=>['health','json'],'json_type'=>['array','object','string','number','boolean']] as $f=>$allowed){$d[$f]=(string)($input[$f]??$allowed[0]);if(!in_array($d[$f],$allowed,true))throw new RuntimeException('option');}
   $d['interval_sec']=(int)($input['interval_sec']??900);if($d['interval_sec']<60||$d['interval_sec']>86400)throw new RuntimeException('interval');
   $d['json_field']=(string)($input['json_field']??'');if(strlen($d['json_field'])>120||($d['mode']==='json'&&!preg_match('/^[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+){0,7}$/D',$d['json_field'])))throw new RuntimeException('schema');if($d['mode']==='json')self::key();
   if($d['mode']==='json'&&trim($d['service_version'])==='')throw new RuntimeException('contract_version');
   $token=(string)($input['token']??'');PME_API_Security::token($token);
   if($d['auth_kind']==='none'){if($token!=='')throw new RuntimeException('auth_config');$d['secret']='';}else{if($token===''&&$old&&self::context($d)===self::context($old))$token=self::decrypt($old);if($token==='')throw new RuntimeException('token_required');$d['secret']=PME_API_Security::seal($token,self::key(),self::context($d));}
   $d+=['enabled'=>0,'requested'=>0,'verified_version'=>0,'version'=>$id?$version+1:1,'status'=>'pending','http_code'=>0,'latency'=>0,'checked_at'=>0,'next_due'=>0,'lease'=>'','lease_until'=>0,'failures'=>0,'quota'=>'','incident'=>0,'incident_id'=>''];
   if(self::expired($d))$d['status']='key_expired';
   if($old&&$old['snapshot_identity']!==''&&$old['snapshot_identity']!==self::identity($d))$d+=['snapshot'=>null,'snapshot_previous'=>null,'snapshot_identity'=>'','snapshot_at'=>0,'snapshot_previous_at'=>0];
   if($old){if($wpdb->update(self::table(),$d,['id'=>$id,'version'=>$version])!==1)throw new RuntimeException('save');}else{if($wpdb->insert(self::table(),$d)!==1)throw new RuntimeException('save');$id=(int)$wpdb->insert_id;}
   self::audit($id,$actor,$old?'configuration_changed':'created');return $id;
  });
 }
 static function dependencies(int $id):array{$d=apply_filters('pme_api_dependencies',[],$id);$d=is_array($d)?array_filter($d,'is_string'):[];$r=self::get($id);if($r&&trim($r['dependencies'])!=='')$d[]=$r['dependencies'];return $d;}
 static function command(string $action,int $id,int $version,int $actor):void{
  global $wpdb;self::tx(static function()use($wpdb,$action,$id,$version,$actor){$r=self::locked($id,$version);$now=time();$d=['version'=>$version+1,'lease'=>'','lease_until'=>0];
   if(in_array($action,['verify','enable'],true)&&$r['environment']==='production'&&(!defined('PME_API_ALLOW_PRODUCTION')||PME_API_ALLOW_PRODUCTION!==true))throw new RuntimeException('production_disabled');
   if(in_array($action,['verify','enable'],true)&&self::expired($r,$now))throw new RuntimeException('key_expired');
   if($action==='verify'){if((int)$r['lease_until']>$now||($r['status']==='rate_limited'&&(int)$r['next_due']>$now))throw new RuntimeException('conflict');$d+=['requested'=>1,'next_due'=>$now,'status'=>'pending','verified_version'=>0];}
   elseif($action==='enable'){if((int)$r['enabled']||(int)$r['verified_version']!==$version||$r['status']!=='healthy'||$now-(int)$r['checked_at']>900)throw new RuntimeException('verification_required');$d+=['enabled'=>1,'requested'=>0,'next_due'=>$now+(int)$r['interval_sec'],'verified_version'=>$version+1];}
   elseif($action==='disable'){$d+=['enabled'=>0,'requested'=>0,'status'=>'disabled','verified_version'=>0,'incident'=>0,'incident_id'=>''];if((int)$r['incident'])self::audit($id,$actor,'incident_closed','disabled');}
   elseif($action==='archive'){if((int)$r['enabled']||self::dependencies($id))throw new RuntimeException('dependencies');$d+=['archived'=>1,'requested'=>0,'status'=>'archived','secret'=>'','snapshot'=>null,'snapshot_previous'=>null];}
   elseif($action==='rollback'){if(! $r['snapshot_previous']||$r['snapshot_identity']!==self::identity($r)||(int)$r['lease_until']>$now)throw new RuntimeException('rollback');$d+=['snapshot'=>$r['snapshot_previous'],'snapshot_at'=>$r['snapshot_previous_at'],'snapshot_previous'=>$r['snapshot'],'snapshot_previous_at'=>$r['snapshot_at'],'status'=>self::expired($r,$now)?'key_expired':'rollback','verified_version'=>0,'next_due'=>max((int)$r['next_due'],$now+(int)$r['interval_sec'])];}
   else throw new RuntimeException('action');
   if($wpdb->update(self::table(),$d,['id'=>$id,'version'=>$version])!==1)throw new RuntimeException('conflict');self::audit($id,$actor,$action);
  });
 }
 /** L'alerte est écrite avec le changement d'état, dans la même transaction : l'un n'existe pas sans l'autre. */
 private static function raise(int $id,string $uid,string $kind,string $reason=''):bool{global $wpdb;$a=self::alertsTable();$n=$wpdb->query($wpdb->prepare("INSERT IGNORE INTO $a (api_id,uid,kind,reason,created_at) VALUES (%d,%s,%s,%s,%d)",$id,hash('sha256',$uid),$kind,$reason,time()));if($n===false||($n===0&&!$wpdb->get_var($wpdb->prepare("SELECT id FROM $a WHERE uid=%s",hash('sha256',$uid)))))throw new RuntimeException('alert_write');return $n===1;}
 /** Fin de validité : rappels à 30, 7 et 1 jours, puis arrêt des appels. L'API reste active mais bloquée jusqu'au remplacement de sa clé. */
 private static function expiries():void{
  global $wpdb;$t=self::table();$now=time();
  foreach($wpdb->get_results($wpdb->prepare("SELECT id,version,key_expires FROM $t WHERE archived=0 AND (enabled=1 OR requested=1) AND auth_kind<>'none' AND key_expires>0 AND key_expires<=%d AND status<>'key_expired' LIMIT 50",$now),ARRAY_A) as $j){$id=(int)$j['id'];
   try{self::tx(static function()use($wpdb,$t,$id,$j){$r=self::locked($id,(int)$j['version']);if(!self::expired($r)||$r['status']==='key_expired')return;
    $d=['status'=>'key_expired','requested'=>0,'verified_version'=>0,'lease'=>'','lease_until'=>0];if((int)$r['enabled']&&!(int)$r['incident'])$d+=['incident'=>1,'incident_id'=>bin2hex(random_bytes(16))];
    if($wpdb->update($t,$d,['id'=>$id,'version'=>(int)$r['version']])!==1)throw new RuntimeException('stale');self::audit($id,0,'key_expired','key_expired');if((int)$r['enabled'])self::raise($id,'key-'.$id.'-'.$r['key_expires'].'-expired','key_expired','key_expired');
   });}catch(Throwable $e){/* Rien n'est écrit : repris au passage suivant. L'appel reste bloqué par run(). */}
  }
  foreach($wpdb->get_results($wpdb->prepare("SELECT id,key_expires FROM $t WHERE archived=0 AND enabled=1 AND auth_kind<>'none' AND key_expires>%d AND key_expires<=%d LIMIT 200",$now,$now+30*86400),ARRAY_A) as $r){$left=(int)$r['key_expires']-$now;$k=$left<=86400?'key_1':($left<=7*86400?'key_7':'key_30');try{self::raise((int)$r['id'],'key-'.$r['id'].'-'.$r['key_expires'].'-'.$k,$k);}catch(Throwable $e){}}
 }
 static function run(?callable $transport=null):void{
  global $wpdb;$t=self::table();$now=time();$transport??=[PME_API_Security::class,'request'];self::expiries();$live="(auth_kind='none' OR key_expires=0 OR key_expires>$now)";
  $rows=$wpdb->get_results($wpdb->prepare("SELECT id,version FROM $t WHERE archived=0 AND (enabled=1 OR requested=1) AND next_due<=%d AND lease_until<=%d AND $live ORDER BY next_due,id LIMIT 5",$now,$now),ARRAY_A);
  foreach($rows as $j){$id=(int)$j['id'];$v=(int)$j['version'];$lease=bin2hex(random_bytes(16));
   if($wpdb->query($wpdb->prepare("UPDATE $t SET lease=%s,lease_until=%d WHERE id=%d AND version=%d AND archived=0 AND (enabled=1 OR requested=1) AND next_due<=%d AND lease_until<=%d AND $live",$lease,$now+120,$id,$v,$now,$now))!==1)continue;
   $r=self::get($id);if(!$r||$r['lease']!==$lease||(int)$r['version']!==$v||self::expired($r))continue;$code=0;$latency=0;$headers=[];$status='check_failed';$snap=null;
   try{if($r['environment']==='production'&&(!defined('PME_API_ALLOW_PRODUCTION')||PME_API_ALLOW_PRODUCTION!==true))throw new RuntimeException('production_disabled');$out=$transport($r['endpoint'],self::decrypt($r),$r['auth_kind']);$code=(int)$out['code'];$headers=$out['headers'];$latency=max(0,(int)$out['latency']);$status=match(true){$code>=200&&$code<300=>'healthy',$code===429=>'rate_limited',in_array($code,[401,403],true)=>'auth_error',default=>'http_error'};
    if($status==='healthy'&&$r['mode']==='json'){try{$snap=PME_API_Security::jsonSnapshot($out['body'],$r['json_field'],$r['json_type']);}catch(Throwable $e){$status='schema_error';}}
   }catch(Throwable $e){$status='check_failed';}
   try{self::tx(static function()use($wpdb,$v,$id,$lease,$code,$latency,$headers,$status,$snap){$r=self::locked($id,$v);if($r['lease']!==$lease)throw new RuntimeException('stale');$now=time();$healthy=$status==='healthy';$fail=$healthy?0:min(1000,(int)$r['failures']+1);$quota=$headers['ratelimit-remaining']??$headers['x-ratelimit-remaining']??'';
    $d=['status'=>$status,'checked_at'=>$now,'http_code'=>$code,'latency'=>$latency,'failures'=>$fail,'quota'=>is_string($quota)&&preg_match('/^\d{1,20}$/D',$quota)?$quota:'','requested'=>0,'lease'=>'','lease_until'=>0,'verified_version'=>$healthy?$v:0,'next_due'=>$now+($healthy?(int)$r['interval_sec']:PME_API_Security::retryDelay($fail,(int)$r['interval_sec'],$headers,$now)+random_int(0,30))];
    if($healthy){$d['success_at']=$now;if($snap!==null){$identity=self::identity($r);$d['snapshot_previous']=$r['snapshot_identity']===$identity?$r['snapshot']:null;$d['snapshot_previous_at']=$r['snapshot_identity']===$identity?(int)$r['snapshot_at']:0;$d['snapshot']=PME_API_Security::seal($snap,self::key(),'pme-snapshot:'.$id.':'.$identity);$d['snapshot_identity']=$identity;$d['snapshot_at']=$now;}}
    if((int)$r['enabled']&&$fail>=3&&!(int)$r['incident']){$u=bin2hex(random_bytes(16));$d+=['incident'=>1,'incident_id'=>$u];self::raise($id,$u.'-incident','incident',$status);self::audit($id,0,'incident_opened',$status,$code);}
    elseif($healthy&&(int)$r['incident']){$d+=['incident'=>0,'incident_id'=>''];self::raise($id,$r['incident_id'].'-recovered','recovered',$status);self::audit($id,0,'incident_closed',$status,$code);}
    if($wpdb->update(self::table(),$d,['id'=>$id,'version'=>$v,'lease'=>$lease])!==1)throw new RuntimeException('stale');self::audit($id,0,'check',$status,$code,$latency);
   });}catch(Throwable $e){/* Lease expires; no secret/error body in logs. */}
  }
  self::alerts();$e=self::events();$wpdb->query($wpdb->prepare("DELETE FROM $e WHERE kind='check' AND created_at<%d LIMIT 500",time()-90*86400));update_option('pme_api_last_cycle',time(),false);
 }
 /**
  * pending : à mettre en file. no_recipient : personne d'habilité, réessayé. queued : mise en file confirmée. sent : envoi réel confirmé. failed : envoi en échec, relancé.
  * Filtre pme_api_send_alert($r,$alerte) : null si non géré, sinon ['recipients'=>nombre de destinataires, 'refs'=>références de file confirmées].
  * Filtre pme_api_alert_delivery($r,$refs,$relancer) : ['sent'=>n,'waiting'=>n,'failed'=>n].
  */
 static function alerts():void{
  global $wpdb;$a=self::alertsTable();$t=self::table();$now=time();
  foreach($wpdb->get_results($wpdb->prepare("SELECT * FROM $a WHERE state IN ('pending','no_recipient') AND due<=%d ORDER BY due,id LIMIT 20",$now),ARRAY_A) as $r){
   $lease=bin2hex(random_bytes(16));if($wpdb->query($wpdb->prepare("UPDATE $a SET lease=%s,due=%d,attempts=attempts+1 WHERE id=%d AND state=%s AND due=%d AND lease=%s",$lease,$now+300,$r['id'],$r['state'],$r['due'],$r['lease']))!==1)continue;
   $r['name']=(string)$wpdb->get_var($wpdb->prepare("SELECT name FROM $t WHERE id=%d",$r['api_id']));$d=['lease'=>'','due'=>$now+min(3600,60*2**min(6,(int)$r['attempts']))];
   try{$out=apply_filters('pme_api_send_alert',null,$r);if($out===null){$mailed=wp_mail(get_option('admin_email'),'[PME-Online] '.self::label($r['kind']).' #'.$r['api_id'],'Consultez le registre interne. Identifiant API : '.$r['api_id'].'.');$d=$mailed?['state'=>'sent','recipients'=>1,'delivered'=>1,'queued_at'=>$now,'sent_at'=>$now]+$d:$d;}
    else{$n=is_array($out)?(int)($out['recipients']??0):0;$refs=is_array($out)?array_values(array_unique(array_filter(array_map('intval',(array)($out['refs']??[]))))):[];$d['recipients']=$n;
     if(is_array($out)&&$n===0)$d['state']='no_recipient';elseif($n>0&&count($refs)===$n)$d=['state'=>'queued','refs'=>wp_json_encode($refs),'queued_at'=>$now,'due'=>$now]+$d;else $d['state']='pending';}
   }catch(Throwable $e){$d['state']='pending';}
   $wpdb->update($a,$d,['id'=>$r['id'],'lease'=>$lease]);
  }
  foreach($wpdb->get_results($wpdb->prepare("SELECT * FROM $a WHERE state IN ('queued','failed') AND due<=%d ORDER BY due,id LIMIT 50",$now),ARRAY_A) as $r){
   $again=$r['state']==='failed'&&(int)$r['resends']<24;try{$out=apply_filters('pme_api_alert_delivery',null,json_decode((string)$r['refs'],true)?:[],$again);}catch(Throwable $e){$out=null;}
   if(!is_array($out)){$wpdb->update($a,['due'=>$now+300],['id'=>$r['id']]);continue;}
   $sent=(int)($out['sent']??0);$d=['delivered'=>$sent,'due'=>$now+60];if($again)$d['resends']=(int)$r['resends']+1;
   if($sent>=(int)$r['recipients'])$d=['state'=>'sent','sent_at'=>$now]+$d;elseif((int)($out['failed']??0)>0)$d=['state'=>'failed','due'=>$now+3600]+$d;else $d['state']='queued';
   $wpdb->update($a,$d,['id'=>$r['id'],'state'=>$r['state']]);
  }
 }
 static function label(string $kind):string{return ['incident'=>'Incident sur une API','recovered'=>'Rétablissement d’une API','key_expired'=>'Clé d’API expirée','key_1'=>'Clé d’API : expire dans moins d’un jour','key_7'=>'Clé d’API : expire dans moins de 7 jours','key_30'=>'Clé d’API : expire dans moins de 30 jours'][$kind]??$kind;}
 /** Alertes qui n'ont encore atteint personne et demandent une action. */
 static function alertsStuck():int{global $wpdb;return (int)$wpdb->get_var('SELECT COUNT(*) FROM '.self::alertsTable()." WHERE state IN ('no_recipient','failed') OR (state='pending' AND attempts>0)");}
 static function alertsOf(int $id,int $n=20):array{global $wpdb;return $wpdb->get_results($wpdb->prepare('SELECT * FROM '.self::alertsTable().' WHERE api_id=%d ORDER BY id DESC LIMIT %d',$id,$n),ARRAY_A)?:[];}
 static function snapshot(int $id):?array{
  $r=self::get($id);if(!$r||!(int)$r['enabled']||(int)$r['archived']||$r['mode']!=='json'||!$r['snapshot']||$r['snapshot_identity']!==self::identity($r))return null;
  foreach(['current','previous'] as $which){try{$json=PME_API_Security::open($r['snapshot'],self::key($which),'pme-snapshot:'.$id.':'.$r['snapshot_identity']);return ['data'=>json_decode($json,true,32,JSON_THROW_ON_ERROR),'updated_at'=>(int)$r['snapshot_at'],'stale'=>time()-(int)$r['snapshot_at']>2*(int)$r['interval_sec']||$r['status']!=='healthy'];}catch(Throwable $e){}}return null;
 }
}
