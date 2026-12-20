FROM postgres:17-alpine3.25
# El servicio se inicia como postgres. La rama de cambio de usuario de la imagen
# oficial no se ejecuta, por lo que no se necesita el binario auxiliar gosu.
RUN apk upgrade --no-cache && rm -f /usr/local/bin/gosu
USER postgres
