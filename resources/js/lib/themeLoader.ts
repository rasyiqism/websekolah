import { type Component, defineComponent, h } from 'vue';
import ThemePageMissing from '../../../themes/common/ThemePageMissing.vue';

// Glob all theme pages dynamically (like WordPress template loader)
// Mendukung folder tema baru apapun yang diunggah/dibuat di root themes/
const themePages = import.meta.glob<Component>('../../../themes/**/pages/**/*.vue', {
    eager: true,
    import: 'default',
});

// Glob all theme manifests
const themeManifests = import.meta.glob<Record<string, any>>('../../../themes/**/theme.json', {
    eager: true,
    import: 'default',
});

export interface ThemeMeta {
    id: string;
    name: string;
    version: string;
    author: string;
    description: string;
    tier: 'free' | 'premium' | 'enterprise';
    preview?: string;
    colors?: Record<string, string>;
}

/**
 * Mengambil seluruh daftar tema yang terpasang di sistem
 */
export function getInstalledThemes(): ThemeMeta[] {
    const list: ThemeMeta[] = [];
    for (const path in themeManifests) {
        const manifest = themeManifests[path];
        if (manifest && manifest.id) {
            list.push(manifest as ThemeMeta);
        }
    }
    return list;
}

/**
 * Resolve Halaman Tema Dinamis:
 * 1. Coba cari di tema yang aktif (settings.active_theme)
 * 2. Jika tidak ada di tema aktif, JANGAN fallback ke default theme secara diam-diam.
 *    Sebagai gantinya, kembalikan halaman 'ThemePageMissing' (Template 404 / Halaman Belum Disediakan)
 *    sesuai instruksi: "gak usah fallback, fallback ke halaman pesan bahwa halaman ini belum tersedia atau template 404".
 */
export function resolveThemePage(themeId: string | undefined, pageName: string): Component {
    const activeId = themeId || 'default';

    // 1. Cek di tema aktif
    const targetKey = `../../../themes/${activeId}/pages/${pageName}.vue`;
    if (themePages[targetKey]) {
        return themePages[targetKey];
    }

    // 2. Jika tema aktif adalah 'default' dan ada file-nya
    if (activeId === 'default' && themePages[`../../../themes/default/pages/${pageName}.vue`]) {
        return themePages[`../../../themes/default/pages/${pageName}.vue`];
    }

    // 3. Fallback Halaman Pesan: Template 404 (Halaman Belum Tersedia di Tema Ini)
    return defineComponent({
        name: `MissingPage_${activeId}_${pageName.replace(/[\/\\]/g, '_')}`,
        setup(props, { attrs }) {
            return () =>
                h(ThemePageMissing, {
                    ...props,
                    ...attrs,
                    themeId: activeId,
                    pageName,
                });
        },
    });
}
