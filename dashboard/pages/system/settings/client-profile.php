<?php
// pages/system/settings/client-profile.php - Clinic Profile & Logo Upload
$pageTitle = "Clinic Profile";
$extraHead = '
  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <style>
    .logo-upload-dropzone {
      border: 2px dashed #cbd5e1;
      border-radius: 1rem;
      transition: all 0.2s ease;
      cursor: pointer;
      background: #f8fafc;
    }
    .logo-upload-dropzone:hover {
      border-color: #3b82f6;
      background: #eff6ff;
    }
  </style>
';
?>

<div class="space-y-5">

  <!-- ── Breadcrumb & Top Bar ─────────────────────────────── -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
      <div class="flex items-center gap-2 text-xs text-slate-400 font-semibold mb-1">
        <a href="index.php?page=system/settings" class="hover:text-blue-600 transition-colors">System Settings</a>
        <i class="fa fa-chevron-right text-[10px]"></i>
        <span class="text-slate-700">Clinic Profile</span>
      </div>
      <h1 class="text-xl font-bold text-slate-800 leading-tight">Clinic Profile & Branding</h1>
      <p class="text-xs text-slate-500 mt-0.5">Configure official clinic details and brand logo stored in public assets</p>
    </div>

    <div>
      <a
        href="index.php?page=system/settings"
        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors shadow-sm"
      >
        <i class="fa fa-arrow-left text-xs"></i> Back to Settings
      </a>
    </div>
  </div>

  <!-- ── Main Grid ────────────────────────────────────────── -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    
    <!-- Profile Form Card -->
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-5">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <div>
          <h3 class="text-base font-bold text-slate-800 m-0">Official Details</h3>
          <p class="text-xs text-slate-500 m-0">These details appear on official receipts, prescription prints, and invoices</p>
        </div>
        <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 font-bold text-[11px] border border-blue-200">
          jmc_data Table
        </span>
      </div>

      <form id="clinicForm" onsubmit="handleClinicFormSubmit(event)" enctype="multipart/form-data" class="space-y-4">
        <!-- Clinic Name -->
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Official Clinic Name <span class="text-rose-500">*</span></label>
          <input
            type="text"
            id="clinicName"
            required
            placeholder="e.g. Jeewaka Medical Center"
            class="w-full px-3.5 py-2 text-xs font-semibold rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
          />
        </div>

        <!-- Address -->
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Physical Address / Location <span class="text-rose-500">*</span></label>
          <textarea
            id="clinicAddress"
            rows="2"
            required
            placeholder="Full address of the medical center..."
            class="w-full px-3.5 py-2 text-xs font-medium rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 text-slate-800"
          ></textarea>
        </div>

        <!-- Hotline / Phone -->
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Primary Hotline / Telephone <span class="text-rose-500">*</span></label>
          <input
            type="text"
            id="clinicTel"
            required
            placeholder="e.g. 011-2345678 / 077-1234567"
            class="w-full px-3.5 py-2 text-xs font-mono rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 text-slate-800"
          />
        </div>

        <!-- Logo File Upload Section -->
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Clinic Brand Logo Image</label>
          <div class="logo-upload-dropzone p-4 text-center" onclick="document.getElementById('logoFileInput').click()">
            <input
              type="file"
              id="logoFileInput"
              accept="image/*"
              class="hidden"
              onchange="handleLogoFileSelect(event)"
            />
            <div class="flex flex-col items-center gap-2">
              <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center">
                <i class="fa fa-cloud-arrow-up text-base"></i>
              </div>
              <div>
                <span class="text-xs font-bold text-blue-600 hover:underline">Click to upload logo image</span>
                <span class="text-xs text-slate-400 block">PNG, JPG, WEBP, or SVG (Max 5MB)</span>
              </div>
            </div>
          </div>
          <p class="text-[11px] text-slate-400 mt-1">Uploaded images are stored in <code class="bg-slate-100 px-1 py-0.5 rounded text-slate-700">assets/uploads/</code> and saved in the database.</p>
        </div>

        <!-- Form Submit Button -->
        <div class="pt-3 border-t border-slate-100 flex justify-end">
          <button
            type="submit"
            id="btnSaveClinic"
            class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm hover:shadow transition-all flex items-center gap-2"
          >
            <i class="fa fa-floppy-disk text-xs"></i>
            Save Profile & Logo
          </button>
        </div>
      </form>
    </div>

    <!-- Live Brand Preview -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-5 flex flex-col">
      <div class="pb-3 border-b border-slate-100">
        <h3 class="text-base font-bold text-slate-800 m-0">Live Brand Preview</h3>
        <p class="text-xs text-slate-500 m-0">Receipt header appearance preview</p>
      </div>

      <!-- Logo Preview Box -->
      <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200/80 flex flex-col items-center justify-center text-center space-y-3">
        <div class="w-24 h-24 rounded-2xl bg-white p-2 border border-slate-200 shadow-sm flex items-center justify-center overflow-hidden">
          <img
            id="previewLogoImg"
            src="assets/images/logo.png"
            alt="Clinic Logo"
            class="max-w-full max-h-full object-contain"
            onerror="this.onerror=null; this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'150\' height=\'150\'><rect width=\'150\' height=\'150\' fill=\'%23f1f5f9\'/><text x=\'50%\' y=\'50%\' font-family=\'sans-serif\' font-size=\'20\' fill=\'%2394a3b8\' text-anchor=\'middle\' dominant-baseline=\'middle\'>Logo</text></svg>';"
          />
        </div>
        <div>
          <span class="text-xs font-bold text-slate-700 block" id="previewClinicName">Jeewaka Medical Center</span>
          <span class="text-[11px] text-slate-500 block" id="previewClinicTel">Tel: 011-2345678</span>
          <span class="text-[11px] text-slate-400 block mt-1" id="previewClinicAddress">No. 123, Main Street, Colombo</span>
        </div>
      </div>

      <!-- Receipt Print Ticket Sample -->
      <div class="flex-1 bg-amber-50/60 rounded-2xl p-4 border border-amber-200/60 font-mono text-[11px] text-slate-700 space-y-2">
        <div class="text-center font-bold pb-2 border-b border-dashed border-amber-300">
          --- RECEIPT HEADER PREVIEW ---
        </div>
        <div class="text-center">
          <div class="font-bold text-slate-900" id="receiptPreviewName">Jeewaka Medical Center</div>
          <div class="text-[10px] text-slate-600" id="receiptPreviewAddress">No. 123, Main Street, Colombo</div>
          <div class="text-[10px] text-slate-600" id="receiptPreviewTel">Tel: 011-2345678</div>
        </div>
        <div class="pt-2 border-t border-dashed border-amber-300 flex justify-between text-[10px]">
          <span>Date: <?php echo date('Y-m-d'); ?></span>
          <span>Rx #00123</span>
        </div>
      </div>
    </div>

  </div>

