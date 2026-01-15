# Laravel + Vue 3 Tenant Management System

A modern, tenant-scoped application featuring a Laravel 11 API and a Vue 3 (Vite) frontend. This system includes product management, customer tracking, and a real-time analytics dashboard.

## 🚀 Key Features

- **Multi-Tenancy:** Data isolation using `tenant_id` scoping.
- **Real-time Dashboard:** Aggregate stats for products, customers, and orders.
- **Modern UI:** Built with Vue 3 Composition API, Tailwind CSS, and headless components.
- **Dockerized Infrastructure:** Consistent environments for local and production-like development.

---

## 🛠️ Backend Setup (Docker)

The backend is managed via Docker. We use a deployment script to automate container orchestration, migrations, and environment setup.

### Prerequisites
- Docker & Docker Compose
- A valid `.env` file (copied from `.env.example`)

### Local Environment
To spin up the containers for local development:
```bash
chmod +x bin/deploy.sh
./bin/deploy.sh local

Here is a clean, professional README.md formatted specifically for your project. You can copy the raw code block below and paste it directly into your file.

Markdown

# Laravel + Vue 3 Tenant Management System

A modern, tenant-scoped application featuring a Laravel 11 API and a Vue 3 (Vite) frontend. This system includes product management, customer tracking, and a real-time analytics dashboard.

## 🚀 Key Features

- **Multi-Tenancy:** Data isolation using `tenant_id` scoping.
- **Real-time Dashboard:** Aggregate stats for products, customers, and orders.
- **Modern UI:** Built with Vue 3 Composition API, Tailwind CSS, and headless components.
- **Dockerized Infrastructure:** Consistent environments for local and production-like development.

---

## 🛠️ Backend Setup (Docker)

The backend is managed via Docker. We use a deployment script to automate container orchestration, migrations, and environment setup.

### Prerequisites
- Docker & Docker Compose
- A valid `.env` file (copied from `.env.example`)

### Local Environment
To spin up the containers for local development:
```bash
chmod +x bin/deploy.sh
./bin/deploy.sh local
Staging/Development Environment
To deploy to a development server:

Bash

./bin/deploy.sh development

# Frontend Setup (Vue 3)
The frontend is built with Vite. For development, it is recommended to run the dev server on your host machine to benefit from Hot Module Replacement (HMR).
``` npm install ```
``` npm run build  ```
``` npm run dev  ```