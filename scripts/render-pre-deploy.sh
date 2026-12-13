#!/usr/bin/env bash
set -euo pipefail

echo "[ACES Pre-Deploy] Running database migrations..."
php artisan migrate --force

echo "[ACES Pre-Deploy] Seeding recommendation routes, roadmap templates, and 30 RIASEC questions..."
php artisan db:seed --class=RecommendationRouteSeeder --force
php artisan db:seed --class=RoadmapTemplateSeeder --force
php artisan db:seed --class=RouteAssessmentQuestionSeeder --force

ONET_DIR="${ONET_DATA_PATH:-storage/app/onet}"
if [ -f "${ONET_DIR}/occupation_data.csv" ] && \
   [ -f "${ONET_DIR}/career_interest_types.csv" ] && \
   [ -f "${ONET_DIR}/task_statements.csv" ] && \
   [ -f "${ONET_DIR}/job_titles.csv" ]; then
  echo "[ACES Pre-Deploy] O*NET CSV files found in ${ONET_DIR}. Running onet:import..."
  php artisan onet:import --path="${ONET_DIR}"
else
  echo "[ACES Pre-Deploy] O*NET CSV files not found in ${ONET_DIR}. Skipping onet:import."
fi

echo "[ACES Pre-Deploy] Done."
