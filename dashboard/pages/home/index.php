<?php
// pages/home/index.php - Dashboard Home / Overview
$pageTitle = "General Statistics";
require_once __DIR__ . '/../../includes/access_control.php';
$canViewRevenue = can_access('action:view_revenue');
?>

<!-- General Statistics Section -->
<div class="mb-6">
  <h2 class="text-2xl font-extrabold text-gray-900 mb-6">General Statistics</h2>
  
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6" id="stats-cards-container">
    <!-- Service Income -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 flex flex-col cursor-help" title="Today's clinic &amp; consultation income: Total of all cashier bills created today (including doctor/service fees). Compared against yesterday's total.">
      <div class="p-5 flex justify-between items-start">
        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-gray-900 to-gray-700 flex items-center justify-center text-white shadow-lg shadow-gray-300">
          <i data-lucide="bar-chart-3" class="w-6 h-6"></i>
        </div>
        <div class="text-right">
          <p class="text-sm text-gray-500 font-medium">Service Income</p>
          <h4 class="text-2xl font-bold text-gray-800" id="stat-service-val">
            <span class="inline-block h-6 w-24 bg-slate-200/80 rounded animate-pulse align-middle"></span>
          </h4>
        </div>
      </div>
      <div class="px-5 pb-4 pt-2 border-t border-gray-100 mt-auto">
        <p class="text-sm text-gray-500" id="stat-service-sub">
          <span class="inline-block h-4 w-28 bg-slate-100 rounded animate-pulse align-middle"></span>
        </p>
      </div>
    </div>

    <!-- Drugs Income -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 flex flex-col cursor-help" title="Today's pharmacy medicine sales: Total discounted price of all medicines dispensed at the pharmacy today. Compared against the same day last week.">
      <div class="p-5 flex justify-between items-start">
        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-blue-600 to-blue-400 flex items-center justify-center text-white shadow-lg shadow-blue-200">
          <i data-lucide="bar-chart-3" class="w-6 h-6"></i>
        </div>
        <div class="text-right">
          <p class="text-sm text-gray-500 font-medium">Drugs Income</p>
          <h4 class="text-2xl font-bold text-gray-800" id="stat-drug-val">
            <span class="inline-block h-6 w-24 bg-slate-200/80 rounded animate-pulse align-middle"></span>
          </h4>
        </div>
      </div>
      <div class="px-5 pb-4 pt-2 border-t border-gray-100 mt-auto">
        <p class="text-sm text-gray-500" id="stat-drug-sub">
          <span class="inline-block h-4 w-28 bg-slate-100 rounded animate-pulse align-middle"></span>
        </p>
      </div>
    </div>

    <!-- Outstanding -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 flex flex-col cursor-help" title="Today's collected outstanding balance (NP): Total of previous unpaid balances collected at the cashier today.">
      <div class="p-5 flex justify-between items-start">
        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-amber-500 to-orange-400 flex items-center justify-center text-white shadow-lg shadow-amber-200">
          <i data-lucide="clock" class="w-6 h-6"></i>
        </div>
        <div class="text-right">
          <p class="text-sm text-gray-500 font-medium">Outstanding</p>
          <h4 class="text-2xl font-bold text-gray-800" id="stat-outstanding-val">
            <span class="inline-block h-6 w-24 bg-slate-200/80 rounded animate-pulse align-middle"></span>
          </h4>
        </div>
      </div>
      <div class="px-5 pb-4 pt-2 border-t border-gray-100 mt-auto">
        <p class="text-sm text-gray-500" id="stat-outstanding-sub">Collected today</p>
      </div>
    </div>

    <!-- Total Income -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 flex flex-col cursor-help" title="Today's combined clinic income: Service Income + Drugs Income + Outstanding collected today (excluding remaining unpaid balance). Compared against the same day last month.">
      <div class="p-5 flex justify-between items-start">
        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-green-600 to-green-400 flex items-center justify-center text-white shadow-lg shadow-green-200">
          <i data-lucide="circle-dollar-sign" class="w-6 h-6"></i>
        </div>
        <div class="text-right">
          <p class="text-sm text-gray-500 font-medium">Total Income</p>
          <h4 class="text-2xl font-bold text-gray-800" id="stat-total-val">
            <span class="inline-block h-6 w-24 bg-slate-200/80 rounded animate-pulse align-middle"></span>
          </h4>
        </div>
      </div>
      <div class="px-5 pb-4 pt-2 border-t border-gray-100 mt-auto">
        <p class="text-sm text-gray-500" id="stat-total-sub">
          <span class="inline-block h-4 w-28 bg-slate-100 rounded animate-pulse align-middle"></span>
        </p>
      </div>
    </div>
  </div>
