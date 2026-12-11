#!/bin/bash

echo "Creating .env file for socket server..."
echo ""

cat > .env << 'EOF'
PORT=3001
NODE_ENV=development
FRONTEND_URL=http://localhost:5173
BACKEND_URL=http://localhost:8000
EOF

echo ".env file created successfully!"
echo ""
echo "File contents:"
cat .env
echo ""
echo "You can now start the socket server with: npm run dev"

