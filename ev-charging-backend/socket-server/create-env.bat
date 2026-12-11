@echo off
echo Creating .env file for socket server...
echo.

(
echo PORT=3001
echo NODE_ENV=development
echo FRONTEND_URL=http://localhost:5173
echo BACKEND_URL=http://localhost:8000
) > .env

echo .env file created successfully!
echo.
echo File contents:
type .env
echo.
echo You can now start the socket server with: npm run dev
pause

