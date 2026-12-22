/**
 * Visit API Service
 * Handles fetch requests related to patient visits.
 */
const VisitAPI = {
    /**
     * Get the total visit count for a given NFC card UID
     * @param {string} nfcCardId 
     */
    getCount: (nfcCardId) => {
        return fetch(`./api/visits/get-count.php?nfc_card_id=${encodeURIComponent(nfcCardId)}`).then(r => r.json());
    }
};
