/**
 * Allergy and Medical History API Service
 * Handles fetch requests related to patient allergies and medical history options.
 */
const AllergyAPI = {
    /**
     * Fetch distinct allergies from the patient table
     */
    fetchAllergies: () => {
        return fetch('./api/allergies/fetch.php').then(r => r.json());
    },

    /**
     * Fetch distinct medical history values from the patient table
     */
    fetchMedicalHistory: () => {
        return fetch('./api/medical-history/fetch.php').then(r => r.json());
    }
};
