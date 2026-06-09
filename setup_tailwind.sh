#!/bin/bash

# Ensure we are in the KonnectLocal root
cd /opt/lampp/htdocs/KonnectLocal

# Initialize npm (accept defaults)
npm init -y

# Install Tailwind CSS v3 and its peer dependencies
npm install -D tailwindcss@^3 postcss autoprefixer

# Generate Tailwind config file
npx tailwindcss init

# Create source CSS folder and input file
mkdir -p frontend/assets/css/src
cat > frontend/assets/css/src/input.css << 'EOF'
@tailwind base;
@tailwind components;
@tailwind utilities;
EOF

# Update tailwind.config.js to scan all HTML files (v3 compatible)
cat > tailwind.config.js << 'EOF'
/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ["./frontend/**/*.{html,js}"],
  theme: {
    extend: {},
  },
  plugins: [],
}
EOF

# Add build scripts to package.json
node -e "
const fs = require('fs');
const pkg = JSON.parse(fs.readFileSync('package.json', 'utf8'));
pkg.scripts = pkg.scripts || {};
pkg.scripts.build = 'npx tailwindcss -i ./frontend/assets/css/src/input.css -o ./frontend/assets/css/output.css --minify';
pkg.scripts.watch = 'npx tailwindcss -i ./frontend/assets/css/src/input.css -o ./frontend/assets/css/output.css --watch';
fs.writeFileSync('package.json', JSON.stringify(pkg, null, 2));
"

echo "✅ Tailwind CSS v3 installed successfully!"
echo "Build: npm run build"
echo "Watch: npm run watch"
