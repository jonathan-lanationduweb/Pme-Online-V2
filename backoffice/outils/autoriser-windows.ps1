# À lancer en administrateur. Trois actions, et rien d'autre :
#  1. ajoute les trois noms pme-online.local au fichier hosts (copie de sauvegarde avant) ;
#  2. approuve l'autorité locale, limitée par contrainte de nom à pme-online.local ;
#  3. vérifie la syntaxe d'Apache, puis le redémarre.
param([string]$Prive = 'C:\wamp64\prive-pme-online', [string]$Service = 'wampapache64')
$ErrorActionPreference = 'Stop'
$journal = Join-Path $Prive 'journaux\autoriser-windows.txt'
function Write-Etape([string]$t) { "$(Get-Date -Format s) $t" | Out-File $journal -Append -Encoding utf8 }
'' | Out-File $journal -Encoding utf8
try {
  $hosts = Join-Path $env:SystemRoot 'System32\drivers\etc\hosts'
  $texte = [IO.File]::ReadAllText($hosts)
  $noms = @('www.pme-online.local', 'pme-online.local', 'admin.pme-online.local') | Where-Object { $texte -notmatch ('(?m)^\s*127\.0\.0\.1\s+' + [regex]::Escape($_) + '\s*$') }
  if ($noms) {
    Copy-Item $hosts (Join-Path $Prive ('sauvegardes\hosts-' + (Get-Date -Format 'yyyyMMdd-HHmmss')))
    $ajout = "`r`n# PME-Online (local)`r`n" + (($noms | ForEach-Object { "127.0.0.1 $_" }) -join "`r`n") + "`r`n"
    [IO.File]::AppendAllText($hosts, $ajout, [Text.Encoding]::ASCII)
  }
  Write-Etape "hosts : $(@($noms).Count) nom(s) ajoute(s)"
  $ca = New-Object Security.Cryptography.X509Certificates.X509Certificate2 (Join-Path $Prive 'certificats\pme-online-ca.crt')
  if ($ca.Subject -notlike 'CN=PME-Online local*' -or -not ($ca.Extensions | Where-Object { $_.Oid.Value -eq '2.5.29.30' -and $_.Critical })) { throw 'Certificat inattendu ou sans contrainte de nom.' }
  $mag = New-Object Security.Cryptography.X509Certificates.X509Store 'Root', 'LocalMachine'
  $mag.Open('ReadWrite'); if (-not $mag.Certificates.Find('FindByThumbprint', $ca.Thumbprint, $false).Count) { $mag.Add($ca) }; $mag.Close()
  Write-Etape "certificat approuve : $($ca.Thumbprint)"
  $exe = ([regex]::Match((Get-CimInstance Win32_Service -Filter "Name='$Service'").PathName, '^"?([^"]+?httpd\.exe)')).Groups[1].Value
  $p = Start-Process $exe -ArgumentList '-t' -Wait -PassThru -WindowStyle Hidden
  if ($p.ExitCode -ne 0) { throw 'Syntaxe Apache refusee : aucun redemarrage.' }
  Restart-Service $Service
  Write-Etape "Apache : $((Get-Service $Service).Status)"
  Write-Etape 'TERMINE'
} catch { Write-Etape "ECHEC : $($_.Exception.Message)"; exit 1 }
