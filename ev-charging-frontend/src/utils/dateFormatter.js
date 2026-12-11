/**
 * Formats an ISO date string into a human-readable format based on the device's local timezone.
 *
 * @param {string|null} dateString - The ISO date string from the API (e.g., "2025-11-23T09:00:00Z").
 * @param {string} formatType - The desired format: 'nice' (default) or 'standard'.
 * @returns {string} - The formatted date string.
 */
export const formatDate = (dateString, formatType = 'nice') => {
  if (!dateString) return '-'

  // 1. Create a Date object.
  const date = new Date(dateString)

  // Check if date is invalid
  if (isNaN(date.getTime())) return dateString

  // --- FORMAT OPTION 1: Standard / SQL Style ---
  // Requested Format: yyyy-mm-dd hh:mm:ss (24-hour clock)
  if (formatType === 'standard') {
    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    const hours = String(date.getHours()).padStart(2, '0')
    const minutes = String(date.getMinutes()).padStart(2, '0')
    const seconds = String(date.getSeconds()).padStart(2, '0')

    return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`
  }

  // --- FORMAT OPTION 2: Nice / Readable Style (Default) ---
  // Format: 20 Nov 2025, 02:30 PM
  return new Intl.DateTimeFormat('en-GB', {
    day: '2-digit',
    month: 'short', // 'short' = Nov, 'long' = November
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true, // Use AM/PM
  }).format(date)
}

/**
 * Example: "2025-11-20T14:30:00Z" -> "20/11/2025"
 *
 * @param {string|null} dateString - The ISO date string.
 * @returns {string} - The formatted date or '-' if null.
 */
export const formatDateSimple = (dateString) => {
  if (!dateString) return '-';

  const date = new Date(dateString);

  if (isNaN(date.getTime())) return dateString;

  // 'en-GB' locale automatically uses DD/MM/YYYY format.
  return new Intl.DateTimeFormat('en-GB', {
    day: '2-digit',
    month: '2-digit', // '2-digit' = 11
    year: 'numeric',
  }).format(date);
};


/**
 * Formats an ISO date string into 'YYYY-MM-DDThh:mm' format required by <input type="datetime-local">.
 * It converts the UTC time from backend to the user's Local Time.
 * 
 * @param {string|null} dateString - The ISO string from API (e.g., "2025-11-28T10:00:00.000000Z")
 * @returns {string} - Formatted string (e.g., "2025-11-28T18:00") or empty string.
 */
export const formatDateTimeForInput = (dateString) => {
  if (!dateString) return '';
  
  const date = new Date(dateString);
  
  // Check for invalid date
  if (isNaN(date.getTime())) return '';

  // Get local time components manually to avoid timezone issues
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0'); // Months are 0-indexed
  const day = String(date.getDate()).padStart(2, '0');
  const hours = String(date.getHours()).padStart(2, '0');
  const minutes = String(date.getMinutes()).padStart(2, '0');

  // Construct the specific format: YYYY-MM-DDThh:mm
  return `${year}-${month}-${day}T${hours}:${minutes}`;
};