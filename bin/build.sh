#!/usr/bin/env bash
. ./bin/parse_env.sh

docker build -f docker/Dockerfile.production -t wegro-agent-onboarding-service:latest .
