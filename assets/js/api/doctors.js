/**
 * Doctor API Service
 * Handles all doctor-related fetch requests.
 */
const DoctorAPI = {
    /**
     * Fetch all doctors
     */
    fetchAll: () => {
        return fetch('./api/doctors/fetch.php').then(r => r.json());
    }
};
