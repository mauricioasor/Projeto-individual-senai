#!/usr/bin/env bash
# Backup do banco de dados do MR Biblioteca (R.N.F. de disponibilidade / revisão da v1.5).
# Uso, na pasta do projeto:  bash docker/backup.sh
# Gera backups/biblioteca_AAAAMMDD_HHMMSS.sql.gz e apaga cópias com mais de 30 dias.
# Um prefixo opcional muda o nome (usado pela restauração): bash docker/backup.sh antes_restauracao
set -euo pipefail

cd "$(dirname "$0")/.."
mkdir -p backups
prefixo="${1:-biblioteca}"
arquivo="backups/${prefixo}_$(date +%Y%m%d_%H%M%S).sql.gz"

# --single-transaction: cópia consistente sem travar o sistema (tabelas InnoDB)
docker compose exec -T db sh -c \
  'exec mysqldump --single-transaction --routines --triggers --default-character-set=utf8mb4 -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' \
  | gzip > "$arquivo"

# Um dump válido termina com a linha "-- Dump completed"
if ! gzip -dc "$arquivo" | tail -n 1 | grep -q "Dump completed"; then
  echo "ERRO: o backup $arquivo está incompleto." >&2
  rm -f "$arquivo"
  exit 1
fi

find backups -name 'biblioteca_*.sql.gz' -mtime +30 -delete
echo "Backup concluído: $arquivo ($(du -h "$arquivo" | cut -f1))"