</div>

<!-- Overview Totals Row -->
<div class="flex flex-wrap gap-4 mb-6">
  <div class="bg-blue-50 border border-blue-100 rounded-lg p-3 flex items-center gap-3 cursor-help" title="Total number of registered patients stored in the clinic's patient directory.">
    <div class="w-8 h-8 rounded bg-blue-200 text-blue-700 flex items-center justify-center">
      <i data-lucide="users" class="w-4 h-4"></i>
    </div>
    <div>
      <p class="text-xs text-blue-600 font-bold uppercase">Total Patients</p>
      <h5 class="text-lg font-extrabold text-blue-900 m-0 leading-none" id="total-patients-count">
        <span class="inline-block h-4 w-10 bg-blue-200/70 rounded animate-pulse align-middle"></span>
      </h5>
    </div>
  </div>
  
  <div class="bg-purple-50 border border-purple-100 rounded-lg p-3 flex items-center gap-3 cursor-help" title="Total number of different medicine items listed in the clinic's medicine catalog.">
    <div class="w-8 h-8 rounded bg-purple-200 text-purple-700 flex items-center justify-center">
      <i data-lucide="pill" class="w-4 h-4"></i>
    </div>
    <div>
      <p class="text-xs text-purple-600 font-bold uppercase">Total Medicines</p>
      <h5 class="text-lg font-extrabold text-purple-900 m-0 leading-none" id="total-medicines-count">
        <span class="inline-block h-4 w-10 bg-purple-200/70 rounded animate-pulse align-middle"></span>
      </h5>
    </div>
  </div>

  <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 flex items-center gap-3 transition-colors cursor-help" id="low-stock-container" title="Number of medicines running low in stock: Counts medicines whose total remaining quantity across all batches is between 1 and 9 items (out-of-stock items with 0 are not counted here).">
    <div class="w-8 h-8 rounded bg-gray-200 text-gray-600 flex items-center justify-center transition-colors" id="low-stock-icon-bg">
      <i data-lucide="alert-triangle" class="w-4 h-4"></i>
    </div>
    <div>
      <p class="text-xs text-gray-600 font-bold uppercase transition-colors" id="low-stock-label">Low Stock Alerts</p>
      <h5 class="text-lg font-extrabold text-gray-800 m-0 leading-none transition-colors" id="low-stock-count">
        <span class="inline-block h-4 w-10 bg-gray-200/70 rounded animate-pulse align-middle"></span>
      </h5>
    </div>
  </div>

  <div class="bg-cyan-50 border border-cyan-100 rounded-lg p-3 flex items-center gap-3 cursor-help" title="Number of distinct patient visits registered or billed today.">
    <div class="w-8 h-8 rounded bg-cyan-200 text-cyan-700 flex items-center justify-center">
      <i data-lucide="user-check" class="w-4 h-4"></i>
    </div>
    <div>
      <p class="text-xs text-cyan-600 font-bold uppercase">Today's Patients</p>
      <h5 class="text-lg font-extrabold text-cyan-900 m-0 leading-none" id="stat-patient-val">
        <span class="inline-block h-4 w-10 bg-cyan-200/70 rounded animate-pulse align-middle"></span>
      </h5>
    </div>
  </div>
</div>


