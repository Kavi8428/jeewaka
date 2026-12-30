<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - JMC' : 'JMC'; ?></title>
  <?php include __DIR__ . '/head.php'; ?>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased overflow-x-hidden">
  
  <?php include __DIR__ . '/heartbeat_loader.php'; ?>

  <?php 
  // On non-home pages, auto-dismiss heartbeat loader once DOM is ready
  $isHomePage = (!isset($_GET['page']) || $_GET['page'] === 'home');
  if (!$isHomePage):
  ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      if (typeof window.dismissHeartbeatLoader === 'function') {
        window.dismissHeartbeatLoader();
      }
    });
  </script>
  <?php endif; ?>

  <?php include __DIR__ . '/sidebar.php'; ?>
  <?php include __DIR__ . '/navbar.php'; ?>

  <main id="main-content" class="pt-16 min-h-screen flex flex-col transition-all duration-300 xl:ml-64">
    <div class="p-6 flex-grow">
    <?php include __DIR__ . '/context_menu.php'; ?>
