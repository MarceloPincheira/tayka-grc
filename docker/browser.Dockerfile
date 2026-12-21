FROM mcr.microsoft.com/playwright:v1.66.1-noble

# Los recorridos usan Chromium con las dependencias ya instaladas por el servicio node.
RUN apt-get purge -y gstreamer1.0-plugins-bad libgstreamer-plugins-bad1.0-0 \
    && npm uninstall --global --offline --ignore-scripts npm \
    && node --version
