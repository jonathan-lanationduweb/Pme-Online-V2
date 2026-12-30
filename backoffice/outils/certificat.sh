#!/usr/bin/env bash
# Certificat local pour les trois noms. L'autorité est limitée à pme-online.local par contrainte de nom, et sa clé privée est détruite aussitôt.
set -euo pipefail
export MSYS_NO_PATHCONV=1
D="${1:?dossier des certificats}"; mkdir -p "$D"; cd "$D"; [ -f pme-online.crt ] && { echo "Certificat déjà présent."; exit 0; }
cat > ca.cnf <<X
[req]
distinguished_name=dn
x509_extensions=ca
prompt=no
[dn]
CN=PME-Online local ($(date +%Y-%m-%d))
[ca]
basicConstraints=critical,CA:TRUE,pathlen:0
keyUsage=critical,keyCertSign
subjectKeyIdentifier=hash
nameConstraints=critical,permitted;DNS:pme-online.local
[feuille]
basicConstraints=critical,CA:FALSE
keyUsage=critical,digitalSignature
extendedKeyUsage=serverAuth
subjectKeyIdentifier=hash
authorityKeyIdentifier=keyid
subjectAltName=DNS:www.pme-online.local,DNS:pme-online.local,DNS:admin.pme-online.local
X
openssl ecparam -name prime256v1 -genkey -noout -out ca.key
openssl req -x509 -new -sha256 -key ca.key -days 396 -config ca.cnf -out pme-online-ca.crt
openssl ecparam -name prime256v1 -genkey -noout -out pme-online.key
openssl req -new -key pme-online.key -subj "/CN=www.pme-online.local" -out feuille.csr
openssl x509 -req -sha256 -in feuille.csr -CA pme-online-ca.crt -CAkey ca.key -set_serial "0x$(openssl rand -hex 16)" -days 395 -extfile ca.cnf -extensions feuille -out pme-online.crt
rm -f ca.key ca.cnf feuille.csr
openssl verify -CAfile pme-online-ca.crt pme-online.crt; openssl x509 -in pme-online.crt -noout -ext subjectAltName -enddate
