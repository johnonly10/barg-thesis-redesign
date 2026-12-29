const ENTITIES = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };

/** Make a value safe to place inside an HTML string. */
export const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ENTITIES[char]);

export const capitalize = (text) => text.charAt(0).toUpperCase() + text.slice(1);
