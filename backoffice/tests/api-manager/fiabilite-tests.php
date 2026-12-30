<?php
// 0.3.1 : clé expirée, version du contrat, alertes. Base jetable seulement, transport simulé, aucun fournisseur contacté.
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__,2).'/outils/commun.php';if(pme_env()!=='test')exit(1);pme_wordpress();if(!str_ends_with(DB_NAME,'_test'))throw new RuntimeException('Not a disposable lab');
use PME_API_Manager as M;
if(($argv[1]??'')==='alertes'){M::alerts();exit;}
global $wpdb;$wpdb->suppress_errors(true);$T=M::table();$A=M::alertsTable();$C=PME\Db::t('courriels');$n=0;$ko=[];
function ok(bool $v,string $l,mixed $d=null):void{global $n,$ko;if($v){$n++;}else{$ko[]=$l;echo "ÉCHEC $l ",json_encode($d,JSON_UNESCAPED_UNICODE),"\n";}}
function refus(callable $f,string $m,string $l):void{try{$f();ok(false,$l,'accepté');}catch(Throwable $e){ok($e->getMessage()===$m,$l,$e->getMessage());}}
$admin=get_users(['role'=>'administrator','number'=>1])[0]->ID;wp_set_current_user($admin);
$appels=0;$rep=static function(int $code=200,string $b='{"items":[1]}')use(&$appels):Closure{return static function()use(&$appels,$code,$b){++$appels;return ['code'=>$code,'body'=>$b,'headers'=>[],'latency'=>5];};};
$cmd=static fn(string $o,int $i)=>M::command($o,$i,(int)M::get($i)['version'],$admin);$mod=static fn(int $i,array $d)=>$wpdb->update($T,$d,['id'=>$i]);$du=static fn(int $i)=>$mod($i,['next_due'=>0,'lease_until'=>0]);
$al=static fn(int $i,string $k='')=>$wpdb->get_results($wpdb->prepare("SELECT * FROM $A WHERE api_id=%d".($k?" AND kind='$k'":'')." ORDER BY id",$i),ARRAY_A);$mails=static fn(string $nom)=>(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $C WHERE sujet LIKE %s",'%'.$nom.'%'));
$creer=static function(string $nom,array $x=[])use($admin,$cmd,$rep){$i=M::save($x+['name'=>$nom,'endpoint'=>'https://api.example.com/etat','environment'=>'test','auth_kind'=>'bearer','token'=>'jeton-fictif-1','mode'=>'health','interval_sec'=>60,'key_expires'=>(string)(time()+90*86400)],$admin);$cmd('verify',$i);M::run($rep());$cmd('enable',$i);return $i;};
$panne=static function(int $i)use($du,$rep){for($k=0;$k<3;$k++){$du($i);M::run($rep(503));}};$redu=static fn()=>$wpdb->query("UPDATE $A SET due=0 WHERE state<>'sent'");
$casse=static function(string $motif,callable $f){$x=static fn($q)=>preg_match($motif,$q)?'SELECT * FROM table_absente_essai':$q;add_filter('query',$x);try{$f();}finally{remove_filter('query',$x);}};
$gerants=count(array_filter(get_users(['capability'=>'pme_manage_apis']),static fn($u)=>!get_user_meta($u->ID,'pme_desactive',true)&&is_email($u->user_email)));ok($gerants>=1,'destinataires habilités dans le jeu');$wpdb->query("UPDATE $T SET next_due=4000000000 WHERE archived=0");
$s=bin2hex(random_bytes(3));

// 1. Clé expirée
$i=$creer("Cle-$s");$v=(int)M::get($i)['version'];$mod($i,['key_expires'=>time()-1]);$du($i);$appels=0;M::run($rep());$r=M::get($i);
ok($appels===0,'clé expirée : aucun appel',$appels);ok($r['status']==='key_expired'&&(int)$r['incident']===1&&(int)$r['enabled']===1,'état et incident visibles',$r['status']);ok(count($al($i,'key_expired'))===1&&$al($i,'key_expired')[0]['state']==='queued','alerte mise en file',$al($i));ok($mails("Cle-$s")===$gerants,'un courriel par responsable');
$du($i);M::run($rep());M::run($rep());ok($appels===0&&count($al($i))===1&&$mails("Cle-$s")===$gerants,'passages suivants : ni appel ni doublon');
refus(fn()=>$cmd('verify',$i),'key_expired','vérification refusée');$cmd('disable',$i);refus(fn()=>$cmd('enable',$i),'key_expired','activation refusée');ok((int)M::get($i)['incident']===0,'désactivée : incident clos');
$mod($i,['status'=>'healthy','verified_version'=>(int)M::get($i)['version'],'checked_at'=>time()]);refus(fn()=>$cmd('enable',$i),'key_expired','activation refusée même après un contrôle réussi récent');
$mod($i,['requested'=>1,'next_due'=>0]);M::run($rep());ok($appels===0&&(int)M::get($i)['requested']===0,'contrôle demandé avant l\'expiration : aucun appel');
$r=M::get($i);M::save(['id'=>$i,'version'=>$r['version'],'name'=>"Cle-$s",'endpoint'=>$r['endpoint'],'auth_kind'=>'bearer','token'=>'jeton-fictif-2','key_expires'=>(string)(time()+90*86400)],$admin);$cmd('verify',$i);M::run($rep());$cmd('enable',$i);ok($appels===1&&M::get($i)['status']==='healthy'&&(int)M::get($i)['enabled']===1,'clé remplacée : remise en service');
$e=M::save(['name'=>"Vieille-$s",'endpoint'=>'https://api.example.com/etat','auth_kind'=>'bearer','token'=>'jeton-fictif-1','key_expires'=>(string)(time()-60)],$admin);ok(M::get($e)['status']==='key_expired','enregistrée déjà expirée : état affiché');refus(fn()=>$cmd('verify',$e),'key_expired','enregistrée déjà expirée : vérification refusée');
$z=$creer("Sans-$s",['auth_kind'=>'none','token'=>'','key_expires'=>(string)(time()-60)]);ok((int)M::get($z)['enabled']===1,'API sans clé : aucune expiration');
$du($i);$mod($i,['key_expires'=>time()+1]);$t0=$appels;M::run(function()use(&$appels,$i,$mod){++$appels;$mod($i,['key_expires'=>time()-1]);return ['code'=>200,'body'=>'','headers'=>[],'latency'=>1];});M::run($rep());ok($appels===$t0+1&&M::get($i)['status']==='key_expired','clé expirée pendant un appel : arrêt au passage suivant');
foreach([[20,'key_30'],[5,'key_7'],[0.5,'key_1']] as [$j,$k]){$mod($z,['auth_kind'=>'bearer','key_expires'=>$x=(int)(time()+$j*86400)]);M::run($rep());M::run($rep());ok(count($al($z,$k))===1,"rappel $k une seule fois",$al($z));}$mod($z,['auth_kind'=>'none','next_due'=>4000000000]);

// 2. Version du contrat
$d=['mode'=>'json','json_field'=>'items','json_type'=>'array'];refus(fn()=>M::save($d+['name'=>'x','endpoint'=>'https://api.example.com/d'],$admin),'contract_version','copie de données sans version refusée');
$j=$creer("Json-$s",$d+['service_version'=>'v1']);$du($j);M::run($rep(200,'{"items":[2]}'));ok(M::snapshot($j)['data']['items']===[2],'copie servie en v1');$anc=M::get($j);
$cmd('disable',$j);$r=M::get($j);M::save($d+['id'=>$j,'version'=>$r['version'],'name'=>"Json-$s",'endpoint'=>$r['endpoint'],'auth_kind'=>'bearer','interval_sec'=>60,'service_version'=>'v2','key_expires'=>$r['key_expires']],$admin);$r=M::get($j);
ok($r['snapshot']===null&&$r['snapshot_previous']===null&&(int)$r['snapshot_at']===0,'v2 : anciennes copies effacées');$mod($j,['enabled'=>1]);ok(M::snapshot($j)===null,'v2 : rien n\'est servi avant une nouvelle copie');
$mod($j,['snapshot'=>$anc['snapshot'],'snapshot_previous'=>$anc['snapshot'],'snapshot_identity'=>$anc['snapshot_identity'],'snapshot_at'=>time()]);ok(M::snapshot($j)===null,'v2 : copie v1 remise en base jamais servie');refus(fn()=>$cmd('rollback',$j),'rollback','v2 : retour à une copie v1 refusé');
$mod($j,['snapshot_identity'=>M::identity(M::get($j))]);ok(M::snapshot($j)===null,'v2 : copie v1 maquillée illisible');$mod($j,['snapshot_identity'=>$anc['snapshot_identity']]);
$du($j);M::run($rep(200,'{"autre":1}'));ok(M::get($j)['status']==='schema_error'&&M::snapshot($j)===null,'v2 : réponse incompatible, aucune donnée ancienne');$du($j);M::run($rep(200,'{"items":[9]}'));ok(M::snapshot($j)['data']['items']===[9]&&M::get($j)['snapshot_previous']===null,'v2 : nouvelle copie, sans copie v1 derrière elle');

// 3. Alertes : deux incidents dans la même heure, rétablissements, envoi réel
$p=$creer("Panne-$s");$panne($p);$i1=M::get($p)['incident_id'];$du($p);M::run($rep());$panne($p);$i2=M::get($p)['incident_id'];$du($p);M::run($rep());
ok($i1!==''&&$i2!==''&&$i1!==$i2,'deux incidents, deux identifiants');ok(array_column($al($p),'kind')===['incident','recovered','incident','recovered'],'quatre alertes dans l\'ordre',array_column($al($p),'kind'));ok($mails("Panne-$s")===4*$gerants,'même heure : tous les courriels en file',$mails("Panne-$s"));
$du($p);M::run($rep(503));$du($p);M::run($rep());ok(count($al($p))===4,'échec isolé : aucune alerte');
$l=$al($p)[0];ok($l['state']==='queued'&&(int)$l['queued_at']>0&&(int)$l['sent_at']===0&&(int)$l['delivered']===0,'en file ne veut pas dire envoyée',$l);
$refs=implode(',',json_decode($l['refs'],true));$wpdb->query("UPDATE $C SET etat='envoye',envoye_le=NOW() WHERE id IN ($refs)");$redu();M::alerts();$l=$al($p)[0];ok($l['state']==='sent'&&(int)$l['sent_at']>0&&(int)$l['delivered']===$gerants,'envoi réel constaté',$l);ok($al($p)[1]['state']==='queued','les autres restent en file');
$refs=implode(',',json_decode($al($p)[1]['refs'],true));$wpdb->query("UPDATE $C SET etat='echec',essais=6 WHERE id IN ($refs)");$redu();M::alerts();ok($al($p)[1]['state']==='failed'&&M::alertsStuck()>=1,'échec d\'envoi visible');$redu();M::alerts();ok($al($p)[1]['state']==='queued'&&(int)$wpdb->get_var("SELECT COUNT(*) FROM $C WHERE etat='a_envoyer' AND id IN ($refs)")===$gerants,'échec relancé');
$refs=implode(',',json_decode($al($p)[2]['refs'],true));$wpdb->query("DELETE FROM $C WHERE id IN ($refs)");$redu();M::alerts();ok($al($p)[2]['state']==='failed','courriel disparu : jamais compté comme envoyé');

// 4. Échecs de stockage
$q=$creer("Stock-$s");for($k=0;$k<2;$k++){$du($q);M::run($rep(503));}$du($q);$casse('/^INSERT IGNORE INTO `?'.$A.'/',fn()=>M::run($rep(503)));$r=M::get($q);ok((int)$r['incident']===0&&(int)$r['failures']===2&&!$al($q),'alerte non écrite : l\'incident ne l\'est pas non plus',$r['failures']);
$du($q);M::run($rep(503));ok((int)M::get($q)['incident']===1&&count($al($q))===1,'passage suivant : incident et alerte ensemble');
$du($q);$casse('/INSERT IGNORE INTO `?'.$C.'/',fn()=>M::run($rep()));$l=$al($q,'recovered')[0];ok($l['state']==='pending'&&(int)$l['attempts']===1&&(int)$l['queued_at']===0&&(int)$l['due']>time(),'mise en file impossible : alerte gardée',$l);ok($mails("Rétablissement d'une API : Stock-$s")===0,'aucun courriel écrit');
M::alerts();ok($al($q,'recovered')[0]['attempts']==='1','pas de nouvel essai avant le délai');$redu();M::alerts();ok($al($q,'recovered')[0]['state']==='queued'&&$mails("Rétablissement d'une API : Stock-$s")===$gerants,'stockage revenu : alerte en file');
$wpdb->query("UPDATE $A SET state='pending',due=0,refs=NULL,queued_at=0 WHERE api_id=$q");M::alerts();ok($mails("Stock-$s")===2*$gerants&&$al($q)[0]['state']==='queued','arrêt juste après la mise en file : repris sans doublon',$mails("Stock-$s"));
$faux=static fn()=>['recipients'=>2,'refs'=>[123]];$wpdb->query("UPDATE $A SET state='pending',due=0 WHERE api_id=$q");add_filter('pme_api_send_alert',$faux,99);M::alerts();ok($al($q)[0]['state']==='pending','file partielle : pas prise en charge');remove_filter('pme_api_send_alert',$faux,99);
$err=static function(){throw new RuntimeException('essai');};$redu();add_filter('pme_api_send_alert',$err,99);M::alerts();ok($al($q)[0]['state']==='pending','erreur pendant la mise en file : gardée');remove_filter('pme_api_send_alert',$err,99);foreach([true,1,'ok',false] as $w){$fx=static fn()=>$w;$redu();add_filter('pme_api_send_alert',$fx,99);M::alerts();remove_filter('pme_api_send_alert',$fx,99);ok($al($q)[0]['state']==='pending','simple « '.json_encode($w).' » : non confirmé');}

// 5. Personne d'habilité, désactivation, simultané
$h=$creer("Seul-$s");$g=array_map(static fn($u)=>$u->ID,get_users(['capability'=>'pme_manage_apis']));$avant=[];foreach($g as $u){$avant[$u]=get_user_meta($u,'pme_desactive',true);update_user_meta($u,'pme_desactive',1);}
try{$panne($h);$l=$al($h)[0];ok($l['state']==='no_recipient'&&(int)$l['queued_at']===0&&$mails("Seul-$s")===0,'personne d\'habilité : non traitée',$l);ok(M::alertsStuck()>=1,'signalée à l\'écran');$cmd('disable',$h);$redu();M::alerts();ok($al($h)[0]['state']==='no_recipient','réessayée, toujours sans destinataire');}
finally{foreach($avant as $u=>$w){$w?update_user_meta($u,'pme_desactive',$w):delete_user_meta($u,'pme_desactive');}}
$redu();M::alerts();ok($al($h)[0]['state']==='queued'&&$mails("Seul-$s")===$gerants,'destinataire revenu : alerte partie, même API désactivée');
$c=$creer("Course-$s");$panne($c);$wpdb->query("DELETE FROM $C WHERE sujet LIKE '%Course-$s%'");$wpdb->query("UPDATE $A SET state='pending',due=0,lease='' WHERE api_id=$c");$ps=[];for($k=0;$k<4;$k++)$ps[]=proc_open([PHP_BINARY,'-d','xdebug.mode=off',__FILE__,'alertes'],[1=>['pipe','w'],2=>['pipe','w']],$t[$k]);foreach($ps as $k=>$x){stream_get_contents($t[$k][1]);proc_close($x);}ok($mails("Course-$s")===$gerants&&(int)$al($c)[0]['attempts']===2,'quatre planificateurs ensemble : un seul envoi par personne',[$mails("Course-$s"),$al($c)[0]['attempts']]);
wp_set_current_user($admin);$ec=PME\Ecrans::uneApi($i);ok(str_contains($ec,'Clé expirée')&&str_contains($ec,'Aucun appel ne part')&&str_contains($ec,'En file, pas encore envoyée'),'fiche : clé expirée et alerte affichées');ok(!str_contains($ec,'jeton-fictif'),'fiche sans clé');
echo "[fiabilite] $n vérifications réussies, ".count($ko)." échec(s)\n";exit($ko?1:0);
