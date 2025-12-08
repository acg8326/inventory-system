# GoSevia - MacBook Development Setup Guide

Complete setup instructions for running GoSevia on macOS.

---

## Table of Contents

1. [Prerequisites](#prerequisites)
2. [Install Homebrew](#install-homebrew)
3. [Install PHP](#install-php)
4. [Install Composer](#install-composer)
5. [Install Node.js & npm](#install-nodejs--npm)
6. [Install MySQL](#install-mysql)
7. [Clone the Repository](#clone-the-repository)
8. [Backend Setup (Laravel)](#backend-setup-laravel)
9. [Frontend Setup (Vue.js)](#frontend-setup-vuejs)
10. [Running the Application](#running-the-application)
11. [Troubleshooting](#troubleshooting)

---

## Prerequisites

- macOS 12 (Monterey) or later
- Terminal access
- At least 4GB RAM
- 10GB free disk space

---

## Install Homebrew

Homebrew is the package manager for macOS.

```bash
# Install Homebrew
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"

# Add Homebrew to PATH (for Apple Silicon Macs)
echo 'eval "$(/opt/homebrew/bin/brew shellenv)"' >> ~/.zprofile
eval "$(/opt/homebrew/bin/brew shellenv)"

# Verify installation
brew --version
```

---

## Install PHP

GoSevia requires PHP 8.1 or higher.

```bash
# Install PHP 8.2
brew install php@8.2

# Link PHP (if needed)
brew link php@8.2 --force

# Verify installation
php --version

# Check required extensions are enabled
php -m | grep -E "(pdo|mysql|mbstring|xml|curl|zip)"
```

### Required PHP Extensions

Make sure these extensions are enabled (most are included by default):

- `pdo_mysql`
- `mbstring`
- `xml`
- `curl`
- `zip`
- `bcmath`
- `json`
- `openssl`
- `tokenizer`

To enable extensions, edit `/opt/homebrew/etc/php/8.2/php.ini`:

```bash
# Open PHP configuration
nano /opt/homebrew/etc/php/8.2/php.ini

# Uncomment or add these lines:
extension=pdo_mysql
extension=mbstring
extension=curl
extension=zip
```

---

## Install Composer

Composer is the PHP dependency manager.

```bash
# Install Composer globally
brew install composer

# Verify installation
composer --version

# Alternative: Manual installation
# curl -sS https://getcomposer.org/installer | php
# sudo mv composer.phar /usr/local/bin/composer
```

---

## Install Node.js & npm

GoSevia frontend requires Node.js 18 or higher.

```bash
# Install Node.js (includes npm)
brew install node@18

# Link Node.js (if needed)
brew link node@18 --force

# Verify installations
node --version   # Should be v18.x.x or higher
npm --version    # Should be 9.x.x or higher

# Alternative: Install via nvm (Node Version Manager)
# curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/v0.39.0/install.sh | bash
# source ~/.zshrc
# nvm install 18
# nvm use 18
```

---

## Install MySQL

GoSevia uses MySQL as its database.

```bash
# Install MySQL
brew install mysql

# Start MySQL service
brew services start mysql

# Secure MySQL installation (set root password)
mysql_secure_installation

# Verify MySQL is running
mysql --version
brew services list | grep mysql
```

### Create Database

```bash
# Login to MySQL
mysql -u root -p

# Create database and user
CREATE DATABASE gosevia;
CREATE USER 'gosevia_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON gosevia.* TO 'gosevia_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Alternative: Use MySQL via MAMP or DBngin

If you prefer a GUI-based solution:

- **MAMP**: https://www.mamp.info/
- **DBngin**: https://dbngin.com/
- **TablePlus**: https://tableplus.com/ (GUI client)

---

## Clone the Repository

```bash
# Navigate to your projects directory
cd ~/Projects  # or your preferred location

# Clone the repository
git clone https://github.com/ramosangelazarah-pixel/gosevia.git

# Enter the project directory
cd gosevia
```

---

## Backend Setup (Laravel)

### 1. Install PHP Dependencies

```bash
# Navigate to backend directory
cd backend

# Install dependencies
composer install
```

### 2. Configure Environment

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

### 3. Edit Environment Variables

Open `.env` and configure:

```env
APP_NAME=GoSevia
APP_ENV=local
APP_KEY=base64:YOUR_GENERATED_KEY
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gosevia
DB_USERNAME=gosevia_user
DB_PASSWORD=your_secure_password

SANCTUM_STATEFUL_DOMAINS=localhost:5173,localhost:8000
SESSION_DOMAIN=localhost
```

### 4. Run Database Migrations

```bash
# Run migrations
php artisan migrate

# (Optional) Seed sample data
php artisan db:seed

# Or use the API seed endpoint after starting the server
```

### 5. Create Storage Link

```bash
php artisan storage:link
```

### 6. Clear Caches

```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

---

## Frontend Setup (Vue.js)

### 1. Install Node Dependencies

```bash
# Navigate to frontend directory
cd ../frontend  # or from root: cd frontend

# Install dependencies
npm install
```

### 2. Configure Environment

```bash
# Create environment file
cp .env.example .env  # if exists, otherwise create manually
```

Create or edit `.env`:

```env
VITE_API_BASE_URL=http://localhost:8000/api
```

---

## Running the Application

### Option 1: Run in Separate Terminals

**Terminal 1 - Backend (Laravel):**

```bash
cd ~/Projects/gosevia/backend
php artisan serve
# Backend runs on http://localhost:8000
```

**Terminal 2 - Frontend (Vue.js):**

```bash
cd ~/Projects/gosevia/frontend
npm run dev
# Frontend runs on http://localhost:5173
```

### Option 2: Using a Script

Create a startup script `start-gosevia.sh` in the project root:

```bash
#!/bin/bash

echo "🚀 Starting GoSevia..."

# Start backend in background
cd backend
php artisan serve &
BACKEND_PID=$!
echo "✅ Backend started (PID: $BACKEND_PID)"

# Start frontend
cd ../frontend
npm run dev &
FRONTEND_PID=$!
echo "✅ Frontend started (PID: $FRONTEND_PID)"

echo ""
echo "📍 Backend:  http://localhost:8000"
echo "📍 Frontend: http://localhost:5173"
echo ""
echo "Press Ctrl+C to stop all services"

# Wait for Ctrl+C
trap "kill $BACKEND_PID $FRONTEND_PID; exit" SIGINT
wait
```

Make it executable and run:

```bash
chmod +x start-gosevia.sh
./start-gosevia.sh
```

---

## Accessing the Application

1. **Frontend (Main App)**: http://localhost:5173
2. **Backend API**: http://localhost:8000/api
3. **API Health Check**: http://localhost:8000/api/test

### Default Login Credentials

After seeding the database:

- **Email**: `admin@gosevia.com`
- **Password**: `password123`

Or create a new account via the registration page.

---

## Troubleshooting

### PHP Issues

**Problem**: `php` command not found

```bash
# Add PHP to PATH
echo 'export PATH="/opt/homebrew/opt/php@8.2/bin:$PATH"' >> ~/.zshrc
source ~/.zshrc
```

**Problem**: Missing PHP extension

```bash
# Install common extensions
brew install php@8.2

# Or install specific extension via PECL
pecl install extension_name
```

### MySQL Issues

**Problem**: Can't connect to MySQL

```bash
# Check if MySQL is running
brew services list

# Start MySQL
brew services start mysql

# Check MySQL socket location
mysql_config --socket
```

**Problem**: Access denied for user

```bash
# Reset MySQL root password
brew services stop mysql
mysqld_safe --skip-grant-tables &
mysql -u root

# In MySQL:
FLUSH PRIVILEGES;
ALTER USER 'root'@'localhost' IDENTIFIED BY 'new_password';
EXIT;

# Restart MySQL normally
brew services start mysql
```

### Node.js Issues

**Problem**: `node` command not found

```bash
# Add Node to PATH
echo 'export PATH="/opt/homebrew/opt/node@18/bin:$PATH"' >> ~/.zshrc
source ~/.zshrc
```

**Problem**: npm permission errors

```bash
# Fix npm permissions
mkdir ~/.npm-global
npm config set prefix '~/.npm-global'
echo 'export PATH=~/.npm-global/bin:$PATH' >> ~/.zshrc
source ~/.zshrc
```

### Laravel Issues

**Problem**: Class not found errors

```bash
cd backend
composer dump-autoload
php artisan config:clear
```

**Problem**: Migration errors

```bash
# Reset and re-run migrations
php artisan migrate:fresh

# Or with seeding
php artisan migrate:fresh --seed
```

**Problem**: CORS errors

Make sure your `.env` has correct CORS settings:

```env
SANCTUM_STATEFUL_DOMAINS=localhost:5173,localhost:8000
SESSION_DOMAIN=localhost
```

### Vite/Frontend Issues

**Problem**: Vite HMR not working

```bash
# Clear Vite cache
rm -rf node_modules/.vite
npm run dev
```

**Problem**: Module not found

```bash
# Reinstall dependencies
rm -rf node_modules
rm package-lock.json
npm install
```

---

## Additional Tools (Recommended)

### Database GUI

```bash
# TablePlus (freemium)
brew install --cask tableplus

# Sequel Ace (free)
brew install --cask sequel-ace

# DBeaver (free, cross-platform)
brew install --cask dbeaver-community
```

### API Testing

```bash
# Postman
brew install --cask postman

# Insomnia
brew install --cask insomnia
```

### Code Editor

```bash
# Visual Studio Code
brew install --cask visual-studio-code

# Install recommended extensions:
# - PHP Intelephense
# - Laravel Extension Pack
# - Vue Language Features (Volar)
# - ESLint
# - Prettier
```

---

## Project Structure

```
gosevia/
├── backend/                 # Laravel API
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   └── Middleware/
│   │   ├── Models/
│   │   └── Services/
│   ├── database/
│   │   └── migrations/
│   ├── routes/
│   │   └── api.php
│   └── .env
│
├── frontend/                # Vue.js SPA
│   ├── src/
│   │   ├── components/
│   │   ├── pages/
│   │   ├── router/
│   │   ├── services/
│   │   ├── stores/
│   │   └── utils/
│   ├── package.json
│   └── vite.config.mjs
│
├── docs/                    # Documentation
│   └── MACBOOK_SETUP.md
│
├── FLOW.md                  # Feature roadmap
└── README.md                # Project overview
```

---

## Plan Tiers & Features

GoSevia has three subscription tiers:

| Feature                    | Basic | Growth | Business |
|----------------------------|-------|--------|----------|
| Inventory Management       | ✅    | ✅     | ✅       |
| Client Management          | ✅    | ✅     | ✅       |
| Invoice Creation           | ✅    | ✅     | ✅       |
| Reports                    | Basic | Full   | Full     |
| Manual Price Editing       | ❌    | ❌     | ✅       |
| Invoice Customization      | ❌    | ✅     | ✅       |
| Customer Reports           | ❌    | ✅     | ✅       |

---

## Support

For issues or questions:

1. Check the [Troubleshooting](#troubleshooting) section
2. Review existing GitHub Issues
3. Create a new issue with detailed error logs

---

## Quick Reference Commands

```bash
# Start services
brew services start mysql
cd backend && php artisan serve
cd frontend && npm run dev

# Stop services
brew services stop mysql

# Database
php artisan migrate
php artisan migrate:fresh --seed
php artisan db:seed

# Clear caches
php artisan optimize:clear

# View logs
tail -f backend/storage/logs/laravel.log
```

---

*Last updated: December 2025*