</div>

<!-- Toast Container -->
<div id="toastContainer" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

<script>
function showToast(message, type = 'success') {
  const container = document.getElementById('toastContainer');
  const toast = document.createElement('div');
  const isSuccess = type === 'success';
  const bgClass = isSuccess ? 'bg-slate-900 text-white' : 'bg-rose-600 text-white';
  const iconClass = isSuccess ? 'fa-circle-check text-emerald-400' : 'fa-circle-exclamation text-white';

  toast.className = `pointer-events-auto flex items-center gap-2.5 px-4 py-3 rounded-2xl shadow-xl text-xs font-semibold transition-all transform translate-y-2 opacity-0 ${bgClass}`;
  toast.innerHTML = `<i class="fa ${iconClass} text-sm"></i> <span>${message}</span>`;
  container.appendChild(toast);

  setTimeout(() => toast.classList.remove('translate-y-2', 'opacity-0'), 50);
  setTimeout(() => {
    toast.classList.add('opacity-0', 'translate-y-2');
    setTimeout(() => toast.remove(), 300);
  }, 3500);
}

function loadClinicData() {
  fetch('../api/settings/get.php?_t=' + Date.now())
    .then(res => res.json())
    .then(res => {
      if (!res.success) return;
      const c = res.clinic || {};
      document.getElementById('clinicName').value = c.name || '';
      document.getElementById('clinicAddress').value = c.address || '';
      document.getElementById('clinicTel').value = c.tel || '';

      document.getElementById('previewClinicName').textContent = c.name || 'Jeewaka Medical Center';
      document.getElementById('previewClinicAddress').textContent = c.address || '';
      document.getElementById('previewClinicTel').textContent = 'Tel: ' + (c.tel || '');

      document.getElementById('receiptPreviewName').textContent = c.name || 'Jeewaka Medical Center';
      document.getElementById('receiptPreviewAddress').textContent = c.address || '';
      document.getElementById('receiptPreviewTel').textContent = 'Tel: ' + (c.tel || '');

      if (c.logo_url && c.logo_url.trim().length > 0) {
        document.getElementById('previewLogoImg').src = c.logo_url;
      }
    })
    .catch(err => console.error(err));
}

function handleLogoFileSelect(e) {
  const file = e.target.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = function(evt) {
    document.getElementById('previewLogoImg').src = evt.target.result;
  };
  reader.readAsDataURL(file);
  showToast('Logo image selected: ' + file.name);
}

function handleClinicFormSubmit(e) {
  e.preventDefault();
  const formData = new FormData();
  formData.append('name', document.getElementById('clinicName').value.trim());
  formData.append('address', document.getElementById('clinicAddress').value.trim());
  formData.append('tel', document.getElementById('clinicTel').value.trim());

  const fileInput = document.getElementById('logoFileInput');
  if (fileInput.files.length > 0) {
    formData.append('logo', fileInput.files[0]);
  }

  const btn = document.getElementById('btnSaveClinic');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa fa-spin fa-circle-notch mr-1"></i> Saving...';

  fetch('../api/settings/save-clinic.php', {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) throw new Error(res.error || 'Failed to save profile.');
    showToast(res.message, 'success');
    loadClinicData();
  })
  .catch(err => showToast(err.message, 'error'))
  .finally(() => {
    btn.disabled = false;
    btn.innerHTML = '<i class="fa fa-floppy-disk text-xs"></i> Save Profile & Logo';
  });
}

document.addEventListener('DOMContentLoaded', () => {
  loadClinicData();
});
</script>