<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
  <!-- Income By Months -->
  <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-5 border-b border-gray-100 flex items-center">
      <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-green-600 to-green-400 flex items-center justify-center text-white shadow-md shadow-green-200 mr-4">
        <i data-lucide="calendar" class="w-5 h-5"></i>
      </div>
      <h3 class="text-lg font-bold text-gray-800">Monthly Summary (<?php echo date('Y'); ?>)</h3>
    </div>
    
    <div class="p-0 overflow-x-auto">
      <table class="w-full whitespace-nowrap">
        <tbody class="divide-y divide-gray-100" id="monthly-summary-table">
          <tr class="animate-pulse">
            <td class="p-4"><div class="h-4 w-20 bg-slate-100 rounded"></div></td>
            <td class="p-4 text-center"><div class="h-4 w-10 bg-slate-100 rounded mx-auto"></div></td>
            <td class="p-4 text-center"><div class="h-4 w-20 bg-slate-100 rounded mx-auto"></div></td>
            <td class="p-4 text-center"><div class="h-4 w-20 bg-slate-100 rounded mx-auto"></div></td>
            <td class="p-4 text-center"><div class="h-4 w-20 bg-slate-100 rounded mx-auto"></div></td>
          </tr>
          <tr class="animate-pulse">
            <td class="p-4"><div class="h-4 w-20 bg-slate-100 rounded"></div></td>
            <td class="p-4 text-center"><div class="h-4 w-10 bg-slate-100 rounded mx-auto"></div></td>
            <td class="p-4 text-center"><div class="h-4 w-20 bg-slate-100 rounded mx-auto"></div></td>
            <td class="p-4 text-center"><div class="h-4 w-20 bg-slate-100 rounded mx-auto"></div></td>
            <td class="p-4 text-center"><div class="h-4 w-20 bg-slate-100 rounded mx-auto"></div></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Recent Activity Feed -->
  <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
    <div class="p-5 border-b border-gray-100 flex items-center">
      <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-indigo-600 to-indigo-400 flex items-center justify-center text-white shadow-md shadow-indigo-200 mr-4">
        <i data-lucide="activity" class="w-5 h-5"></i>
      </div>
      <h3 class="text-lg font-bold text-gray-800">Recent Activity</h3>
    </div>
    <div class="p-5 flex-1 overflow-y-auto" style="max-height: 400px;">
      <div class="space-y-4" id="recent-activity-feed">
        <div class="flex gap-4 animate-pulse">
          <div class="w-8 h-8 rounded-full bg-slate-100 flex-shrink-0"></div>
          <div class="flex-1 space-y-2">
            <div class="h-4 w-3/4 bg-slate-100 rounded"></div>
            <div class="h-3 w-1/2 bg-slate-100 rounded"></div>
          </div>
        </div>
        <div class="flex gap-4 animate-pulse">
          <div class="w-8 h-8 rounded-full bg-slate-100 flex-shrink-0"></div>
          <div class="flex-1 space-y-2">
            <div class="h-4 w-3/4 bg-slate-100 rounded"></div>
            <div class="h-3 w-1/2 bg-slate-100 rounded"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const isAdmin = <?php echo $canViewRevenue ? 'true' : 'false'; ?>;

function formatCurrency(amount) {
    return 'RS ' + parseFloat(amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatChange(change, label) {
    if (change === 100 && label !== 'vs yesterday' && label !== 'vs last week' && label !== 'vs last month') return `<span class="text-gray-500 font-bold">N/A</span> ${label}`;
    
    const colorClass = change > 0 ? 'text-green-500' : (change < 0 ? 'text-red-500' : 'text-gray-500');
    const sign = change > 0 ? '+' : '';
    return `<span class="${colorClass} font-bold">${sign}${change}% </span>${label}`;
}

function timeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);
    
    let interval = seconds / 31536000;
    if (interval > 1) return Math.floor(interval) + " years ago";
    interval = seconds / 2592000;
    if (interval > 1) return Math.floor(interval) + " months ago";
    interval = seconds / 86400;
    if (interval > 1) return Math.floor(interval) + " days ago";
    interval = seconds / 3600;
    if (interval > 1) return Math.floor(interval) + " hours ago";
    interval = seconds / 60;
    if (interval > 1) return Math.floor(interval) + " minutes ago";
    return Math.floor(seconds) + " seconds ago";
}

