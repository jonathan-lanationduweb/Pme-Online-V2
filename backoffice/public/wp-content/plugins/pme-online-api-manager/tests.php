<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require __DIR__.'/security.php';
$n=0;
function verify(bool $ok): void { global $n; if (!$ok) { throw new RuntimeException('Test '.($n+1)); } ++$n; }
function rejects(callable $fn): void { try { $fn(); } catch (Throwable $e) { verify(true); return; } verify(false); }
verify(PME_API_Security::url('https://api.example.com/status')==='https://api.example.com/status');
foreach (['http://api.example.com','https://localhost','https://127.0.0.1','https://2130706433','https://api.local','https://api.example.com:8443','https://user@api.example.com','https://api.example.com?key=abc','https://api.example.com/#fragment',"https://api.example.com/\n",'https://api.example.com\\@foo.com','https://[::1]/'] as $url) { rejects(fn()=>PME_API_Security::url($url)); }
foreach (['127.0.0.1','10.1.1.1','172.16.0.1','192.168.1.1','169.254.169.254','100.64.0.1','198.18.0.1','224.0.0.1','240.0.0.1','192.0.2.1','203.0.113.1','198.51.100.1','::1','0.0.0.0'] as $ip) { verify(!PME_API_Security::publicIp($ip)); }
verify(PME_API_Security::publicIp('8.8.8.8'));
rejects(fn()=>PME_API_Security::token("hello\r\nX-Test: value"));
$key=random_bytes(32); $encrypted=PME_API_Security::encrypt('test-token.123',$key);
verify(PME_API_Security::decrypt($encrypted,$key)==='test-token.123'); verify($encrypted!=='test-token.123');
rejects(fn()=>PME_API_Security::decrypt($encrypted,random_bytes(32)));
rejects(fn()=>PME_API_Security::decrypt('invalid',$key));
$ctx='pme-test';$sealed=PME_API_Security::seal('abc',$key,$ctx);verify(PME_API_Security::open($sealed,$key,$ctx)==='abc');rejects(fn()=>PME_API_Security::open($sealed,$key,'wrong'));rejects(fn()=>PME_API_Security::open($sealed,random_bytes(32),$ctx));rejects(fn()=>PME_API_Security::open(substr($sealed,0,-8),$key,$ctx));
foreach(['https://api.example.com:80/','https://foo.internal/','https://api.example.com@evil.example.net/','https://0x7f000001/','https://api.example.com/ bad','file:///c:/windows','https://api.example.com/#x'] as $url)rejects(fn()=>PME_API_Security::url($url));
foreach(['100.127.255.255','169.254.0.1','172.31.255.255','192.88.99.1','198.19.1.1','255.255.255.255'] as $ip)verify(!PME_API_Security::publicIp($ip));
verify(PME_API_Security::jsonSnapshot('{"data":{}}','data','object')==='{"data":{}}');
verify(json_decode(PME_API_Security::jsonSnapshot('{"data":{"items":[1]}}','data.items','array'),true)['data']['items']===[1]);
foreach(['bad','{"data":{}}','{"data":{"items":"wrong"}}','{"data":{"items":null}}'] as $body)rejects(fn()=>PME_API_Security::jsonSnapshot($body,'data.items','array'));
rejects(fn()=>PME_API_Security::jsonSnapshot(str_repeat('x',262145),'a','array'));
verify(PME_API_Security::retryDelay(1,60,[],1000)===60);verify(PME_API_Security::retryDelay(3,60,[],1000)===240);verify(PME_API_Security::retryDelay(1,60,['retry-after'=>'300'],1000)===300);verify(PME_API_Security::retryDelay(1,60,['retry-after'=>'9999999'],1000)===604800);
echo "$n tests OK\n";
