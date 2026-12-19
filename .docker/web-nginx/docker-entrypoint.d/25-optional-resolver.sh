#!/bin/sh
# Drop the resolver directive when RESOLVER is blank. nginx then falls back
# to the system resolver (/etc/resolv.conf), which is all the compose.dev
# stack needs (embedded DNS); k8s deployments set RESOLVER to kube-dns.
# Runs after 20-envsubst-on-templates.sh has generated /etc/nginx/nginx.conf.
if [ -z "${RESOLVER:-}" ]; then
	sed -i '/^[[:space:]]*resolver[[:space:]]/d' /etc/nginx/nginx.conf
fi