@echo off
echo Creating upload directories for profile pictures...

mkdir "uploads\profiles" 2>nul
mkdir "uploads\admins" 2>nul
mkdir "uploads\donors" 2>nul
mkdir "uploads\field_agents" 2>nul
mkdir "uploads\beneficiaries" 2>nul
mkdir "uploads\volunteers" 2>nul
mkdir "uploads\distributions" 2>nul
mkdir "uploads\confirmations" 2>nul

echo.
echo Upload directories created successfully!
echo.
echo Directory structure:
echo - uploads\profiles (general)
echo - uploads\admins
echo - uploads\donors  
echo - uploads\field_agents
echo - uploads\beneficiaries
echo - uploads\volunteers
echo - uploads\distributions
echo - uploads\confirmations
echo.
pause