# The Flutter SDK for running the app as a web app in a container:
# `flutter run -d web-server` against the bind-mounted app/ (see the `flutter`
# service in backend/compose.yaml). Running Flutter natively works just as well.

FROM debian:bookworm-slim AS sdk

RUN apt-get update && apt-get install -y --no-install-recommends \
      git curl unzip xz-utils ca-certificates \
 && rm -rf /var/lib/apt/lists/*

# Keep in sync with .github/workflows/ci.yml.
ARG FLUTTER_VERSION=3.44.6
ENV FLUTTER_HOME=/opt/flutter \
    PUB_CACHE=/pub-cache \
    PATH=/opt/flutter/bin:/opt/flutter/bin/cache/dart-sdk/bin:$PATH

RUN git clone --depth 1 --branch ${FLUTTER_VERSION} https://github.com/flutter/flutter.git $FLUTTER_HOME \
 && git config --global --add safe.directory $FLUTTER_HOME \
 && git config --global --add safe.directory /app \
 && flutter config --enable-web --no-analytics \
 && dart --disable-analytics \
 && flutter precache --web


FROM sdk AS dev

WORKDIR /app
EXPOSE 8080

CMD ["/bin/sh", "-c", "flutter pub get && exec flutter run -d web-server --web-hostname 0.0.0.0 --web-port 8080 --dart-define=API_BASE_URL=${API_BASE_URL}"]
