// =====================================
// CORE API MODULE
// =====================================

// Internal safe fetch
async function request(url, options = {}) {
    try {
        const response = await fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                ...options.headers
            },
            ...options
        });

        if (!response.ok) {
            throw new Error(`HTTP Error ${response.status}`);
        }

        return await response.json();
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

// =====================================
// PUBLIC FUNCTIONS
// =====================================

// GET request
export function get(url) {
    return request(url, {
        method: 'GET'
    });
}

// POST request (future proof)
export function post(url, data = {}) {
    return request(url, {
        method: 'POST',
        body: JSON.stringify(data)
    });
}