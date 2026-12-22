/**
 * Auth API Service
 * Handles authentication-related requests.
 */
const AuthAPI = {
    /**
     * Log the user out and destroy session
     */
    logout: () => {
        return fetch('./api/auth/logout.php');
    }
};
