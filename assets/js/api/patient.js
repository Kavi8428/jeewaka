/**
 * Patient API Service
 * Handles all patient-related fetch requests.
 */
const PatientAPI = {
    /**
     * Get the last patient serial number
     */
    getLastSerial: () => {
        return fetch('./api/get-last-serial.php').then(r => r.json());
    },

    /**
     * Fetch all patients (often used for NFC list)
     */
    fetchAllNfc: (dob = '') => {
        const url = dob ? `./api/patient/fetch-nfc.php?dob=${encodeURIComponent(dob)}` : './api/patient/fetch-nfc.php';
        return fetch(url).then(r => r.json());
    },

    /**
     * Fetch the last 10 patients
     */
    fetchLastTen: () => {
        return fetch('./api/patient/fetch-last-ten.php').then(r => r.json());
    },

    /**
     * Fetch visit history for a specific patient
     * @param {number|string} patientId
     */
    fetchHistory: (patientId) => {
        return fetch(`./api/patient/fetch-history.php?patient_id=${encodeURIComponent(patientId)}`).then(r => r.json());
    },

    /**
     * Fetch a specific patient by their NFC card UID
     * @param {string} cardUid 
     */
    fetchByNfc: (cardUid) => {
        return fetch(`./api/patient/fetch-by-nfc.php?card_uid=${encodeURIComponent(cardUid)}`).then(r => r.json());
    },

    /**
     * Fetch the patient count for a specific doctor
     * @param {number|string} doctorId 
     */
    fetchCount: (doctorId) => {
        return fetch(`./api/patient/fetch-count.php?doctor_id=${encodeURIComponent(doctorId)}`).then(r => r.json());
    },

    /**
     * Send a new patient's data (NFC form submission)
     * @param {Object} data - The patient data object
     */
    sendNfc: (data) => {
        const params = new URLSearchParams();
        for (const key in data) {
            params.append(key, data[key]);
        }
        return fetch('./api/patient/send-nfc.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: params.toString()
        });
    }
};
