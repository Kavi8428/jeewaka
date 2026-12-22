<?php
// dashboard/pages/errors/403.php - 403 Forbidden Access Denied View
$pageTitle = "403 Access Denied";
$isStandalone = !isset($pageContent);
if ($isStandalone):
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Access Restricted - Jeewaka Medical Center</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center font-sans">
<?php endif; ?>

<div class="min-h-[70vh] flex items-center justify-center p-4">
  <div class="max-w-md w-full bg-white rounded-3xl shadow-lg border border-slate-100 p-8 text-center space-y-5">
    
    <!-- Shield Icon Badge -->
    <div class="w-20 h-20 rounded-full bg-rose-50 text-rose-500 border border-rose-100 flex items-center justify-center mx-auto text-3xl shadow-inner">
      <i class="fa-solid fa-shield-halved"></i>
    </div>

    <div class="space-y-2">
      <span class="px-3 py-1 rounded-full bg-rose-100 text-rose-700 text-[11px] font-extrabold tracking-wider uppercase inline-block">
        403 Forbidden
      </span>
      <h1 class="text-xl font-bold text-slate-800 m-0">Access Restricted</h1>
      <p class="text-xs text-slate-500 leading-relaxed">
        Your assigned Role & Department authorization level does not have permission to view or interact with this system module.
      </p>
    </div>

    <!-- Active User Context Card -->
    <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100 text-left text-xs space-y-2">
      <div class="flex items-center justify-between text-slate-400 font-semibold text-[11px]">
        <span>Current Operator</span>
        <span class="font-mono text-slate-600"><?php echo htmlspecialchars($_SESSION['user_code'] ?? ($userCode ?? 'N/A')); ?></span>
      </div>
      <div class="font-bold text-slate-800 text-sm">
        <?php echo htmlspecialchars($_SESSION['user_name'] ?? ($fullName ?? 'Staff Member')); ?>
      </div>
      <div class="pt-2 border-t border-slate-200/60 flex items-center justify-between text-[11px]">
        <div>
          <span class="text-slate-400 block font-semibold">Assigned Role:</span>
          <span class="font-bold text-blue-600"><?php echo htmlspecialchars(ucfirst($_SESSION['role_name'] ?? ($userRoleName ?? $userRole ?? 'User'))); ?></span>
        </div>
        <div class="text-right">
          <span class="text-slate-400 block font-semibold">Department:</span>
          <span class="font-bold text-purple-600"><?php echo htmlspecialchars($_SESSION['department_name'] ?? ($userDepartmentName ?? 'General Clinic')); ?></span>
        </div>
      </div>
      <?php if (!empty($requiredPermission)): ?>
      <div class="pt-1.5 text-[10px] text-slate-400 font-mono text-center">
        Missing Policy: <code class="bg-white px-1.5 py-0.5 rounded text-rose-600 border border-slate-200"><?php echo htmlspecialchars($requiredPermission); ?></code>
      </div>
      <?php endif; ?>
    </div>

    <!-- Action Button -->
    <div class="space-y-2">
      <a
        href="./dashboard/index.php?page=home"
        class="inline-flex items-center justify-center gap-2 w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-md shadow-blue-500/10 transition-colors"
      >
        <i class="fa fa-arrow-left text-xs"></i> Return to Main Dashboard
      </a>
    </div>

  </div>
</div>

<?php if ($isStandalone): ?>
</body>
</html>
<?php endif; ?>
