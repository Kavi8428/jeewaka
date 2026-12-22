const fs = require('fs');
const path = require('path');

const usersDir = path.join(__dirname, 'dashboard', 'pages', 'pages', 'users');

function migrateFile(filePath) {
  let content = fs.readFileSync(filePath, 'utf8');

  // Identify where the actual content begins and ends.
  // We'll assume everything up to the end of the <nav> tag is boilerplate.
  // Some pages might have a different structure, so we need to be careful.
  
  // Find the end of the </nav> tag
  const navEndIndex = content.indexOf('</nav>');
  
  if (navEndIndex === -1) {
    console.log(`Skipping ${path.basename(filePath)} - no </nav> found.`);
    return;
  }

  // Find the start of </body>
  const bodyEndIndex = content.lastIndexOf('</body>');
  
  if (bodyEndIndex === -1) {
    console.log(`Skipping ${path.basename(filePath)} - no </body> found.`);
    return;
  }

  // Extract the page-specific content
  let pageContent = content.substring(navEndIndex + 6, bodyEndIndex).trim();

  // Also replace any old API endpoints if needed (e.g., ../../../../attributes/ -> ../../../../api/)
  // But wait, the API structure was domain-based, so I need to be careful.
  // Actually, I moved them to api/patient/fetch.php etc.
  
  // Let's create the new template
  const newTemplate = `<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../../../index.php");
    exit();
}
// Extract page title from old file if possible
$pageTitle = "${path.basename(filePath, '.php').toUpperCase()}";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?= $pageTitle ?></title>
  <?php include '../../../includes/head.php'; ?>
  <!-- Retain original Head scripts (Handsontable, etc.) if any were present -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/handsontable/dist/handsontable.full.min.css">
  <script src="https://cdn.jsdelivr.net/npm/handsontable/dist/handsontable.full.min.js"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased overflow-x-hidden">
  
  <?php include '../../../includes/sidebar.php'; ?>
  <?php include '../../../includes/navbar.php'; ?>

  <main class="xl:ml-64 pt-16 min-h-screen flex flex-col transition-all duration-300">
    <div class="p-6 flex-grow">
      
      <!-- Start Migrated Content -->
      ${pageContent}
      <!-- End Migrated Content -->

    </div>
  </main>

  <?php include '../../../includes/footer.php'; ?>
`;

  fs.writeFileSync(filePath, newTemplate, 'utf8');
  console.log(`Migrated ${path.basename(filePath)}`);
}

// Migrate all files in the directory
fs.readdirSync(usersDir).forEach(file => {
  if (file.endsWith('.php')) {
    migrateFile(path.join(usersDir, file));
  }
});