document.addEventListener('DOMContentLoaded', function() {
    let apiStatsUrl = '../api/dashboard/stats.php';
    let apiActivityUrl = '../api/dashboard/activity.php';
    if (window.location.pathname.includes('/pages/')) {
        apiStatsUrl = '../../../api/dashboard/stats.php';
        apiActivityUrl = '../../../api/dashboard/activity.php';
    }

    // Safety timeout to ensure loader dismisses even on network failure
    const fallbackTimer = setTimeout(() => {
        if (typeof window.dismissHeartbeatLoader === 'function') {
            window.dismissHeartbeatLoader();
        }
    }, 3000);

    // 1. FAST STATS FETCH
    const statsPromise = fetch(apiStatsUrl)
        .then(response => response.json())
        .then(data => {
            if (!data.success) throw new Error(data.error || 'Failed to load stats');

            // Populate Cards
            document.getElementById('stat-service-val').innerHTML = isAdmin ? formatCurrency(data.today.service_income) : '***';
            document.getElementById('stat-service-sub').innerHTML = isAdmin ? formatChange(data.comparison.service_vs_yesterday, 'than yesterday') : 'Restricted';

            document.getElementById('stat-drug-val').innerHTML = isAdmin ? formatCurrency(data.today.drug_income) : '***';
            document.getElementById('stat-drug-sub').innerHTML = isAdmin ? formatChange(data.comparison.drug_vs_last_week, 'than last week') : 'Restricted';

            document.getElementById('stat-outstanding-val').innerHTML = isAdmin ? formatCurrency(data.today.outstanding_income || 0) : '***';

            document.getElementById('stat-total-val').innerHTML = isAdmin ? formatCurrency(data.today.total_income) : '***';
            document.getElementById('stat-total-sub').innerHTML = isAdmin ? formatChange(data.comparison.total_vs_last_month, 'than last month') : 'Restricted';

            document.getElementById('stat-patient-val').innerText = data.today.patient_count;

            // Populate Totals
            document.getElementById('total-patients-count').innerText = data.totals.total_patients;
            document.getElementById('total-medicines-count').innerText = data.totals.total_medicines;
            
            const lowStockCount = data.totals.low_stock_count;
            document.getElementById('low-stock-count').innerText = lowStockCount;
            if (lowStockCount > 0) {
                document.getElementById('low-stock-container').className = "bg-red-50 border border-red-200 rounded-lg p-3 flex items-center gap-3 transition-colors";
                document.getElementById('low-stock-icon-bg').className = "w-8 h-8 rounded bg-red-200 text-red-700 flex items-center justify-center transition-colors";
                document.getElementById('low-stock-label').className = "text-xs text-red-600 font-bold uppercase transition-colors";
                document.getElementById('low-stock-count').className = "text-lg font-extrabold text-red-900 m-0 leading-none transition-colors";
            }

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        })
        .catch(error => {
            console.error('Error fetching stats:', error);
            document.getElementById('stat-service-val').innerText = 'Error';
            document.getElementById('stat-drug-val').innerText = 'Error';
            document.getElementById('stat-outstanding-val').innerText = 'Error';
            document.getElementById('stat-total-val').innerText = 'Error';
            document.getElementById('stat-patient-val').innerText = 'Error';
        });

    // 2. LAZY ACTIVITY FETCH
    const activityPromise = fetch(apiActivityUrl)
        .then(response => response.json())
        .then(data => {
            if (!data.success) throw new Error(data.error || 'Failed to load activity');

            // Populate Monthly Summary
            let monthlyHtml = '';
            if (data.monthly_summary && data.monthly_summary.length > 0) {
                // Reverse to show most recent first
                [...data.monthly_summary].reverse().forEach(month => {
                    monthlyHtml += `
                    <tr class="hover:bg-gray-50 transition-colors">
                      <td class="p-4">
                        <div class="flex flex-col">
                          <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Month:</p>
                          <h6 class="text-sm font-medium text-gray-900">${month.month}</h6>
                        </div>
                      </td>
                      <td class="p-4 text-center">
                        <div class="flex flex-col items-center">
                          <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Visits:</p>
                          <h6 class="text-sm font-medium text-gray-900">${month.visits}</h6>
                        </div>
                      </td>
                      <td class="p-4 text-center">
                        <div class="flex flex-col items-center">
                          <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Service:</p>
                          <h6 class="text-sm font-medium text-gray-900">${isAdmin ? formatCurrency(month.service_income) : '***'}</h6>
                        </div>
                      </td>
                      <td class="p-4 text-center">
                        <div class="flex flex-col items-center">
                          <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Drug:</p>
                          <h6 class="text-sm font-medium text-gray-900">${isAdmin ? formatCurrency(month.drug_income) : '***'}</h6>
                        </div>
                      </td>
                      <td class="p-4 text-center">
                        <div class="flex flex-col items-center">
                          <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Total:</p>
                          <h6 class="text-sm font-medium text-gray-900">${isAdmin ? formatCurrency(month.total_income) : '***'}</h6>
                        </div>
                      </td>
                    </tr>`;
                });
            } else {
                monthlyHtml = '<tr><td colspan="5" class="p-4 text-center text-gray-500">No monthly data available.</td></tr>';
            }
            document.getElementById('monthly-summary-table').innerHTML = monthlyHtml;

            // Populate Recent Activity
            let activityHtml = '';
            if (data.recent_activity && data.recent_activity.length > 0) {
                data.recent_activity.forEach(act => {
                    let icon = '';
                    let bgClass = '';
                    if (act.type === 'visit') {
                        icon = 'user';
                        bgClass = 'bg-blue-100 text-blue-600';
                    } else if (act.type === 'pharmacy') {
                        icon = 'pill';
                        bgClass = 'bg-purple-100 text-purple-600';
                    } else if (act.type === 'grn') {
                        icon = 'file-text';
                        bgClass = 'bg-green-100 text-green-600';
                    }

                    activityHtml += `
                    <div class="flex gap-4">
                      <div class="mt-1">
                        <div class="w-8 h-8 rounded-full ${bgClass} flex items-center justify-center">
                          <i data-lucide="${icon}" class="w-4 h-4"></i>
                        </div>
                      </div>
                      <div class="flex-1">
                        <p class="text-sm font-bold text-gray-800 m-0">${act.label}</p>
                        <p class="text-xs text-gray-500 m-0">${act.meta}</p>
                        <p class="text-xs text-gray-400 mt-1">${timeAgo(act.timestamp)}</p>
                      </div>
                    </div>`;
                });
            } else {
                activityHtml = '<p class="text-xs text-gray-500 text-center py-4">No recent activity found.</p>';
            }
            document.getElementById('recent-activity-feed').innerHTML = activityHtml;

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        })
        .catch(error => {
            console.error('Error fetching activity:', error);
            document.getElementById('monthly-summary-table').innerHTML = '<tr><td colspan="5" class="p-4 text-center text-red-500">Failed to load monthly summary.</td></tr>';
            document.getElementById('recent-activity-feed').innerHTML = '<p class="text-xs text-red-500 text-center py-4">Failed to load activity feed.</p>';
        });

    // 3. DISMISS LOADER AFTER STATS + ACTIVITY RESOLVE
    Promise.allSettled([statsPromise, activityPromise]).then(() => {
        clearTimeout(fallbackTimer);
        if (typeof window.dismissHeartbeatLoader === 'function') {
            window.dismissHeartbeatLoader();
        }
    });
});
</script>

