<?php
declare(strict_types=1);
final class PME_API_Security {
    static function url(string $url): string {
        if (strlen($url)>1000 || preg_match('/[\x00-\x20\x7f\\\\]/',$url)) { throw new InvalidArgumentException('url'); }
        $p=parse_url($url);
        if (!$p || ($p['scheme']??'')!=='https' || isset($p['user'],$p['pass']) || isset($p['user']) || isset($p['pass']) || isset($p['query']) || isset($p['fragment']) || (isset($p['port'])&&$p['port']!==443)) { throw new InvalidArgumentException('url'); }
        $host=strtolower($p['host']??'');
        if (strlen($host)>253 || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/D',$host) || preg_match('/\.(?:local|localhost|internal|test|invalid|example|onion)$/D',$host)) { throw new InvalidArgumentException('host'); }
        return 'https://'.$host.($p['path']??'/');
    }
    static function publicIp(string $ip): bool {
        if (!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)) { return false; }
        $parts=array_map('intval',explode('.',$ip)); [$a,$b,$c]=$parts;
        return !($a===0||$a===10||$a===127||$a>=224||($a===100&&$b>=64&&$b<=127)||($a===169&&$b===254)||($a===172&&$b>=16&&$b<=31)||($a===192&&in_array($b,[0,168],true))||($a===192&&$b===88&&$c===99)||($a===198&&in_array($b,[18,19],true))||($a===198&&$b===51&&$c===100)||($a===203&&$b===0&&$c===113));
    }
    static function token(string $token): void { if (strlen($token)>4096 || ($token!==''&&!preg_match('/^[A-Za-z0-9._~+\/-]+=*$/D',$token))) { throw new InvalidArgumentException('token'); } }
    static function encrypt(string $token,string $key): string {
        self::token($token); $nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce.sodium_crypto_secretbox($token,$nonce,$key));
    }
    static function decrypt(string $secret,string $key): string {
        $raw=base64_decode($secret,true); $n=SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        if ($raw===false||strlen($raw)<$n+SODIUM_CRYPTO_SECRETBOX_MACBYTES) { throw new RuntimeException('decrypt'); }
        $plain=sodium_crypto_secretbox_open(substr($raw,$n),substr($raw,0,$n),$key);
        if ($plain===false) { throw new RuntimeException('decrypt'); } self::token($plain); return $plain;
    }
    static function check(string $url,string $token): int { return self::request($url,$token,$token!==''?'bearer':'none')['code']; }
    static function seal(string $plain,string $key,string $context): string {
        $nonce=random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        return 'v2:'.base64_encode($nonce.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plain,$context,$nonce,$key));
    }
    static function open(string $cipher,string $key,string $context): string {
        if (!str_starts_with($cipher,'v2:')) { throw new RuntimeException('cipher_version'); }
        $raw=base64_decode(substr($cipher,3),true); $n=SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
        if ($raw===false||strlen($raw)<$n+16) { throw new RuntimeException('cipher'); }
        $plain=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($raw,$n),$context,substr($raw,0,$n),$key);
        if ($plain===false) { throw new RuntimeException('cipher'); } return $plain;
    }
    static function request(string $url,string $token,string $auth='none'): array {
        $url=self::url($url); self::token($token); $host=parse_url($url,PHP_URL_HOST);
        if (!in_array($auth,['none','bearer','api_key'],true) || ($auth==='none'&&$token!=='') || ($auth!=='none'&&$token==='')) { throw new RuntimeException('auth_config'); }
        $ips=gethostbynamel($host); if (!$ips) { throw new RuntimeException('dns'); }
        foreach ($ips as $ip) { if (!self::publicIp($ip)) { throw new RuntimeException('private_ip'); } }
        $ip=$ips[0]; $ch=curl_init($url); if (!$ch) { throw new RuntimeException('curl'); }
        $body=''; $response=[]; $start=microtime(true); $headerBytes=0;
        $headers=['Accept: application/json, */*;q=0.1']; if ($auth==='bearer') { $headers[]='Authorization: Bearer '.$token; } elseif($auth==='api_key') { $headers[]='X-API-Key: '.$token; }
        try {
            if (!curl_setopt_array($ch,[CURLOPT_HTTPGET=>true,CURLOPT_HTTPHEADER=>$headers,CURLOPT_RESOLVE=>[$host.':443:'.$ip],CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_PROXY=>'',CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,CURLOPT_USERAGENT=>'PME-Online-API-Health/0.2',CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk) use (&$body): int { if(strlen($body)+strlen($chunk)>262144){return 0;} $body.=$chunk; return strlen($chunk); },CURLOPT_HEADERFUNCTION=>static function($ch,string $line) use (&$response,&$headerBytes): int { $headerBytes+=strlen($line); if($headerBytes>32768){return 0;} if(str_starts_with($line,'HTTP/')){$response=[];} $parts=explode(':',$line,2); if(count($parts)===2){$k=strtolower(trim($parts[0])); if(in_array($k,['retry-after','x-ratelimit-remaining','ratelimit-remaining','content-type'],true)){$response[$k]=substr(trim($parts[1]),0,128);}} return strlen($line); }])) { throw new RuntimeException('curl_config'); }
            if (curl_exec($ch)===false || curl_getinfo($ch,CURLINFO_PRIMARY_IP)!==$ip) { throw new RuntimeException('transport'); }
            return ['code'=>(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE),'body'=>$body,'headers'=>$response,'latency'=>(int)round((microtime(true)-$start)*1000)];
        } finally { curl_close($ch); }
    }
    static function jsonSnapshot(string $body,string $field,string $type): string {
        if(strlen($body)>262144 || !preg_match('/^[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+){0,7}$/D',$field)){throw new RuntimeException('schema');}
        $data=json_decode($body,false,32,JSON_THROW_ON_ERROR); $value=$data;
        foreach(explode('.',$field) as $part){if(is_object($value)&&property_exists($value,$part)){$value=$value->$part;}elseif(is_array($value)&&ctype_digit($part)&&array_key_exists((int)$part,$value)){$value=$value[(int)$part];}else{throw new RuntimeException('schema');}}
        $valid=match($type){'array'=>is_array($value),'object'=>is_object($value),'string'=>is_string($value),'number'=>is_int($value)||is_float($value),'boolean'=>is_bool($value),default=>false};
        if(!$valid){throw new RuntimeException('schema');}
        return json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    }
    static function retryDelay(int $failures,int $interval,array $headers,int $now): int {
        $backoff=min(86400,max(60,$interval)*2**min(6,max(0,$failures-1))); $retry=$headers['retry-after']??'';
        if(is_string($retry)&&$retry!=='') { $seconds=ctype_digit($retry)?(int)$retry:((strtotime($retry)?:$now)-$now); $backoff=max($backoff,min(604800,max(0,$seconds))); }
        return (int)$backoff;
    }
}
