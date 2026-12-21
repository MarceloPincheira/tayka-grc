FROM redis:8.12-alpine
RUN apk upgrade --no-cache
USER redis
