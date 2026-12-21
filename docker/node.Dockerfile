FROM node:24-alpine3.25 AS node
FROM oven/bun:1.5.0-alpine AS installer

# Solo los ejecutables necesarios. El npm incluido en Node aún trae tar 7.5.22.
FROM alpine:3.25
RUN apk upgrade --no-cache && apk add --no-cache libstdc++ ca-certificates
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=installer /usr/local/bin/bun /usr/local/bin/bun
WORKDIR /app
