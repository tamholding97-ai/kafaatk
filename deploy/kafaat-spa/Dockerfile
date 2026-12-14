# Static Flutter Web bundle for app.kafaatk.com.
#
# The Laravel container cannot serve this: app.kafaatk.com is neither a
# central_domain nor a tenant domain, so InitializeTenancyByDomain finds no
# `domains` row, throws, and bootstrap/app.php renders the branded
# errors.workspace-not-found 404 page. Hence its own container and its own
# Traefik router.
#
# The bundle is built on a workstation and rsynced in as ./build/web: the VPS
# has no Flutter SDK, the community Flutter image is ~2.5 GB, and a dart2js
# release compile is a CPU and memory spike aimed at the same box that runs the
# shared MySQL.
FROM nginxinc/nginx-unprivileged:1.27-alpine

# nginx-unprivileged listens on 8080 as uid 101, so nothing here needs root and
# nothing needs a capability reachable from the proxy network.
COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY build/web/ /usr/share/nginx/html/

HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
    CMD wget -qO- http://127.0.0.1:8080/index.html >/dev/null || exit 1
