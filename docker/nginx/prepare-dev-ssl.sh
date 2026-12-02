#!/bin/sh
set -eu

ssl_dir=${1:-docker/nginx/ssl/dev}
certificate="$ssl_dir/certificate.crt"
private_key="$ssl_dir/private.key"

if [ -f "$certificate" ] && [ -f "$private_key" ]; then
    exit 0
fi

if [ -e "$certificate" ] || [ -e "$private_key" ]; then
    echo "Falta el certificado o la clave en $ssl_dir; no se sobrescribiran los archivos existentes." >&2
    exit 1
fi

mkdir -p "$ssl_dir"
temp_dir=$(mktemp -d "$ssl_dir/.ssl-XXXXXX")
trap 'rm -f "$temp_dir/certificate.crt" "$temp_dir/private.key"; rmdir "$temp_dir"' EXIT

umask 077
openssl req -x509 -newkey rsa:2048 -nodes -days 365 \
    -keyout "$temp_dir/private.key" \
    -out "$temp_dir/certificate.crt" \
    -subj "/CN=cap-erp-admin-dev.com" \
    -addext "subjectAltName=DNS:cap-erp-admin-dev.com,DNS:cap-erp-ecommerce-dev.com,DNS:cap-erp-ventas-dev.com,DNS:localhost"
chmod 644 "$temp_dir/certificate.crt"
mv "$temp_dir/private.key" "$private_key"
mv "$temp_dir/certificate.crt" "$certificate"
echo "Certificado autofirmado de desarrollo creado en $ssl_dir."
