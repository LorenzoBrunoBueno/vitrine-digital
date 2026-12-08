#!/usr/bin/env bash
# Backup do banco e dos arquivos enviados (RNF14).
# Uso: scripts/backup.sh USUARIO_DO_BANCO NOME_DO_BANCO [HOST]
# Gera backups/AAAA-MM-DD_HHMM/{banco.sql.gz, uploads.tar.gz}
# Restauração: gunzip < banco.sql.gz | mysql -u USUARIO -p NOME_DO_BANCO
#              tar -xzf uploads.tar.gz -C public/
set -euo pipefail
USUARIO="${1:?Informe o usuário do banco}"
BANCO="${2:?Informe o nome do banco}"
HOST="${3:-127.0.0.1}"
RAIZ="$(cd "$(dirname "$0")/.." && pwd)"
DESTINO="$RAIZ/backups/$(date +%Y-%m-%d_%H%M)"
mkdir -p "$DESTINO"
mysqldump -h "$HOST" -u "$USUARIO" -p --single-transaction --routines "$BANCO" | gzip > "$DESTINO/banco.sql.gz"
tar -czf "$DESTINO/uploads.tar.gz" -C "$RAIZ/public" uploads
echo "Backup salvo em $DESTINO"
# Mantém só os 10 backups mais recentes
ls -1dt "$RAIZ"/backups/*/ | tail -n +11 | xargs -r rm -rf
