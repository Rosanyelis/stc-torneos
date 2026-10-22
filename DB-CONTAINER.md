# 🐳 Base de Datos MySQL (Docker) — stc_torneos

Documento de referencia para levantar la base de datos del proyecto si se apaga o el contenedor se elimina.

> ⚠️ **Cuidado:** este documento contiene credenciales. No subirlo a repositorios
> públicos (el `.gitignore` **no** excluye este archivo).

---

## 📋 Datos del contenedor

| Elemento | Valor |
|---|---|
| Nombre del contenedor | `mysql-web-db-1` |
| Imagen | `mysql:8` (MySQL 8.4.6) |
| Puerto host → contenedor | `3310` → `3306` |
| Volumen de datos (Docker) | `mysql_web-db` |
| Ruta real de los datos en el host | `/var/lib/docker/volumes/mysql_web-db/_data` |
| Política de reinicio original | `no` (por eso no arrancaba solo al reiniciar el servidor) |

## 🔑 Credenciales (mismas que en el `.env`)

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3310
DB_DATABASE=stc_torneos
DB_USERNAME=stc_torneos
DB_PASSWORD=dxA9aj.4iZBmWy,)
```

- Usuario **root** usa la misma contraseña: `dxA9aj.4iZBmWy,)`
- Ambos usuarios aceptan conexiones desde cualquier host (`%`)

---

## 🚀 Caso 1: El contenedor está apagado (lo más común)

Verificar estado:

```bash
docker ps -a --filter name=mysql-web-db-1
```

Si aparece con estado `Exited`, basta con encenderlo:

```bash
docker start mysql-web-db-1
```

Verificar que quedó funcionando:

```bash
docker ps --filter name=mysql-web-db-1          # debe mostrarse "Up"
docker logs --tail 20 mysql-web-db-1            # sin errores
docker exec mysql-web-db-1 mysql -ustc_torneos -p'dxA9aj.4iZBmWy,)' -h127.0.0.1 -P3306 stc_torneos -e "SHOW TABLES LIMIT 5"
```

## ♻️ Caso 2: El contenedor se eliminó (o el servidor completo)

El volumen `mysql_web-db` **no se borra** junto con el contenedor (a menos que se
use `docker volume rm` o `docker compose down -v`), así que los datos sobreviven.
Recrear el contenedor apuntando al mismo volumen:

```bash
docker run -d \
  --name mysql-web-db-1 \
  -p 3310:3306 \
  -v mysql_web-db:/var/lib/mysql \
  -e MYSQL_ROOT_PASSWORD='dxA9aj.4iZBmWy,)' \
  --restart unless-stopped \
  mysql:8
```

> Ojo: las bases de datos `stc_torneos` y usuarios viven en el volumen, así que
> **no es necesario** volver a crear la BD ni el usuario (el `MYSQL_ROOT_PASSWORD`
> solo aplica si el volumen estuviera vacío).

## 🔄 Caso 3: Recomendado — que no vuelva a pasar

El contenedor original se creó con `--restart no`. Cambiarlo para que arranque
solo al reiniciar el servidor:

```bash
docker update --restart unless-stopped mysql-web-db-1
```

---

## 🩺 Diagnóstico rápido

```bash
# Ver logs
docker logs -f mysql-web-db-1

# Entrar a la consola de MySQL
docker exec -it mysql-web-db-1 mysql -ustc_torneos -p stc_torneos

# Probar el puerto desde el host
mysql -h127.0.0.1 -P3310 -ustc_torneos -p stc_torneos -e "SELECT 1"

# Ver dónde están los datos
docker volume inspect mysql_web-db
```

## 💾 Backup sugerido

```bash
# Exportar toda la BD a un archivo .sql con fecha
docker exec mysql-web-db-1 mysqldump -uroot -p'dxA9aj.4iZBmWy,)' stc_torneos \
  > /var/backups/stc_torneos_$(date +%F).sql
```

## ⚠️ Otros MySQL en este servidor (no confundir)

| Contenedor | Puerto host | Estado típico |
|---|---|---|
| `mysql-web-db-1` ← **este proyecto** | **3310** | el que usamos |
| `romanocc-db` | 3307 | otro proyecto |
| `tigers-db` | 3308 | otro proyecto |
| `mysql-web-db-1`... otros por si hay duplicados tras un recreate | — | revisar con `docker ps -a` |

Si tras un recreate queda un contenedor viejo con el mismo nombre, renombrarlo o
eliminarlo antes: `docker rm -f mysql-web-db-1`.
