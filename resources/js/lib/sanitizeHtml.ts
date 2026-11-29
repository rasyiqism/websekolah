const DANGEROUS_TAGS = /<\/?(?:script|iframe|object|embed|form|input|textarea|button|select|option|style|link|meta|base)[^>]*>/gi;
const EVENT_HANDLERS = /\s+on[a-z]+\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi;
const DANGEROUS_URLS = /(href|src|action)\s*=\s*(["'])\s*(?:javascript|vbscript|data:(?!image\/(?:png|jpe?g|gif|webp);base64,))[^"']*\2/gi;

/**
 * Sanitize rich-text HTML before rendering with v-html to mitigate XSS.
 */
export function sanitizeHtml(html: string | null | undefined): string {
    if (!html) return '';

    return html
        .replace(DANGEROUS_TAGS, '')
        .replace(EVENT_HANDLERS, '')
        .replace(DANGEROUS_URLS, '$1="#"');
}
