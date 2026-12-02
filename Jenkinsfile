// =====================================================================
// PIPELINE DECLARATIVO IC / EC / DC - ENCUESTAS CALI (ENTREGA 2)
// Sistema Completo de Gestión y Georreferenciación de Encuestas
// Sub-Agente 4: DevOps_Sprint2_Agent
// =====================================================================

pipeline {
    agent any

    options {
        timestamps()
        disableConcurrentBuilds()
        buildDiscarder(logRotator(numToKeepStr: '10'))
    }

    environment {
        IMAGE_NAME    = 'encuestas-cali'
        IMAGE_TAG     = '2.0-entrega2'
        ARTIFACT_DIR  = 'dist'
        ARTIFACT_FILE = 'dist/encuestas-cali-2.0-entrega2.tar.gz'
        MANIFEST_FILE = 'dist/release-manifest.txt'
        APP_PORT      = '8000'
    }

    stages {
        stage('Checkout & Composer') {
            steps {
                echo '=== ETAPA 0: CHECKOUT Y VALIDACIÓN DE DEPENDENCIAS COMPOSER ==='
                checkout scm
                sh '''
                    set -e
                    php -v
                    composer -V
                    composer validate --strict
                    composer install --prefer-dist --no-progress --no-interaction
                '''
            }
        }

        stage('Test Suite (IC)') {
            steps {
                echo '=== ETAPA 1 (IC): MIGRACIONES, SEEDERS Y SUITE PHPUNIT (29 PRUEBAS) ==='
                sh '''
                    set -e
                    cp -f .env.example .env.testing
                    php artisan key:generate --env=testing
                    DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan migrate:fresh --seed --env=testing
                    DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --env=testing
                '''
            }
        }

        stage('Build Docker Image & Artifact (EC)') {
            steps {
                echo '=== ETAPA 2 (EC): CONSTRUCCIÓN DOCKER Y EMPAQUETADO DE ARTEFACTO ==='
                sh '''
                    set -e
                    mkdir -p "${ARTIFACT_DIR}"
                    docker build -t "${IMAGE_NAME}:${IMAGE_TAG}" -f Dockerfile .
                    docker save "${IMAGE_NAME}:${IMAGE_TAG}" | gzip > "${ARTIFACT_FILE}"

                    SHA256_HASH=$(sha256sum "${ARTIFACT_FILE}" | awk '{print $1}')
                    cat <<EOF > "${MANIFEST_FILE}"
====================================================================
RELEASE MANIFEST - ENCUESTAS CALI (ENTREGA 2 - JENKINS)
====================================================================
Proyecto:       Sistema de Gestión y Georreferenciación de Encuestas
Versión:        ${IMAGE_TAG}
Imagen Docker:  ${IMAGE_NAME}:${IMAGE_TAG}
Artefacto:      ${ARTIFACT_FILE}
SHA256:         ${SHA256_HASH}
Build Number:   ${BUILD_NUMBER}
Git Branch:     ${GIT_BRANCH:-local}
Git Commit:     ${GIT_COMMIT:-local}
Fecha UTC:      $(date -u +"%Y-%m-%dT%H:%M:%SZ")
Alcance:        Sistema Completo (Requerimientos 1 al 9 + DomPDF GD)
====================================================================
EOF
                    cat "${MANIFEST_FILE}"
                    ls -lh "${ARTIFACT_DIR}"
                '''
                archiveArtifacts artifacts: 'dist/*', fingerprint: true
            }
        }

        stage('Continuous Deployment Verification (DC)') {
            when {
                anyOf {
                    branch 'main'
                    branch 'develop'
                    expression { return env.BRANCH_NAME == null }
                }
            }
            steps {
                echo '=== ETAPA 3 (DC): DESPLIEGUE CONTINUO Y SMOKE CHECKS ==='
                sh '''
                    set -e
                    gunzip -c "${ARTIFACT_FILE}" | docker load
                    docker compose up -d --no-build

                    echo "Esperando healthcheck de MySQL (encuestas_cali_db)..."
                    for i in $(seq 1 30); do
                        STATUS=$(docker inspect --format='{{.State.Health.Status}}' encuestas_cali_db 2>/dev/null || echo "starting")
                        if [ "$STATUS" = "healthy" ]; then
                            echo "MySQL saludable."
                            break
                        fi
                        sleep 3
                    done
                    [ "$(docker inspect --format='{{.State.Health.Status}}' encuestas_cali_db)" = "healthy" ]

                    echo "Esperando disponibilidad de Apache/Laravel en http://localhost:${APP_PORT}/login..."
                    for i in $(seq 1 30); do
                        CODE=$(curl -s -o /dev/null -w "%{http_code}" "http://localhost:${APP_PORT}/login" || echo "000")
                        if [ "$CODE" = "200" ]; then
                            echo "Apache/Laravel respondiendo HTTP 200."
                            break
                        fi
                        sleep 3
                    done

                    LOGIN_CODE=$(curl -s -o /dev/null -w "%{http_code}" "http://localhost:${APP_PORT}/login")
                    [ "$LOGIN_CODE" = "200" ]

                    SEDES_CODE=$(curl -s -o /tmp/jenkins_sedes.json -w "%{http_code}" "http://localhost:${APP_PORT}/api/puntos-atencion")
                    [ "$SEDES_CODE" = "200" ]
                    grep -q '"success":true' /tmp/jenkins_sedes.json

                    echo "Verificando extensiones PHP (GD para DomPDF) y memory_limit en contenedor..."
                    MODULES=$(docker compose exec -T app php -m)
                    for ext in gd pdo_mysql mbstring xml zip bcmath; do
                        echo "$MODULES" | grep -qi "^${ext}$" || { echo "Falta extensión PHP: ${ext}"; exit 1; }
                    done
                    MEM_LIMIT=$(docker compose exec -T app php -r "echo ini_get('memory_limit');")
                    [ "$MEM_LIMIT" = "256M" ]

                    echo "Smoke check post-despliegue completado exitosamente."
                '''
            }
        }
    }

    post {
        failure {
            sh 'docker compose logs --no-color --tail=100 || true'
        }
        always {
            sh 'docker compose down -v --remove-orphans || true'
            sh 'rm -f /tmp/jenkins_sedes.json || true'
        }
    }
}
