#!/usr/bin/env bash
# Restauração do banco de dados do MR Biblioteca a partir de um backup.
# Uso, na pasta do projeto:  bash docker/restore.sh backups/biblioteca_AAAAMMDD_HHMMSS.sql.gz
# ATENÇÃO: substitui todos os dados atuais pelos dados do backup.
set -euo pipefail

cd "$(dirname "$0")/.."
arquivo="${1:-}"
if [ -z "$arquivo" ] || [ ! -f "$arquivo" ]; then
  echo "Informe o arquivo de backup. Disponíveis:" >&2
  ls -1t backups/*.sql.gz 2>/dev/null >&2 || echo "  (nenhum backup em backups/)" >&2
  exit 1
fi

read -r -p "Substituir TODOS os dados atuais por $arquivo? Digite SIM para continuar: " resposta
[ "$resposta" = "SIM" ] || { echo "Restauração cancelada."; exit 0; }

# Antes de restaurar, guarda uma cópia do estado atual (com outro nome, para não sobrescrever o backup escolhido)
bash docker/backup.sh antes_restauracao

gzip -dc "$arquivo" | docker compose exec -T db sh -c \
  'exec mysql --default-character-set=utf8mb4 -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"'

docker compose exec -T app php artisan migrate --force
echo "Restauração concluída a partir de $arquivo."
