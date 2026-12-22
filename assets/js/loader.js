const Loader = {
    // === Full Page Overlay ===
    hidePageLoader() {
        const loader = document.getElementById('page-loader');
        if (loader) {
            loader.classList.add('hidden');
        }
    },
    
    // === Table Loaders ===
    showTableSkeleton(tbodyId, columns = 6, rows = 7) {
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        tbody.innerHTML = Array(rows).fill(`
            <tr class="skeleton-row">
                ${Array(columns).fill('<td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td>').join('')}
            </tr>
        `).join('');
    },

    clearTable(tbodyId) {
        const el = document.getElementById(tbodyId);
        if (el) el.innerHTML = '';
    },

    showTableError(tbodyId, columns, message = "Failed to load data.") {
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        tbody.innerHTML = `
            <tr class="loader-error-row">
                <td colspan="${columns}"><i class="fas fa-exclamation-triangle"></i> ${message}</td>
            </tr>
        `;
    },

    // === Input Loaders ===
    showInputLoading(inputId, text = 'Loading...') {
        const el = document.getElementById(inputId);
        if (el) { 
            el.dataset.originalValue = el.value || ''; 
            el.value = text; 
            el.disabled = true; 
        }
    },

    clearInputLoading(inputId, restore = null) {
        const el = document.getElementById(inputId);
        if (el) { 
            el.value = restore !== null ? restore : (el.dataset.originalValue || ''); 
            el.disabled = false; 
        }
    },

    showInputError(inputId, message = "Error") {
        const el = document.getElementById(inputId);
        if (el) {
            el.value = message;
            el.classList.add('is-invalid'); // Assuming bootstrap is-invalid
        }
    },

    clearInputError(inputId) {
         const el = document.getElementById(inputId);
         if (el) el.classList.remove('is-invalid');
    },

    // === Select Loaders ===
    showSelectLoading(selectId) {
        const el = document.getElementById(selectId);
        if (!el) return;
        el.innerHTML = '<option disabled selected>Loading...</option>';
        el.disabled = true;
    },

    enableSelect(selectId, defaultText = null) {
        const el = document.getElementById(selectId);
        if (!el) return;
        el.disabled = false;
        if (defaultText !== null) {
            el.innerHTML = `<option selected disabled>${defaultText}</option>`;
        }
    },

    showSelectError(selectId, message = "Failed to load") {
        const el = document.getElementById(selectId);
        if (!el) return;
        el.innerHTML = `<option disabled selected>${message}</option>`;
        el.disabled = true; // keep disabled so they can't select the error message
    },
    
    // === Select2 Loaders ===
    showSelect2Loading(selector) {
        const el = $(selector);
        if (el.length) {
            el.empty().append($('<option>', { value: '', text: 'Loading...', disabled: true, selected: true }));
            el.prop('disabled', true);
        }
    },
    
    enableSelect2(selector) {
        const el = $(selector);
        if (el.length) el.prop('disabled', false);
    },
    
    showSelect2Error(selector, message = "Failed to load") {
        const el = $(selector);
        if (el.length) {
            el.empty().append($('<option>', { value: '', text: message, disabled: true, selected: true }));
        }
    }
};

// Global state for parallel loading of initial page data
window.PageLoadState = {
    doctorsLoaded: false,
    allergiesLoaded: false,
    medicalHistoryLoaded: false,
    patientsLoaded: false,
    
    checkComplete() {
        if (this.doctorsLoaded && this.allergiesLoaded && this.medicalHistoryLoaded && this.patientsLoaded) {
            Loader.hidePageLoader();
        }
    }
};
