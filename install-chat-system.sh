#!/bin/bash

# Chat System Setup Script
# Run this script when setting up the project for the first time

set -e  # Exit on error

echo "=========================================="
echo "Chat System Setup"
echo "=========================================="
echo ""

# Colors
GREEN='\033[0;32m'
RED='\033[0;31m'
NC='\033[0m' # No Color

# Check if we're in the right directory
if [ ! -d "ev-charging-backend" ] || [ ! -d "ev-charging-frontend" ]; then
    echo -e "${RED}Error: Please run this script from the project root directory${NC}"
    exit 1
fi

echo "Starting setup..."
echo ""

# Step 1: Install Socket Server Dependencies
echo "[1/3] Installing Socket Server dependencies..."
cd ev-charging-backend/socket-server
npm install
if [ $? -eq 0 ]; then
    echo -e "${GREEN}[OK] Socket server dependencies installed${NC}"
else
    echo -e "${RED}Error: Failed to install socket server dependencies${NC}"
    exit 1
fi
cd ../..
echo ""

# Step 2: Install Frontend Dependencies
echo "[2/3] Installing Frontend dependencies..."
cd ev-charging-frontend
npm install
if [ $? -eq 0 ]; then
    echo -e "${GREEN}[OK] Frontend dependencies installed${NC}"
else
    echo -e "${RED}Error: Failed to install frontend dependencies${NC}"
    exit 1
fi
cd ..
echo ""

# Step 3: Run Database Migrations
echo "[3/3] Running database migrations..."
cd ev-charging-backend
php artisan migrate
if [ $? -eq 0 ]; then
    echo -e "${GREEN}[OK] Database setup complete${NC}"
else
    echo -e "${RED}Warning: Migrations may have already been run${NC}"
fi
cd ..
echo ""

echo "=========================================="
echo "Setup Complete!"
echo "=========================================="
echo ""
echo "Next steps:"
echo "1. Start Laravel: cd ev-charging-backend && php artisan serve"
echo "2. Start Socket: cd ev-charging-backend/socket-server && npm run dev"
echo "3. Start Frontend: cd ev-charging-frontend && npm run dev"
echo ""
echo "Then open: http://localhost:5173"
echo "Click 'Live Chat' in the sidebar"
echo ""
